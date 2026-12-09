<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\DataRequestStatus;
use App\Models\DataRequest;
use App\Models\MembershipApplication;
use App\Services\Forms\AdminNotifier;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Notifications internes d'échéance (plan 8.7) : demandes de droits à J-7 ou en retard, demandes d'adhésion ouvertes depuis plus de
 * 5 jours. Une seule notification par type et par jour ; elles ne contiennent aucun nom, e-mail ni contenu (références seulement).
 */
class NotifyDeadlines extends Command
{
    protected $signature = 'besyp:notify-deadlines';

    protected $description = 'Prévient l’équipe des échéances proches (droits des personnes, demandes d’adhésion en retard)';

    public function handle(AdminNotifier $notifier): int
    {
        $rights = DataRequest::query()->where('status', '!=', DataRequestStatus::Closed->value)->whereDate('due_at', '<=', now()->addDays(7)->toDateString())->count();
        if ($rights > 0 && Cache::add('deadlines.rights.'.now()->toDateString(), 1, now()->endOfDay())) {
            $notifier->notify('privacy.view', 'Droits des personnes : échéance proche', $rights.' demande(s) arrivent à échéance dans 7 jours ou sont en retard.', route('admin.privacy.requests'));
        }
        $aged = MembershipApplication::query()->whereIn('status', ['new', 'in_review'])->where('submitted_at', '<', now()->subDays(5))->count();
        if ($aged > 0 && Cache::add('deadlines.applications.'.now()->toDateString(), 1, now()->endOfDay())) {
            $notifier->notify('applications.review', 'Adhésions à traiter', $aged.' demande(s) attendent depuis plus de 5 jours.', route('admin.applications.index', ['f' => ['aged' => '1']]));
        }
        $this->info("Droits : {$rights} ; adhésions en retard : {$aged}.");

        return self::SUCCESS;
    }
}
