<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Donations;

use App\Livewire\Concerns\ConfirmsPassword;
use App\Livewire\Concerns\ManagesPersonRecord;
use App\Models\Donation;
use App\Services\Privacy\PersonalDataEraser;
use App\Support\Mask;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * DON-2 : fiche d'un don (Demande, Confirmation, Échanges, Notes, Conservation). Lecture `donations.view` ; notes et réponse `donations.confirm` ;
 * effacement `privacy.manage`. Les changements d'état (confirmer, rapprocher, annuler, rembourser, attestation) restent sur la liste, où
 * ils sont journalisés au registre des dons. Aucune donnée bancaire n'est saisie ni stockée.
 */
#[Layout('components.layouts.admin')]
class Show extends Component
{
    use ConfirmsPassword;
    use ManagesPersonRecord;

    #[Url(as: 'onglet')]
    public string $tab = '';

    public function mount(Donation $donation): void
    {
        Gate::authorize('donations.view');
        $this->openRecord($donation);
    }

    public function hydrate(): void
    {
        Gate::authorize('donations.view');
    }

    protected function tabs(): array
    {
        return ['demande', 'confirmation', 'echanges', 'notes', 'conservation'];
    }

    protected function record(): Model
    {
        return $this->donation();
    }

    protected function donation(): Donation
    {
        return Donation::query()->findOrFail($this->recordId);
    }

    protected function replyAddress(): string
    {
        return (string) $this->donation()->email;
    }

    protected function writePermission(): string
    {
        return 'donations.confirm';
    }

    protected function sensitiveActions(): array
    {
        return ['erase'];
    }

    public function erase(PersonalDataEraser $eraser): void
    {
        abort_unless(Gate::allows('privacy.manage'), 403);
        if (! $this->requirePassword('erase')) {
            return;
        }
        $counts = $eraser->eraseByEmail((string) $this->donation()->email, auth()->user());
        $this->success('Données effacées', array_sum($counts).' fiche(s) anonymisée(s).');
        $this->redirect(route('admin.donations.index'), navigate: true);
    }

    public function render(): View
    {
        $d = $this->donation();
        $clear = $this->showClear();
        $anon = $d->isAnonymized();

        return view('livewire.admin.donations.show', [
            'd' => $d->load(['fund', 'certificates', 'ledgerEntries']), 'clear' => $clear, 'anon' => $anon,
            'can' => ['pii' => Gate::allows('members.view_pii'), 'write' => Gate::allows('donations.confirm'), 'erase' => Gate::allows('privacy.manage')],
            'name' => $anon ? 'Donateur anonymisé' : ($clear ? $d->first_name.' '.$d->last_name : mb_substr((string) $d->first_name, 0, 1).'••• '.mb_substr((string) $d->last_name, 0, 1).'•••'),
            'email' => $clear ? (string) $d->email : Mask::email((string) $d->email),
            'notes' => $this->tab === 'notes' ? $this->notes() : collect(),
            'emails' => $this->tab === 'echanges' ? $this->emails() : collect(),
        ])->title('Don '.$d->reference);
    }
}
