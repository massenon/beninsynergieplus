<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Media;
use App\Services\Media\MediaLibrary;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Variantes d'image en file d'attente (plan 7.2) : le fichier principal est déjà utilisable en attendant. */
class GenerateMediaVariants implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(public int $mediaId, public int $sourceWidth = 0) {}

    public function handle(MediaLibrary $library): void
    {
        $media = Media::query()->find($this->mediaId);
        if ($media !== null) {
            $library->variants($media);
        }
    }
}
