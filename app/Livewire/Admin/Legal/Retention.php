<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Legal;

use App\Livewire\Concerns\WithToasts;
use App\Services\Privacy\PurgeExpired;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Activitylog\Models\Activity;

/**
 * LEG « Conservation » : durées par catégorie (lecture ; elles se règlent dans config/besyp.php après validation du client, D-08), prochaines
 * purges, derniers rapports et EXÉCUTION À BLANC. La purge réelle est la commande planifiée `besyp:purge-expired`, jamais lancée depuis l'écran.
 * Lecture `privacy.view` ; exécution à blanc `privacy.manage`.
 */
#[Layout('components.layouts.admin')]
class Retention extends Component
{
    use WithToasts;

    /** @var array<string, int>|null résultat de la dernière exécution à blanc */
    public ?array $dry = null;

    public function mount(): void
    {
        Gate::authorize('privacy.view');
    }

    public function hydrate(): void
    {
        Gate::authorize('privacy.view');
    }

    public function dryRun(PurgeExpired $purger): void
    {
        abort_unless(Gate::allows('privacy.manage'), 403);
        $this->dry = $purger->run(true)['tables'];
        $this->success('Exécution à blanc terminée', 'Rien n’a été modifié.');
    }

    public function render(PurgeExpired $purger): View
    {
        $durations = [
            'membership_applications' => config('besyp.retention.applications_rejected_months'), 'contact_messages' => config('besyp.retention.messages_archived_months'),
            'newsletter_subscribers' => config('besyp.retention.newsletter_unconfirmed_days'), 'donations' => config('besyp.retention.donations_months'), 'members' => config('besyp.retention.members_months'),
        ];
        $overview = $purger->overview(30);

        return view('livewire.admin.legal.retention', [
            'rows' => collect($overview)->map(fn (array $o, string $table): array => $o + ['duration' => $durations[$table] ?? null, 'unit' => $table === 'newsletter_subscribers' ? 'jours' : 'mois']),
            'reports' => Activity::query()->where('log_name', 'purge')->latest('id')->limit(10)->get(),
            'canRun' => Gate::allows('privacy.manage'),
        ])->title('Conservation');
    }
}
