<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Members;

use App\Enums\ApplicationStatus;
use App\Enums\InterestArea;
use App\Livewire\Concerns\ConfirmsPassword;
use App\Livewire\Concerns\ManagesPersonRecord;
use App\Models\MembershipApplication;
use App\Models\User;
use App\Services\Members\ApplicationWorkflow;
use App\Services\Privacy\PersonalDataEraser;
use App\Support\Mask;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * MBR-2 : fiche d'une demande d'adhésion (Demande, Échanges, Notes, Consentement, Historique), machine à états et effacement.
 * Permissions : lecture `applications.view` ; prendre en charge, notes, réponse `applications.review` ; accepter / refuser
 * `applications.accept` / `.reject` ; rouvrir `applications.override` ; effacer `privacy.manage` (mot de passe). Chaque action revérifie.
 */
#[Layout('components.layouts.admin')]
class ApplicationShow extends Component
{
    use ConfirmsPassword;
    use ManagesPersonRecord;

    #[Url(as: 'onglet')]
    public string $tab = '';

    public string $reason = '';

    public function mount(MembershipApplication $application): void
    {
        Gate::authorize('view', $application);
        $this->openRecord($application);
    }

    public function hydrate(): void
    {
        Gate::authorize('applications.view');
    }

    protected function tabs(): array
    {
        return ['demande', 'echanges', 'notes', 'consentement', 'historique'];
    }

    protected function record(): Model
    {
        return $this->application();
    }

    protected function application(): MembershipApplication
    {
        return MembershipApplication::query()->findOrFail($this->recordId);
    }

    protected function replyAddress(): string
    {
        return (string) $this->application()->email;
    }

    protected function writePermission(): string
    {
        return 'applications.review';
    }

    protected function sensitiveActions(): array
    {
        return ['erase'];
    }

    private function workflow(): ApplicationWorkflow
    {
        return app(ApplicationWorkflow::class);
    }

    public function takeCharge(): void
    {
        Gate::authorize('applications.review');
        $this->run(fn (User $u) => $this->workflow()->takeCharge($this->application(), $u), 'Demande prise en charge');
    }

    public function assignToMe(): void
    {
        Gate::authorize('applications.review');
        $this->application()->update(['assigned_to' => auth()->id()]);
        $this->success('Demande affectée à vous');
    }

    public function accept(): void
    {
        Gate::authorize('applications.accept');
        $this->run(function (User $u) {
            $a = $this->application();
            $member = $this->workflow()->accept($a, $u, Gate::allows('applications.override'));
            $this->success('Demande acceptée', 'La fiche membre '.$member->member_number.' est créée.');
        });
    }

    public function openReject(): void
    {
        Gate::authorize('applications.reject');
        $this->reason = '';
        $this->resetErrorBag();
        $this->dispatch('open-modal', name: 'reject-form');
    }

    public function reject(): void
    {
        Gate::authorize('applications.reject');
        $this->run(fn (User $u) => $this->workflow()->reject($this->application(), $u, $this->reason, Gate::allows('applications.override')), 'Demande refusée');
        if ($this->getErrorBag()->isEmpty()) {
            $this->reason = '';
            $this->dispatch('close-modal', name: 'reject-form');
        }
    }

    public function archive(): void
    {
        Gate::authorize('applications.review');
        $this->run(fn (User $u) => $this->workflow()->archive($this->application(), $u), 'Demande archivée');
    }

    public function reopen(): void
    {
        Gate::authorize('applications.override');
        $this->run(fn (User $u) => $this->workflow()->reopen($this->application(), $u), 'Décision rouverte');
    }

    /** Effacement de la personne (droit à l'effacement) : mot de passe récent exigé. */
    public function erase(PersonalDataEraser $eraser): void
    {
        Gate::authorize('privacy.manage');
        if (! $this->requirePassword('erase')) {
            return;
        }
        $counts = $eraser->eraseByEmail((string) $this->application()->email, auth()->user());
        $this->success('Données effacées', array_sum($counts).' fiche(s) anonymisée(s).');
        $this->redirect(route('admin.applications.index'), navigate: true);
    }

    private function run(callable $action, string $done = ''): void
    {
        try {
            $action(auth()->user());
            if ($done !== '') {
                $this->success($done);
            }
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError($field === 'status' ? 'reason' : $field, $messages[0]);
            }
            $this->failure('Action impossible', (string) collect($e->errors())->flatten()->first());
        }
    }

    public function render(): View
    {
        $a = $this->application();
        $clear = $this->showClear();
        $override = Gate::allows('applications.override');
        $next = $a->status->next($override);

        return view('livewire.admin.members.application-show', [
            'a' => $a, 'clear' => $clear, 'can' => [
                'review' => Gate::allows('applications.review'), 'accept' => Gate::allows('applications.accept'), 'reject' => Gate::allows('applications.reject'),
                'override' => $override, 'pii' => Gate::allows('members.view_pii'), 'erase' => Gate::allows('privacy.manage'),
            ],
            'moves' => array_map(fn (ApplicationStatus $s): string => $s->value, $next),
            'name' => $clear ? $a->first_name.' '.$a->last_name : ($a->isAnonymized() ? 'Personne effacée' : $this->maskName($a)),
            'email' => $clear ? (string) $a->email : Mask::email((string) $a->email),
            'phone' => $clear ? (string) $a->phone : Mask::phone((string) $a->phone),
            'interestLabels' => collect((array) $a->interests)->map(fn ($i) => InterestArea::tryFrom((string) $i)?->label() ?? (string) $i)->all(),
            'notes' => $this->tab === 'notes' ? $this->notes() : collect(), 'emails' => $this->tab === 'echanges' ? $this->emails() : collect(),
            'history' => $this->tab === 'historique' ? $this->history() : collect(),
            'consents' => $this->tab === 'consentement' ? $a->consents()->with('legalVersion.document:id,title')->latest('granted_at')->get() : collect(),
            'templates' => collect((array) config('besyp.reply_templates'))->filter(fn ($t, $k) => str_starts_with($k, 'application_'))->map(fn ($t) => $t['label'])->all(),
            'contactable' => ! $a->isAnonymized(),
        ])->title('Demande '.$a->reference);
    }

    private function maskName(MembershipApplication $a): string
    {
        return mb_substr((string) $a->first_name, 0, 1).'••• '.mb_substr((string) $a->last_name, 0, 1).'•••';
    }
}
