<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Enums\LicenseStatus;
use App\Jobs\GenerateMediaVariants;
use App\Models\Article;
use App\Models\Event;
use App\Models\Media;
use App\Models\MemberAssociation;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Poster;
use App\Models\Program;
use App\Models\TeamMember;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Format;
use Intervention\Image\Laravel\Facades\Image;
use RuntimeException;

/**
 * Médiathèque (plan 7.2, TP-ADM-04) : envoi, ré-encodage WebP (les métadonnées EXIF, dont la position GPS, sont supprimées),
 * variantes en file, usages. Texte alternatif et titre obligatoires : aucun média n'est enregistré sans eux.
 */
final class MediaLibrary
{
    public const MAIN_WIDTH = 1600;

    public const VARIANT_WIDTHS = [320, 640, 960, 1280];

    public const MAX_BYTES = 8 * 1024 * 1024;

    public const MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    public const COLLECTIONS = ['misc' => 'Divers', 'event' => 'Événements', 'hero' => 'Bandeaux', 'gallery' => 'Galerie', 'logo' => 'Logos', 'og' => 'Partage', 'partner' => 'Partenaires', 'poster' => 'Affiches', 'program' => 'Programmes', 'team' => 'Équipe', 'article' => 'Actualités'];

    public const DIRECTORY = 'media/img';

    /**
     * @param  array{alt: string, title: string, caption?: ?string, credit?: ?string, license_status?: string, license_note?: ?string}  $meta
     */
    public function store(UploadedFile $file, string $collection, array $meta, ?int $userId = null): Media
    {
        if (blank($meta['alt'] ?? null) || blank($meta['title'] ?? null)) {
            throw new RuntimeException('Le texte alternatif et le titre sont obligatoires.');
        }
        $binary = (string) file_get_contents($file->getRealPath());
        if (strlen($binary) > self::MAX_BYTES) {
            throw new RuntimeException('Le fichier dépasse 8 Mo.');
        }
        $image = Image::decodeBinary($binary); // décode réellement : un fichier qui n'est pas une image échoue ici
        $sourceWidth = $image->width();
        $sourceHeight = $image->height();
        $width = min($sourceWidth, self::MAIN_WIDTH);
        $height = (int) round($sourceHeight * $width / $sourceWidth);
        $checksum = hash('sha256', $binary);

        $base = $this->uniqueBase(Str::slug(pathinfo((string) $file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'image');
        $disk = Storage::disk('public');
        $disk->put(self::DIRECTORY."/{$base}-{$width}.webp", (string) $image->scaleDown(width: self::MAIN_WIDTH)->encodeUsingFormat(Format::WEBP, quality: 82));

        $media = Media::create([
            'collection' => array_key_exists($collection, self::COLLECTIONS) ? $collection : 'misc',
            'disk' => 'public', 'directory' => self::DIRECTORY, 'base_name' => $base, 'extension' => 'webp',
            'widths' => [$width], 'width' => $width, 'height' => $height, 'mime' => 'image/webp',
            'size' => (int) $disk->size(self::DIRECTORY."/{$base}-{$width}.webp"), 'checksum' => $checksum,
            'alt' => trim($meta['alt']), 'title' => trim($meta['title']),
            'caption' => $meta['caption'] ?? null, 'credit' => $meta['credit'] ?? null,
            'license_status' => $meta['license_status'] ?? LicenseStatus::ToCheck->value, 'license_note' => $meta['license_note'] ?? null,
            'uploaded_by' => $userId,
        ]);

        GenerateMediaVariants::dispatch($media->getKey(), $sourceWidth);

        return $media;
    }

    /** Génère les variantes plus petites que le fichier principal (appelé par la file). */
    public function variants(Media $media): void
    {
        $disk = Storage::disk($media->disk ?: 'public');
        $main = (int) $media->width;
        $source = $media->path($main);
        if ($main <= 0 || ! $disk->exists($source)) {
            return;
        }
        $widths = [$main];
        foreach (self::VARIANT_WIDTHS as $w) {
            if ($w >= $main) {
                continue;
            }
            $disk->put($media->path($w), (string) Image::decodePath($disk->path($source))->scaleDown(width: $w)->encodeUsingFormat(Format::WEBP, quality: 80));
            $widths[] = $w;
        }
        sort($widths);
        $media->forceFill(['widths' => $widths])->save();
    }

    /**
     * Où le média est utilisé (« n usages » et liste). Un média utilisé ne peut pas être supprimé.
     *
     * @return list<array{type: string, label: string}>
     */
    public function usages(Media $media): array
    {
        $id = $media->getKey();
        $map = [
            [Page::class, ['hero_media_id', 'og_image_media_id'], 'title', 'Page'],
            [Event::class, ['card_media_id', 'hero_media_id', 'poster_media_id', 'og_image_media_id'], 'title', 'Événement'],
            [Article::class, ['cover_media_id', 'og_image_media_id'], 'title', 'Article'],
            [Program::class, ['media_id'], 'title', 'Programme'],
            [Poster::class, ['media_id'], 'title', 'Affiche'],
            [TeamMember::class, ['photo_media_id'], 'role_title', 'Équipe'],
            [Partner::class, ['logo_media_id'], 'name', 'Partenaire'],
            [MemberAssociation::class, ['logo_media_id'], 'name', 'Association'],
        ];
        $out = [];
        foreach ($map as [$class, $columns, $label, $type]) {
            $rows = $class::query()->where(function ($q) use ($columns, $id): void {
                foreach ($columns as $column) {
                    $q->orWhere($column, $id);
                }
            })->limit(20)->get();
            foreach ($rows as $row) {
                $out[] = ['type' => $type, 'label' => (string) $row->{$label}];
            }
        }
        // Références dans le HTML des sections (chemin du fichier)
        // Références dans le HTML des sections : nom de fichier suivi d'un tiret (variantes -360, -640…)
        $sections = DB::table('page_sections')->where('data', 'like', '%'.str_replace(['%', '_'], ['', ''], $media->base_name).'-%')->count();
        if ($sections > 0) {
            $out[] = ['type' => 'Section', 'label' => $sections.' section(s) de page'];
        }

        return $out;
    }

    public function isUsed(Media $media): bool
    {
        return $this->usages($media) !== [];
    }

    private function uniqueBase(string $slug): string
    {
        $slug = Str::limit($slug, 60, '');
        $base = $slug;
        $i = 2;
        while (Media::withTrashed()->where('directory', self::DIRECTORY)->where('base_name', $base)->exists()) {
            $base = $slug.'-'.$i++;
        }

        return $base;
    }
}
