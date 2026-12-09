<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Inbox;

use App\Enums\ContactStatus;
use App\Enums\ContactSubject;
use App\Enums\DataRequestStatus;
use App\Enums\DataRequestType;
use App\Livewire\Concerns\ConfirmsPassword;
use App\Livewire\Concerns\ManagesPersonRecord;
use App\Models\ContactMessage;
use App\Models\DataRequest;
use App\Services\Privacy\PersonalDataEraser;
use App\Support\Mask;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * MSG-2 : un message de contact (Message, Réponse, Notes, Conservation). Lecture `messages.view` ; réponse, notes, statut Lu `messages.reply` ;
 * indésirable et archivage `messages.archive` ; demande de droits et effacement `privacy.manage`. L'ouverture d'un nouveau message le
 * marque « Lu » (et journalise la lecture) ; la réponse envoyée le marque « Répondu » et fixe la date de dernier échange.
 */
#[Layout('components.layouts.admin')]
class MessageShow extends Component
{
    use ConfirmsPassword;
    use ManagesPersonRecord;

    #[Url(as: 'onglet')]
    public string $tab = '';

    public string $requestType = 'access';

    public function mount(ContactMessage $message): void
    {
        Gate::authorize('view', $message);
        $this->openRecord($message);
        if ($message->status === ContactStatus::New && Gate::allows('messages.reply')) {
            $message->update(['status' => ContactStatus::Read]);
        }
    }

    public function hydrate(): void
    {
        Gate::authorize('messages.view');
    }

    protected function tabs(): array
    {
        return ['message', 'reponse', 'notes', 'conservation'];
    }

    protected function record(): Model
    {
        return $this->message();
    }

    protected function message(): ContactMessage
    {
        return ContactMessage::query()->findOrFail($this->recordId);
    }

    protected function replyAddress(): string
    {
        return (string) $this->message()->email;
    }

    protected function writePermission(): string
    {
        return 'messages.reply';
    }

    protected function sensitiveActions(): array
    {
        return ['erase'];
    }

    protected function afterReply(): void
    {
        $m = $this->message();
        $last = $m->emails()->latest('id')->first();
        if ($last && $last->status === 'sent') {
            $m->forceFill(['status' => ContactStatus::Replied, 'replied_at' => now(), 'replied_by' => auth()->id(), 'last_contact_at' => now()])->save();
        }
    }

    public function markSpam(): void
    {
        $this->move(ContactStatus::Spam, 'Message classé indésirable');
    }

    public function archive(): void
    {
        $this->move(ContactStatus::Archived, 'Message archivé');
    }

    public function reopen(): void
    {
        abort_unless(Gate::allows('messages.reply'), 403);
        $m = $this->message();
        $m->forceFill(['status' => ContactStatus::Read, 'retention_until' => null])->save();
        $this->success('Message remis dans la boîte de réception');
    }

    private function move(ContactStatus $to, string $done): void
    {
        abort_unless(Gate::allows('messages.archive'), 403);
        $m = $this->message();
        $m->forceFill(['status' => $to]);
        $m->refreshRetention();
        $m->save();
        $this->success($done);
    }

    /** Crée une demande de droits (registre) depuis ce message : échéance = réception + 1 mois. */
    public function createRequest(): void
    {
        abort_unless(Gate::allows('privacy.manage'), 403);
        $type = DataRequestType::tryFrom($this->requestType);
        if ($type === null) {
            return;
        }
        $m = $this->message();
        $request = new DataRequest;
        $request->forceFill(['type' => $type, 'requester_email' => $m->email, 'status' => DataRequestStatus::Received, 'received_at' => now(), 'due_at' => now()->addMonth()->toDateString(), 'handled_by' => auth()->id(), 'contact_message_id' => $m->id])->save();
        $this->success('Demande enregistrée', 'Référence '.$request->reference.' ; échéance le '.$request->due_at->format('d/m/Y').'.');
    }

    public function erase(PersonalDataEraser $eraser): void
    {
        abort_unless(Gate::allows('privacy.manage'), 403);
        if (! $this->requirePassword('erase')) {
            return;
        }
        $counts = $eraser->eraseByEmail((string) $this->message()->email, auth()->user());
        $this->success('Données effacées', array_sum($counts).' fiche(s) anonymisée(s).');
        $this->redirect(route('admin.messages.index'), navigate: true);
    }

    public function render(): View
    {
        $m = $this->message();
        $clear = $this->showClear();
        $anon = $m->isAnonymized();

        return view('livewire.admin.inbox.message-show', [
            'm' => $m, 'clear' => $clear, 'anon' => $anon,
            'can' => ['reply' => Gate::allows('messages.reply'), 'archive' => Gate::allows('messages.archive'), 'pii' => Gate::allows('members.view_pii'), 'privacy' => Gate::allows('privacy.manage')],
            'subjectLabel' => ContactSubject::tryFrom((string) $m->subject)?->label() ?? (string) $m->subject,
            'isTestimony' => $m->subject === ContactSubject::Testimony->value,
            'name' => $anon ? 'Personne effacée' : ($clear ? (string) $m->name : mb_substr((string) $m->name, 0, 1).'•••'),
            'email' => $clear ? (string) $m->email : Mask::email((string) $m->email),
            'phone' => $clear ? (string) $m->phone : Mask::phone((string) $m->phone),
            'notes' => $this->tab === 'notes' ? $this->notes() : collect(),
            'emails' => $this->tab === 'reponse' ? $this->emails() : collect(),
            'templates' => collect((array) config('besyp.reply_templates'))->filter(fn ($t, $k) => str_starts_with($k, 'message_'))->map(fn ($t) => $t['label'])->all(),
            'requests' => $this->tab === 'conservation' ? DataRequest::query()->where('contact_message_id', $m->id)->latest('id')->get() : collect(),
            'requestTypes' => collect(DataRequestType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all(),
        ])->title('Message '.$m->reference);
    }
}
