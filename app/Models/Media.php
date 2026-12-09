<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LicenseStatus;
use App\Models\Concerns\HasSource;
use App\Models\Concerns\LogsChanges;
use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/** Modèle Media (voir docs/BASE_DE_DONNEES.md). */
#[Fillable(['collection', 'disk', 'directory', 'base_name', 'extension', 'widths', 'width', 'height', 'mime', 'size', 'checksum', 'alt', 'title', 'caption', 'credit', 'license_status', 'license_note', 'uploaded_by', 'uuid'])]
class Media extends Model
{
    /** @use HasFactory<MediaFactory> */
    use HasFactory, HasSource, LogsChanges, SoftDeletes;

    protected $table = 'media';

    protected function casts(): array
    {
        return [
            'widths' => 'array',
            'license_status' => LicenseStatus::class,
            'width' => 'integer',
            'height' => 'integer',
            'size' => 'integer',
            'edited_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Media $media): void {
            $media->uuid ??= (string) Str::ulid();
        });
    }

    /** Média utilisable en public : texte alternatif et titre renseignés (RG « alt requis »). */
    public function isReadyForPublic(): bool
    {
        return filled($this->alt) && filled($this->title);
    }

    public function path(?int $width = null): string
    {
        $suffix = $width !== null ? "-{$width}" : '';

        return trim($this->directory.'/'.$this->base_name.$suffix.'.'.$this->extension, '/');
    }

    /** Adresse publique (relative) d'une variante ; sans largeur : la plus petite disponible. */
    public function publicUrl(?int $width = null): string
    {
        $widths = array_map('intval', (array) $this->widths);
        $w = $width ?? ($widths === [] ? null : min($widths));

        return '/storage/'.$this->path($w);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** @param  Builder<static>  $query */
    public function scopeReadyForPublic(Builder $query): void
    {
        $query->whereNotNull('alt')->where('alt', '!=', '')->whereNotNull('title')->where('title', '!=', '');
    }
}
