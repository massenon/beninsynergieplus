<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\PublicationStatus;
use App\Models\Article;
use App\Models\Event;
use App\Models\Page;
use App\Services\Site\ContentReader;
use Illuminate\Console\Command;

/** Publication programmée (plan 7.3) : passe « programmé » à « publié » dès que la date est atteinte, puis invalide le cache public. */
class PublishScheduled extends Command
{
    protected $signature = 'besyp:publish-scheduled';

    protected $description = 'Publie les pages, articles et événements programmés dont la date est atteinte';

    public function handle(): int
    {
        $n = 0;
        foreach ([Page::class, Article::class, Event::class] as $model) {
            $model::query()->where('status', PublicationStatus::Scheduled->value)->where('published_at', '<=', now())->get()->each(function ($row) use (&$n): void {
                $row->forceFill(['status' => PublicationStatus::Published->value])->save();
                activity('content')->performedOn($row)->event('published')->log('Publication programmée effectuée');
                $n++;
            });
        }
        if ($n > 0) {
            ContentReader::flush();
        }
        $this->info("{$n} contenu(s) publié(s).");

        return self::SUCCESS;
    }
}
