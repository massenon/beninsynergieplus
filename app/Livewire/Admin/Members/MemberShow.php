<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Members;

use App\Enums\MemberStatus;
use App\Livewire\Concerns\ConfirmsPassword;
use App\Livewire\Concerns\ManagesPersonRecord;
use App\Models\Member;
use App\Services\Privacy\PersonalDataEraser;
use App\Support\Mask;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * MBR-3 : fiche membre (Identité et contact, Adhésion, Notes, Consentement et conservation). Lecture `members.view` ; modification,
 * changement de statut, notes `members.update` ; effacement `privacy.manage` (mot de passe). Passage à « Terminé » : date de fin fixée
 * et échéance de conservation recalculée à partir de cette date.
 */
#[Layout('components.layouts.admin')]
class MemberShow extends Component
{
    use ConfirmsPassword;
    use ManagesPersonRecord;

    #[Url(as: 'onglet')]
    public string $tab = '';

    /** @var array{first_name: string, last_name: string, email: string, phone: string, city: string} */
    public array $identity = ['first_name' => '', 'last_name' => '', 'email' => '', 'phone' => '', 'city' => ''];

    public string $endReason = '';

    public string $endDate = '';

    public function mount(Member $member): void
    {
        Gate::authorize('view', $member);
        $this->openRecord($member);
        $this->endDate = now()->toDateString();
    }

    public function hydrate(): void
    {
        Gate::authorize('members.view');
    }

    protected function tabs(): array
    {
        return ['identite', 'adhesion', 'notes', 'consentement'];
    }

    protected function record(): Model
    {
        return $this->member();
    }

    protected function member(): Member
    {
        return Member::query()->findOrFail($this->recordId);
    }

    protected function replyAddress(): string
    {
        return (string) $this->member()->email;
    }

    protected function writePermission(): string
    {
        return 'members.update';
    }

    protected function sensitiveActions(): array
    {
        return ['erase'];
    }

    /** Charge les valeurs en clair dans le formulaire : seulement après « Afficher les coordonnées » (journalisé). */
    public function edit(): void
    {
        Gate::authorize('members.update');
        $this->reveal();
        $m = $this->member();
        $this->identity = ['first_name' => (string) $m->first_name, 'last_name' => (string) $m->last_name, 'email' => (string) $m->email, 'phone' => (string) $m->phone, 'city' => (string) $m->city];
        $this->dispatch('open-modal', name: 'member-identity');
    }

    public function saveIdentity(): void
    {
        Gate::authorize('members.update');
        abort_unless($this->revealed, 403);
        $data = $this->validate([
            'identity.first_name' => ['required', 'string', 'max:120'], 'identity.last_name' => ['required', 'string', 'max:120'],
            'identity.email' => ['required', 'email:rfc', 'max:190'], 'identity.phone' => ['nullable', 'string', 'max:40'], 'identity.city' => ['nullable', 'string', 'max:120'],
        ], [], ['identity.first_name' => 'prénom', 'identity.last_name' => 'nom', 'identity.email' => 'e-mail', 'identity.phone' => 'téléphone', 'identity.city' => 'ville'])['identity'];
        $this->member()->update($data);
        $this->dispatch('close-modal', name: 'member-identity');
        $this->success('Fiche mise à jour');
    }

    public function suspend(): void
    {
        Gate::authorize('members.update');
        $m = $this->member();
        if ($m->status === MemberStatus::Active) {
            $m->update(['status' => MemberStatus::Suspended]);
            $this->success('Membre suspendu');
        }
    }

    public function reactivate(): void
    {
        Gate::authorize('members.update');
        $m = $this->member();
        if ($m->status !== MemberStatus::Active) {
            $m->forceFill(['status' => MemberStatus::Active, 'left_at' => null, 'end_reason' => null, 'retention_until' => null])->save();
            $this->success('Membre réactivé');
        }
    }

    public function endMembership(): void
    {
        Gate::authorize('members.update');
        $this->validate(['endDate' => ['required', 'date', 'before_or_equal:today'], 'endReason' => ['nullable', 'string', 'max:500']], [], ['endDate' => 'date de fin', 'endReason' => 'motif']);
        $m = $this->member();
        if ($m->status === MemberStatus::Ended) {
            return;
        }
        $left = Carbon::parse($this->endDate);
        $m->forceFill(['status' => MemberStatus::Ended, 'left_at' => $left->toDateString(), 'end_reason' => trim($this->endReason) ?: null]);
        $m->refreshRetention($left);
        $m->save();
        $this->dispatch('close-modal', name: 'member-end');
        $this->success('Adhésion terminée', $m->retention_until ? 'Échéance de conservation : '.$m->retention_until->format('d/m/Y').'.' : 'Durée de conservation illimitée tant qu’elle n’est pas validée.');
    }

    public function openEnd(): void
    {
        Gate::authorize('members.update');
        $this->resetErrorBag();
        $this->dispatch('open-modal', name: 'member-end');
    }

    public function erase(PersonalDataEraser $eraser): void
    {
        Gate::authorize('privacy.manage');
        if (! $this->requirePassword('erase')) {
            return;
        }
        $counts = $eraser->eraseByEmail((string) $this->member()->email, auth()->user());
        $this->success('Données effacées', array_sum($counts).' fiche(s) anonymisée(s).');
        $this->redirect(route('admin.members.index'), navigate: true);
    }

    public function render(): View
    {
        $m = $this->member();
        $clear = $this->showClear();

        return view('livewire.admin.members.member-show', [
            'm' => $m, 'clear' => $clear,
            'can' => ['update' => Gate::allows('members.update'), 'pii' => Gate::allows('members.view_pii'), 'erase' => Gate::allows('privacy.manage')],
            'name' => $m->isAnonymized() ? 'Personne effacée' : ($clear ? $m->first_name.' '.$m->last_name : mb_substr((string) $m->first_name, 0, 1).'••• '.mb_substr((string) $m->last_name, 0, 1).'•••'),
            'email' => $clear ? (string) $m->email : Mask::email((string) $m->email),
            'phone' => $clear ? (string) $m->phone : Mask::phone((string) $m->phone),
            'notes' => $this->tab === 'notes' ? $this->notes() : collect(),
            'subscriptions' => $this->tab === 'adhesion' ? $m->subscriptions()->get() : collect(),
        ])->title('Membre '.$m->member_number);
    }
}
