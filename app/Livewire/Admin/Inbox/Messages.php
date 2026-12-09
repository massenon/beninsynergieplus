<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Inbox;

use App\Enums\ContactStatus;
use App\Enums\ContactSubject;
use App\Livewire\Admin\RelationList;
use App\Models\ContactMessage;
use App\Support\Hash;
use App\Support\Mask;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/** MSG-1 : boîte de réception des messages de contact (filtres, indicateurs, actions groupées lu / indésirable / archivé). */
class Messages extends RelationList
{
    public const AGED_DAYS = 5;

    public static function kind(): string
    {
        return 'messages';
    }

    protected function title(): string
    {
        return 'Messages de contact';
    }

    protected function viewPermission(): string
    {
        return 'messages.view';
    }

    protected function exportPermission(): ?string
    {
        return 'messages.reply';
    }

    protected function intro(): string
    {
        return 'Messages reçus par le formulaire de contact. Les coordonnées et le texte sont chiffrés en base et masqués selon votre rôle ; ils peuvent contenir des informations sensibles.';
    }

    /** @param  array<string, string>  $filters */
    public static function newQuery(array $filters, string $search): Builder
    {
        $query = ContactMessage::query()->with('assignee:id,name');
        $status = ContactStatus::tryFrom((string) ($filters['status'] ?? ''));
        $query->when($status, fn ($q) => $q->where('status', $status->value));
        $query->when(ContactSubject::tryFrom((string) ($filters['subject'] ?? '')), fn ($q, $s) => $q->where('subject', $s->value));
        $query->when(($filters['aged'] ?? '') === '1', fn ($q) => $q->whereIn('status', ['new', 'read'])->where('created_at', '<', now()->subDays(self::AGED_DAYS)));
        $query->when(preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($filters['from'] ?? '')) === 1, fn ($q) => $q->whereDate('created_at', '>=', $filters['from']));
        $query->when(preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($filters['to'] ?? '')) === 1, fn ($q) => $q->whereDate('created_at', '<=', $filters['to']));
        $term = trim($search);
        if ($term !== '') {
            str_contains($term, '@')
                ? $query->where('email_hash', Hash::email($term))
                : $query->where('reference', 'like', '%'.addcslashes($term, '%_\\').'%');
        }

        return $query;
    }

    protected function defaultSort(): string
    {
        return 'created_at';
    }

    protected function filterDefs(): array
    {
        return [
            'status' => ['label' => 'Statut', 'options' => collect(ContactStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()],
            'subject' => ['label' => 'Motif', 'options' => collect(ContactSubject::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()],
            'aged' => ['label' => 'Ancienneté', 'options' => ['1' => 'Sans réponse depuis plus de '.self::AGED_DAYS.' jours']],
        ];
    }

    protected function indicators(): array
    {
        return [
            ['label' => 'Nouveaux', 'value' => ContactMessage::query()->where('status', 'new')->count(), 'filter' => ['status' => 'new']],
            ['label' => 'Lus, sans réponse', 'value' => ContactMessage::query()->where('status', 'read')->count(), 'filter' => ['status' => 'read']],
            ['label' => 'Sans réponse depuis plus de '.self::AGED_DAYS.' jours', 'value' => ContactMessage::query()->whereIn('status', ['new', 'read'])->where('created_at', '<', now()->subDays(self::AGED_DAYS))->count(), 'filter' => ['aged' => '1']],
            ['label' => 'Indésirables', 'value' => ContactMessage::query()->where('status', 'spam')->count(), 'filter' => ['status' => 'spam']],
        ];
    }

    protected function bulkActions(): array
    {
        return [
            'read' => ['label' => 'Marquer comme lus', 'permission' => 'messages.reply'],
            'spam' => ['label' => 'Marquer comme indésirables', 'permission' => 'messages.archive', 'confirm' => 'Les messages sortent de la boîte de réception.'],
            'archive' => ['label' => 'Archiver', 'permission' => 'messages.archive', 'confirm' => 'L’échéance de conservation est recalculée à partir d’aujourd’hui.'],
        ];
    }

    /** @param  Collection<int, Model>  $models */
    protected function bulkRead($models): int
    {
        $n = 0;
        foreach ($models as $m) {
            if ($m->status === ContactStatus::New) {
                $m->update(['status' => ContactStatus::Read]);
                $n++;
            }
        }

        return $n;
    }

    /** @param  Collection<int, Model>  $models */
    protected function bulkSpam($models): int
    {
        return $this->setStatus($models, ContactStatus::Spam);
    }

    /** @param  Collection<int, Model>  $models */
    protected function bulkArchive($models): int
    {
        return $this->setStatus($models, ContactStatus::Archived);
    }

    /** @param  Collection<int, Model>  $models */
    private function setStatus($models, ContactStatus $to): int
    {
        $n = 0;
        foreach ($models as $m) {
            if (Gate::allows('update', $m) && $m->status !== $to) {
                $m->forceFill(['status' => $to]);
                $m->refreshRetention();
                $m->save();
                $n++;
            }
        }

        return $n;
    }

    protected function columns(): array
    {
        return [
            'reference' => ['label' => 'Référence', 'sort' => 'reference', 'value' => fn (ContactMessage $m) => $m->reference],
            'created_at' => ['label' => 'Reçu le', 'sort' => 'created_at', 'value' => fn (ContactMessage $m) => $m->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? ''],
            'contact' => ['label' => 'Expéditeur', 'value' => fn (ContactMessage $m, bool $pii) => $m->isAnonymized() ? 'Personne effacée' : ($pii ? $m->name : Mask::email((string) $m->email))],
            'subject' => ['label' => 'Motif', 'value' => fn (ContactMessage $m) => ContactSubject::tryFrom((string) $m->subject)?->label() ?? (string) $m->subject],
            'excerpt' => ['label' => 'Extrait', 'value' => fn (ContactMessage $m, bool $pii) => $pii && ! $m->isAnonymized() ? mb_strimwidth((string) $m->message, 0, 80, '…') : '••••'],
            'assignee' => ['label' => 'Affecté à', 'value' => fn (ContactMessage $m) => $m->assignee?->name ?? '—'],
            'status' => ['label' => 'Statut', 'sort' => 'status', 'badge' => fn (ContactMessage $m) => [$m->status->label(), match ($m->status) {
                ContactStatus::New => 'badge-warn', ContactStatus::Replied => 'badge-ok', ContactStatus::Spam => 'badge-danger', default => 'badge-neutral'
            }]],
        ];
    }

    protected function rowUrl(Model $model): ?string
    {
        return route('admin.messages.show', $model);
    }

    public static function exportHeaders(): array
    {
        return ['Référence', 'Reçu le', 'Nom', 'E-mail', 'Motif', 'Statut', 'Répondu le'];
    }

    public static function exportRow(Model $model, bool $pii): array
    {
        /** @var ContactMessage $m */
        $m = $model;

        return [$m->reference, $m->created_at?->format('Y-m-d H:i'), $pii ? $m->name : mb_substr((string) $m->name, 0, 1).'•••', $pii ? $m->email : Mask::email((string) $m->email),
            ContactSubject::tryFrom((string) $m->subject)?->label() ?? '', $m->status->label(), $m->replied_at?->format('Y-m-d H:i')];
    }
}
