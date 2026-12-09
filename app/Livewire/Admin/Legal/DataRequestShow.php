<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Legal;

use App\Enums\DataRequestStatus;
use App\Enums\DataRequestType;
use App\Livewire\Concerns\ConfirmsPassword;
use App\Livewire\Concerns\WithToasts;
use App\Models\DataRequest;
use App\Services\Privacy\PersonalAccess;
use App\Services\Privacy\PersonalDataEraser;
use App\Support\Mask;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * LEG « Droits des personnes » : création et traitement d'une demande (`privacy.manage`). Reçue -> en cours -> clôturée ; la clôture exige
 * un résultat et garde sa trace. Une demande d'effacement peut déclencher l'effacement de la personne (mot de passe exigé).
 */
#[Layout('components.layouts.admin')]
class DataRequestShow extends Component
{
    use ConfirmsPassword;
    use WithToasts;

    #[Locked]
    public int $requestId = 0;

    public string $email = '';

    public string $type = 'access';

    public string $received = '';

    public string $outcome = '';

    #[Locked]
    public bool $revealed = false;

    public function mount(?DataRequest $dataRequest = null): void
    {
        Gate::authorize('privacy.view');
        $this->received = now()->toDateString();
        if ($dataRequest?->exists) {
            $this->requestId = $dataRequest->id;
            $this->outcome = (string) $dataRequest->outcome;
        } else {
            abort_unless(Gate::allows('privacy.manage'), 403);
        }
    }

    public function hydrate(): void
    {
        Gate::authorize('privacy.view');
    }

    protected function sensitiveActions(): array
    {
        return ['erasePerson'];
    }

    private function current(): ?DataRequest
    {
        return $this->requestId > 0 ? DataRequest::query()->findOrFail($this->requestId) : null;
    }

    public function create(): void
    {
        abort_unless(Gate::allows('privacy.manage'), 403);
        $data = $this->validate([
            'email' => ['required', 'email:rfc', 'max:190'], 'type' => ['required', 'in:'.implode(',', DataRequestType::values())], 'received' => ['required', 'date', 'before_or_equal:today'],
        ], [], ['email' => 'e-mail du demandeur', 'type' => 'type', 'received' => 'date de réception']);
        $received = Carbon::parse($data['received']);
        $request = new DataRequest;
        $request->forceFill(['type' => DataRequestType::from($data['type']), 'requester_email' => $data['email'], 'status' => DataRequestStatus::Received, 'received_at' => $received, 'due_at' => $received->copy()->addMonth()->toDateString(), 'handled_by' => auth()->id()])->save();
        $this->success('Demande enregistrée', 'Référence '.$request->reference.' ; échéance le '.$request->due_at->format('d/m/Y').'.');
        $this->redirect(route('admin.privacy.requests.show', $request), navigate: true);
    }

    public function start(): void
    {
        abort_unless(Gate::allows('privacy.manage'), 403);
        $r = $this->current();
        if ($r?->status === DataRequestStatus::Received) {
            $r->forceFill(['status' => DataRequestStatus::InProgress, 'handled_by' => $r->handled_by ?? auth()->id()])->save();
            $this->success('Demande prise en charge');
        }
    }

    public function close(): void
    {
        abort_unless(Gate::allows('privacy.manage'), 403);
        $r = $this->current();
        if ($r === null || $r->status === DataRequestStatus::Closed) {
            return;
        }
        $this->validate(['outcome' => ['required', 'string', 'min:5', 'max:255']], [], ['outcome' => 'résultat']);
        $r->forceFill(['status' => DataRequestStatus::Closed, 'closed_at' => now(), 'handled_by' => $r->handled_by ?? auth()->id(), 'outcome' => trim($this->outcome)])->save();
        $this->success('Demande clôturée');
    }

    public function reveal(): void
    {
        abort_unless(Gate::allows('members.view_pii'), 403);
        $this->revealed = true;
        if ($r = $this->current()) {
            PersonalAccess::revealed($r, 'e-mail du demandeur');
        }
    }

    /** Effacement de la personne (demande de type « effacement ») : mot de passe récent exigé. Clôture la demande avec le résultat. */
    public function erasePerson(PersonalDataEraser $eraser): void
    {
        abort_unless(Gate::allows('privacy.manage'), 403);
        $r = $this->current();
        if ($r === null || $r->type !== DataRequestType::Erasure || $r->isAnonymized()) {
            return;
        }
        if (! $this->requirePassword('erasePerson')) {
            return;
        }
        $counts = $eraser->eraseByEmail((string) $r->requester_email, auth()->user(), $r);
        $r->refresh();
        $r->forceFill(['status' => DataRequestStatus::Closed, 'closed_at' => now(), 'handled_by' => $r->handled_by ?? auth()->id(), 'outcome' => 'Données effacées : '.array_sum($counts).' fiche(s) anonymisée(s).'])->save();
        $this->success('Données effacées', 'La demande est clôturée.');
    }

    public function render(): View
    {
        $r = $this->current();

        return view('livewire.admin.legal.data-request-show', [
            'r' => $r, 'can' => ['manage' => Gate::allows('privacy.manage'), 'pii' => Gate::allows('members.view_pii')],
            'types' => collect(DataRequestType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all(),
            'email_shown' => $r === null ? '' : ($this->revealed && Gate::allows('members.view_pii') ? (string) $r->requester_email : Mask::email((string) $r->requester_email)),
            'message' => $r?->contactMessage,
        ])->title($r ? 'Demande '.$r->reference : 'Nouvelle demande de droits');
    }
}
