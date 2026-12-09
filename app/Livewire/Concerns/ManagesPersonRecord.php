<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Models\InternalNote;
use App\Models\OutboundEmail;
use App\Services\Admin\PersonMailer;
use App\Services\Privacy\PersonalAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Spatie\Activitylog\Models\Activity;

/**
 * Fonctions communes des fiches personnelles (adhésion, membre, message, don) : coordonnées dévoilées à la demande (journalisé),
 * notes internes, réponse par e-mail, historique SANS valeurs. Le composant fournit `record()`, `replyAddress()` et les permissions.
 */
trait ManagesPersonRecord
{
    use WithToasts;

    #[Locked]
    public int $recordId = 0;

    #[Locked]
    public bool $revealed = false;

    public string $tab = '';

    public string $note = '';

    public string $replySubject = '';

    public string $replyBody = '';

    public string $replyTemplate = '';

    abstract protected function record(): Model;

    abstract protected function replyAddress(): string;

    /** Permission qui autorise notes et réponses. */
    abstract protected function writePermission(): string;

    /** @return list<string> */
    abstract protected function tabs(): array;

    protected function openRecord(Model $model): void
    {
        $this->recordId = (int) $model->getKey();
        $this->tab = $this->tabs()[0];
        PersonalAccess::viewed($model);
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, $this->tabs(), true) ? $tab : $this->tabs()[0];
    }

    /** Dévoile les coordonnées (journalisé). Réservé aux rôles qui ont `members.view_pii`. */
    public function reveal(): void
    {
        abort_unless(Gate::allows('members.view_pii'), 403);
        if (! $this->revealed) {
            $this->revealed = true;
            PersonalAccess::revealed($this->record());
        }
    }

    public function hide(): void
    {
        $this->revealed = false;
    }

    protected function showClear(): bool
    {
        return $this->revealed && Gate::allows('members.view_pii');
    }

    public function applyTemplate(): void
    {
        $tpl = config('besyp.reply_templates.'.$this->replyTemplate);
        if (is_array($tpl)) {
            $this->replySubject = (string) $tpl['subject'];
            $this->replyBody = (string) $tpl['body'];
        }
    }

    public function addNote(): void
    {
        abort_unless(Gate::allows($this->writePermission()), 403);
        $this->validate(['note' => ['required', 'string', 'min:2', 'max:2000']], [], ['note' => 'note']);
        $note = new InternalNote;
        $note->notable()->associate($this->record());
        $note->forceFill(['user_id' => auth()->id(), 'body' => trim($this->note), 'created_at' => now()])->save();
        activity('personal-data')->performedOn($this->record())->causedBy(auth()->user())->event('note_added')->log('Note interne ajoutée');
        $this->note = '';
        $this->success('Note enregistrée');
    }

    public function sendReply(PersonMailer $mailer): void
    {
        abort_unless(Gate::allows($this->writePermission()), 403);
        $this->validate(['replySubject' => ['required', 'string', 'max:190'], 'replyBody' => ['required', 'string', 'min:5', 'max:5000']], [], ['replySubject' => 'objet', 'replyBody' => 'message']);
        $to = $this->replyAddress();
        if ($to === '' || str_ends_with($to, '@anonymise.invalid')) {
            $this->failure('Envoi impossible', 'Cette personne n’a plus d’adresse e-mail utilisable.');

            return;
        }
        $email = $mailer->send($this->record(), $to, $this->replySubject, $this->replyBody, auth()->user());
        $this->afterReply();
        if ($email->status === 'sent') {
            $this->replySubject = $this->replyBody = $this->replyTemplate = '';
            $this->success('Réponse envoyée');
        } else {
            $this->failure('Envoi échoué', 'La réponse est enregistrée dans l’historique avec le statut « échec ».');
        }
    }

    protected function afterReply(): void {}

    /** @return Collection<int, InternalNote> */
    protected function notes(): Collection
    {
        return InternalNote::query()->with('author:id,name')->where('notable_type', $this->record()->getMorphClass())->where('notable_id', $this->recordId)->latest('id')->get();
    }

    /** @return Collection<int, OutboundEmail> */
    protected function emails(): Collection
    {
        return OutboundEmail::query()->with('sender:id,name')->where('mailable_type', $this->record()->getMorphClass())->where('mailable_id', $this->recordId)->latest('id')->get();
    }

    /** Historique de la fiche : date, auteur, action et NOMS des champs modifiés (jamais de valeurs, LOG-AC-01). @return Collection<int, array{at: string, who: string, what: string, keys: string}> */
    protected function history(): Collection
    {
        return Activity::query()->with('causer:id,name')->where('subject_type', $this->record()->getMorphClass())->where('subject_id', $this->recordId)->latest('id')->limit(100)->get()
            ->map(fn (Activity $a): array => [
                'at' => $a->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? '',
                'who' => $a->causer?->name ?? 'Système',
                'what' => (string) $a->description,
                'keys' => implode(', ', array_keys((array) ($a->properties['attributes'] ?? []))),
            ]);
    }
}
