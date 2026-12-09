<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use App\Enums\NewsletterStatus;
use App\Models\ContactMessage;
use App\Models\Donation;
use App\Models\Member;
use App\Models\MembershipApplication;
use App\Models\NewsletterSubscriber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Conservation et purge (plan 8.5 et 8.6). Une fiche dont `retention_until` est échue est ANONYMISÉE (jamais supprimée : les statistiques
 * restent) ; un abonné jamais confirmé dont l'échéance est passée est SUPPRIMÉ. `retention_until` reste vide tant que la durée de la
 * catégorie est illimitée (D-08 : config `besyp.retention.*` à null) : la purge est alors sans effet, ce qui est le comportement voulu
 * jusqu'à la validation des durées par le client. `dryRun` compte sans rien modifier. Le rapport ne contient que des compteurs.
 */
final class PurgeExpired
{
    /** @var array<class-string<Model>, string> modèle => libellé de catégorie */
    public const CATEGORIES = [
        MembershipApplication::class => 'Demandes d’adhésion',
        Member::class => 'Membres',
        ContactMessage::class => 'Messages de contact',
        Donation::class => 'Dons (identité)',
        NewsletterSubscriber::class => 'Abonnés non confirmés',
    ];

    public function __construct(private readonly PersonalDataEraser $eraser) {}

    /** @return array{dry_run: bool, tables: array<string, int>, total: int} */
    public function run(bool $dryRun = false): array
    {
        $tables = [];
        foreach (array_keys(self::CATEGORIES) as $class) {
            $tables[(new $class)->getTable()] = $this->purge($class, $dryRun);
        }
        $report = ['dry_run' => $dryRun, 'tables' => $tables, 'total' => array_sum($tables)];
        activity('purge')->event($dryRun ? 'dry_run' : 'purged')->withProperties($report)->log($dryRun ? 'Purge à blanc' : 'Purge des données arrivées à échéance');

        return $report;
    }

    /** @param  class-string<Model>  $class */
    private function purge(string $class, bool $dryRun): int
    {
        $query = $class::query()->whereNotNull('retention_until')->whereDate('retention_until', '<=', now()->toDateString());
        if (in_array(SoftDeletes::class, class_uses_recursive($class), true)) {
            $query->withoutGlobalScope(SoftDeletingScope::class);
        }
        if ($class === NewsletterSubscriber::class) {
            $query->where('status', NewsletterStatus::Pending->value);
        }
        $n = 0;
        foreach ($query->get() as $record) {
            if ($record->isAnonymized()) {
                continue;
            }
            $n++;
            if ($dryRun) {
                continue;
            }
            $this->eraser->clearAttachments($record);
            $class === NewsletterSubscriber::class ? $record->delete() : $record->anonymize();
        }

        return $n;
    }

    /**
     * Prochaines purges : nombre de fiches par catégorie dont l'échéance tombe dans les `$days` jours (à blanc, rien de modifié).
     *
     * @return array<string, array{label: string, due: int, upcoming: int, months: int|string|null}>
     */
    public function overview(int $days = 30): array
    {
        $out = [];
        foreach (self::CATEGORIES as $class => $label) {
            $query = $class::query()->whereNotNull('retention_until');
            if (in_array(SoftDeletes::class, class_uses_recursive($class), true)) {
                $query->withoutGlobalScope(SoftDeletingScope::class);
            }
            $due = (clone $query)->whereDate('retention_until', '<=', now()->toDateString())->count();
            $upcoming = (clone $query)->whereDate('retention_until', '>', now()->toDateString())->whereDate('retention_until', '<=', now()->addDays($days)->toDateString())->count();
            $out[(new $class)->getTable()] = ['label' => $label, 'due' => $due, 'upcoming' => $upcoming, 'months' => null];
        }

        return $out;
    }
}
