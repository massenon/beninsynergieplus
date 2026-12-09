<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Legal;

use App\Enums\DataRequestStatus;
use App\Enums\DataRequestType;
use App\Livewire\Admin\RelationList;
use App\Models\DataRequest;
use App\Support\Hash;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** LEG « Droits des personnes » : registre des demandes d'accès, rectification, effacement et opposition. Échéance = réception + 1 mois, alerte à J-7. */
class DataRequests extends RelationList
{
    public static function kind(): string
    {
        return 'data_requests';
    }

    protected function title(): string
    {
        return 'Droits des personnes';
    }

    protected function viewPermission(): string
    {
        return 'privacy.view';
    }

    protected function exportPermission(): ?string
    {
        return 'privacy.manage';
    }

    protected function createUrl(): ?string
    {
        return route('admin.privacy.requests.create');
    }

    protected function createLabel(): string
    {
        return 'Enregistrer une demande';
    }

    protected function createPermission(): ?string
    {
        return 'privacy.manage';
    }

    protected function intro(): string
    {
        return 'Registre des demandes d’exercice de droits. Réponse due sous un mois ; alerte à J-7. Chaque clôture garde sa trace (résultat, date, responsable).';
    }

    /** @param  array<string, string>  $filters */
    public static function newQuery(array $filters, string $search): Builder
    {
        $query = DataRequest::query()->with('handler:id,name');
        $query->when(DataRequestStatus::tryFrom((string) ($filters['status'] ?? '')), fn ($q, $s) => $q->where('status', $s->value));
        $query->when(DataRequestType::tryFrom((string) ($filters['type'] ?? '')), fn ($q, $t) => $q->where('type', $t->value));
        $query->when(($filters['due'] ?? '') === '1', fn ($q) => $q->where('status', '!=', 'closed')->whereDate('due_at', '<=', now()->addDays(7)->toDateString()));
        $term = trim($search);
        if ($term !== '') {
            str_contains($term, '@')
                ? $query->where('requester_email_hash', Hash::email($term))
                : $query->where('reference', 'like', '%'.addcslashes($term, '%_\\').'%');
        }

        return $query;
    }

    protected function defaultSort(): string
    {
        return 'received_at';
    }

    protected function filterDefs(): array
    {
        return [
            'status' => ['label' => 'Statut', 'options' => collect(DataRequestStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()],
            'type' => ['label' => 'Type', 'options' => collect(DataRequestType::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()],
            'due' => ['label' => 'Échéance', 'options' => ['1' => 'À J-7 ou en retard']],
        ];
    }

    protected function indicators(): array
    {
        $open = DataRequest::query()->where('status', '!=', 'closed');

        return [
            ['label' => 'Ouvertes', 'value' => (clone $open)->count(), 'filter' => ['status' => 'received']],
            ['label' => 'En cours', 'value' => DataRequest::query()->where('status', 'in_progress')->count(), 'filter' => ['status' => 'in_progress']],
            ['label' => 'À J-7 ou en retard', 'value' => (clone $open)->whereDate('due_at', '<=', now()->addDays(7)->toDateString())->count(), 'filter' => ['due' => '1']],
            ['label' => 'Clôturées', 'value' => DataRequest::query()->where('status', 'closed')->count(), 'filter' => ['status' => 'closed']],
        ];
    }

    protected function columns(): array
    {
        return [
            'reference' => ['label' => 'Référence', 'sort' => 'reference', 'value' => fn (DataRequest $r) => $r->reference],
            'type' => ['label' => 'Type', 'value' => fn (DataRequest $r) => $r->type->label()],
            'received_at' => ['label' => 'Reçue le', 'sort' => 'received_at', 'value' => fn (DataRequest $r) => $r->received_at?->timezone(config('app.timezone'))->format('d/m/Y') ?? ''],
            'due_at' => ['label' => 'Échéance', 'sort' => 'due_at', 'value' => fn (DataRequest $r) => ($r->due_at?->format('d/m/Y') ?? '').($r->status !== DataRequestStatus::Closed && $r->due_at !== null && $r->due_at->isPast() ? ' (en retard)' : ($r->status !== DataRequestStatus::Closed && $r->due_at !== null && $r->due_at->lte(now()->addDays(7)) ? ' (J-7)' : ''))],
            'handler' => ['label' => 'Responsable', 'value' => fn (DataRequest $r) => $r->handler?->name ?? '—'],
            'status' => ['label' => 'Statut', 'sort' => 'status', 'badge' => fn (DataRequest $r) => [$r->status->label(), match ($r->status) {
                DataRequestStatus::Received => 'badge-warn', DataRequestStatus::InProgress => 'badge-info', default => 'badge-ok'
            }]],
        ];
    }

    protected function rowUrl(Model $model): ?string
    {
        return route('admin.privacy.requests.show', $model);
    }

    public static function exportHeaders(): array
    {
        return ['Référence', 'Type', 'Reçue le', 'Échéance', 'Statut', 'Clôturée le', 'Résultat'];
    }

    public static function exportRow(Model $model, bool $pii): array
    {
        /** @var DataRequest $r */
        $r = $model;

        return [$r->reference, $r->type->label(), $r->received_at?->format('Y-m-d'), $r->due_at?->format('Y-m-d'), $r->status->label(), $r->closed_at?->format('Y-m-d'), $r->outcome];
    }
}
