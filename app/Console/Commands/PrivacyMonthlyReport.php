<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Forms\AdminNotifier;
use App\Services\Privacy\PurgeExpired;
use Illuminate\Console\Command;
use Spatie\Activitylog\Models\Activity;

/** Rapport mensuel de conservation (plan 8.6) : dernières purges et échéances du mois à venir, en compteurs seulement. */
class PrivacyMonthlyReport extends Command
{
    protected $signature = 'besyp:privacy-report';

    protected $description = 'Journalise et notifie le rapport mensuel de conservation (compteurs, sans donnée personnelle)';

    public function handle(PurgeExpired $purger, AdminNotifier $notifier): int
    {
        $overview = $purger->overview(30);
        $purged = Activity::query()->where('log_name', 'purge')->where('event', 'purged')->where('created_at', '>=', now()->subMonth())->get()
            ->sum(fn (Activity $a): int => (int) ($a->properties['total'] ?? 0));
        $due = array_sum(array_column($overview, 'due'));
        $upcoming = array_sum(array_column($overview, 'upcoming'));
        activity('purge')->event('monthly_report')->withProperties(['purgees_30j' => $purged, 'echues' => $due, 'a_venir_30j' => $upcoming])->log('Rapport mensuel de conservation');
        $notifier->notify('privacy.view', 'Rapport mensuel de conservation', "{$purged} fiche(s) purgée(s) ce mois, {$due} échue(s), {$upcoming} à venir sous 30 jours.", route('admin.privacy.retention'));
        $this->info("Purgées : {$purged} ; échues : {$due} ; à venir : {$upcoming}.");

        return self::SUCCESS;
    }
}
