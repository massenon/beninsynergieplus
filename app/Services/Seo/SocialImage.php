<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Format;
use Intervention\Image\Laravel\Facades\Image;
use Throwable;

/**
 * Image sociale 1200×630 (SRS-SEO-05/07, plan 5.2) : image de l'entité recadrée en JPEG 1200×630 (générée une fois,
 * rangée dans `storage/app/public/social/`), sinon image par défaut. Toute URL est validée en absolu (http/https).
 */
final class SocialImage
{
    public const WIDTH = 1200;

    public const HEIGHT = 630;

    public function __construct(private readonly string $base) {}

    /** @return array{url: string, width: int, height: int, alt: string} */
    public function default(): array
    {
        return ['url' => $this->base.'/assets/img/og-default.jpg', 'width' => self::WIDTH, 'height' => self::HEIGHT, 'alt' => 'BESYP, réseau LGBTIQ du Bénin : santé et droits'];
    }

    /** @return array{url: string, width: int, height: int, alt: string} */
    public function forMedia(?Media $media, string $fallbackAlt = ''): array
    {
        if ($media === null || $media->mime === 'image/svg+xml') {
            return $this->default();
        }
        $url = $this->generate($media);
        if ($url === null || ! self::isAbsolute($url)) {
            return $this->default();
        }

        return ['url' => $url, 'width' => self::WIDTH, 'height' => self::HEIGHT, 'alt' => filled($media->alt) ? (string) $media->alt : $fallbackAlt];
    }

    public static function isAbsolute(string $url): bool
    {
        $parts = parse_url($url);

        return $parts !== false && in_array($parts['scheme'] ?? '', ['http', 'https'], true) && filled($parts['host'] ?? null);
    }

    private function generate(Media $media): ?string
    {
        $disk = Storage::disk($media->disk ?: 'public');
        $name = 'social/'.$media->uuid.'-'.substr((string) $media->checksum, 0, 8).'.jpg';
        $url = $this->base.'/storage/'.$name;
        if ($disk->exists($name)) {
            return $url;
        }
        $widths = array_map('intval', (array) $media->widths);
        $source = $widths === [] ? $media->path() : $media->path(max($widths));
        if (! $disk->exists($source)) {
            return null;
        }
        try {
            $jpeg = Image::decodePath($disk->path($source))->cover(self::WIDTH, self::HEIGHT)->encodeUsingFormat(Format::JPEG, quality: 82);
            $disk->put($name, (string) $jpeg);
        } catch (Throwable) {
            return null;
        }

        return $url;
    }
}
