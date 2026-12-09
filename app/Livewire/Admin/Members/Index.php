<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Members;

use App\Enums\MemberStatus;
use App\Livewire\Admin\RelationList;
use App\Models\Member;
use App\Support\Hash;
use App\Support\Mask;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** MBR-3 : membres (liste, filtres, export). Création automatique à l'acceptation d'une demande ; création manuelle `members.create`. */
class Index extends RelationList
{
    public static function kind(): string
    {
        return 'members';
    }

    protected function title(): string
    {
        return 'Membres';
    }

    protected function viewPermission(): string
    {
        return 'members.view';
    }

    protected function exportPermission(): ?string
    {
        return 'members.export';
    }

    protected function createUrl(): ?string
    {
        return route('admin.members.create');
    }

    protected function createLabel(): string
    {
        return 'Ajouter un membre';
    }

    protected function createPermission(): ?string
    {
        return 'members.create';
    }

    protected function intro(): string
    {
        return 'Fiches des membres, créées à l’acceptation d’une demande d’adhésion ou à la main. Noms et coordonnées masqués selon votre rôle.';
    }

    /** @param  array<string, string>  $filters */
    public static function newQuery(array $filters, string $search): Builder
    {
        $query = Member::query();
        $status = MemberStatus::tryFrom((string) ($filters['status'] ?? ''));
        $query->when($status, fn ($q) => $q->where('status', $status->value));
        $query->when(($filters['due'] ?? '') === '1', fn ($q) => $q->whereNotNull('retention_until')->whereDate('retention_until', '<=', now()->addDays(30)->toDateString()));
        $query->when(preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($filters['from'] ?? '')) === 1, fn ($q) => $q->whereDate('joined_at', '>=', $filters['from']));
        $query->when(preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($filters['to'] ?? '')) === 1, fn ($q) => $q->whereDate('joined_at', '<=', $filters['to']));
        $term = trim($search);
        if ($term !== '') {
            str_contains($term, '@')
                ? $query->where('email_hash', Hash::email($term))
                : $query->where('member_number', 'like', '%'.addcslashes($term, '%_\\').'%');
        }

        return $query;
    }

    protected function defaultSort(): string
    {
        return 'joined_at';
    }

    protected function filterDefs(): array
    {
        return [
            'status' => ['label' => 'Statut', 'options' => collect(MemberStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()],
            'due' => ['label' => 'Conservation', 'options' => ['1' => 'Échéance sous 30 jours']],
        ];
    }

    protected function indicators(): array
    {
        return [
            ['label' => 'Membres actifs', 'value' => Member::query()->where('status', 'active')->count(), 'filter' => ['status' => 'active']],
            ['label' => 'Suspendus', 'value' => Member::query()->where('status', 'suspended')->count(), 'filter' => ['status' => 'suspended']],
            ['label' => 'Terminés', 'value' => Member::query()->where('status', 'ended')->count(), 'filter' => ['status' => 'ended']],
            ['label' => 'Échéance de conservation sous 30 jours', 'value' => Member::query()->whereNotNull('retention_until')->whereDate('retention_until', '<=', now()->addDays(30)->toDateString())->count(), 'filter' => ['due' => '1']],
        ];
    }

    protected function columns(): array
    {
        return [
            'member_number' => ['label' => 'Numéro', 'sort' => 'member_number', 'value' => fn (Member $m) => $m->member_number],
            'name' => ['label' => 'Nom', 'value' => fn (Member $m, bool $pii) => $m->isAnonymized() ? 'Personne effacée' : ($pii ? $m->first_name.' '.$m->last_name : mb_substr((string) $m->first_name, 0, 1).'••• '.mb_substr((string) $m->last_name, 0, 1).'•••')],
            'city' => ['label' => 'Ville', 'value' => fn (Member $m, bool $pii) => $pii ? (string) $m->city : ''],
            'joined_at' => ['label' => 'Adhésion', 'sort' => 'joined_at', 'value' => fn (Member $m) => $m->joined_at?->format('d/m/Y') ?? ''],
            'left_at' => ['label' => 'Fin', 'value' => fn (Member $m) => $m->left_at?->format('d/m/Y') ?? '—'],
            'retention' => ['label' => 'Échéance de conservation', 'value' => fn (Member $m) => $m->retention_until?->format('d/m/Y') ?? 'Illimitée'],
            'status' => ['label' => 'Statut', 'sort' => 'status', 'badge' => fn (Member $m) => [$m->status->label(), match ($m->status) {
                MemberStatus::Active => 'badge-ok', MemberStatus::Suspended => 'badge-warn', default => 'badge-neutral'
            }]],
        ];
    }

    protected function rowUrl(Model $model): ?string
    {
        return route('admin.members.show', $model);
    }

    public static function exportHeaders(): array
    {
        return ['Numéro', 'Prénom', 'Nom', 'E-mail', 'Ville', 'Statut', 'Adhésion', 'Fin', 'Échéance de conservation'];
    }

    public static function exportRow(Model $model, bool $pii): array
    {
        /** @var Member $m */
        $m = $model;

        return [$m->member_number, $pii ? $m->first_name : mb_substr((string) $m->first_name, 0, 1).'•••', $pii ? $m->last_name : mb_substr((string) $m->last_name, 0, 1).'•••', $pii ? $m->email : Mask::email((string) $m->email),
            $pii ? $m->city : '', $m->status->label(), $m->joined_at?->format('Y-m-d'), $m->left_at?->format('Y-m-d'), $m->retention_until?->format('Y-m-d')];
    }
}
