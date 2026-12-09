<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Services\Seo\AltReview;
use Illuminate\Console\Command;

/**
 * Propositions de textes alternatifs (statut « proposé ») pour les médias importés sans alt.
 * Sans `--load`, lecture seule : la commande n'écrit JAMAIS dans la base ; avec `--load`, elle remplit seulement la file de revue (jamais `media.alt`). L'éditeur valide dans la médiathèque (phase 7.2) ;
 * tant qu'un alt n'est pas validé, le média reste hors des pages publiques « prêtes » (Media::isReadyForPublic).
 */
class AltProposals extends Command
{
    protected $description = "Liste les propositions de textes alternatifs (statut « proposé ») des médias sans alt ; n'écrit rien dans media.alt";

    protected $signature = 'besyp:alt-proposals {--csv= : écrire un fichier CSV de relecture (source_key, alt proposé, titre proposé, décision)} {--load : charger les propositions dans la file de revue de l’administration (table media_alt_reviews, statut « proposed » ; media.alt reste vide)}';

    public function handle(): int
    {
        $data = json_decode((string) file_get_contents(database_path('seeders/data/alt_proposals.json')), true, 512, JSON_THROW_ON_ERROR);
        $items = $data['items'];
        $inDb = Media::query()->whereIn('source_key', array_column($items, 'source_key'))->pluck('alt', 'source_key');

        $rows = [];
        foreach ($items as $item) {
            $state = ! $inDb->has($item['source_key']) ? 'média absent' : (filled($inDb[$item['source_key']]) ? 'alt déjà validé : proposition ignorée' : 'à valider');
            $rows[] = [$item['source_key'], $item['status'], $state, mb_strimwidth($item['alt'], 0, 70, '…')];
        }
        $this->table(['Média', 'Statut', 'Base', 'Alt proposé'], $rows);
        $this->components->info(count($items).' propositions, aucune appliquée (à valider par l\'éditeur).');

        if ($this->option('load')) {
            $count = app(AltReview::class)->load();
            $this->components->info("File de revue : {$count['created']} créée(s), {$count['existing']} déjà présente(s), {$count['ignored']} ignorée(s). media.alt n'est pas modifié.");
        }

        if ($path = $this->option('csv')) {
            $h = fopen($path, 'w');
            fwrite($h, "\xEF\xBB\xBF");
            fputcsv($h, ['source_key', 'alt_propose', 'titre_propose', 'statut', 'decision_editeur (valider/corriger/rejeter)', 'alt_final'], ';');
            foreach ($items as $item) {
                fputcsv($h, [$item['source_key'], $item['alt'], $item['title'], $item['status'], '', ''], ';');
            }
            fclose($h);
            $this->components->info("CSV écrit : {$path}");
        }

        return self::SUCCESS;
    }
}
