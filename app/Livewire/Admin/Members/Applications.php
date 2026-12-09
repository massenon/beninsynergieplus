<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Members;

use App\Enums\ApplicationStatus;
use App\Enums\InterestArea;
use App\Livewire\Admin\RelationList;
use App\Models\MembershipApplication;
use App\Services\Members\ApplicationWorkflow;
use App\Support\Hash;
use App\Support\Mask;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/** MBR-1 : demandes d'adhésion (liste, indicateurs, filtres, actions groupées, export). */
class Applications extends RelationList
{
    /** Au-delà, une demande ouverte est « âgée » (alerte, FRS MBR-1). */
    public const AGED_DAYS = 5;

    public static function kind(): string
    {
        return 'applications';
    }

    protected function title(): string
    {
        return 'Demandes d’adhésion';
    }

    protected function viewPermission(): string
    {
        return 'applications.view';
    }

    protected function exportPermission(): ?string
    {
        return 'applications.export';
    }

    protected function intro(): string
    {
        return 'Demandes reçues par le formulaire « Devenir membre ». Les coordonnées sont chiffrées en base et masquées selon votre rôle ; ouvrez une fiche pour instruire la demande.';
    }

    /** @param  array<string, string>  $filters */
    public static function newQuery(array $filters, string $search): Builder
    {
        $query = MembershipApplication::query()->with('assignee:id,name');
        $status = ApplicationStatus::tryFrom((string) ($filters['status'] ?? ''));
        $query->when($status, fn ($q) => $q->where('status', $status->value));
        $query->when(($filters['aged'] ?? '') === '1', fn ($q) => $q->whereIn('status', ['new', 'in_review'])->where('submitted_at', '<', now()->subDays(self::AGED_DAYS)));
        $query->when(($filters['mine'] ?? '') === '1', fn ($q) => $q->where('assigned_to', auth()->id()));
        $query->when(InterestArea::tryFrom((string) ($filters['interest'] ?? '')), fn ($q, $area) => $q->whereJsonContains('interests', $area->value));
        $query->when(preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($filters['from'] ?? '')) === 1, fn ($q) => $q->whereDate('submitted_at', '>=', $filters['from']));
        $query->when(preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($filters['to'] ?? '')) === 1, fn ($q) => $q->whereDate('submitted_at', '<=', $filters['to']));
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
        return 'submitted_at';
    }

    protected function filterDefs(): array
    {
        return [
            'status' => ['label' => 'Statut', 'options' => collect(ApplicationStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()],
            'interest' => ['label' => 'Centre d’intérêt', 'options' => collect(InterestArea::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()],
            'aged' => ['label' => 'Ancienneté', 'options' => ['1' => 'À traiter depuis plus de '.self::AGED_DAYS.' jours']],
            'mine' => ['label' => 'Affectation', 'options' => ['1' => 'Affectées à moi']],
        ];
    }

    protected function indicators(): array
    {
        return [
            ['label' => 'Nouvelles', 'value' => MembershipApplication::query()->where('status', 'new')->count(), 'filter' => ['status' => 'new']],
            ['label' => 'En examen', 'value' => MembershipApplication::query()->where('status', 'in_review')->count(), 'filter' => ['status' => 'in_review']],
            ['label' => 'À traiter depuis plus de '.self::AGED_DAYS.' jours', 'value' => MembershipApplication::query()->whereIn('status', ['new', 'in_review'])->where('submitted_at', '<', now()->subDays(self::AGED_DAYS))->count(), 'filter' => ['aged' => '1']],
            ['label' => 'Acceptées', 'value' => MembershipApplication::query()->where('status', 'accepted')->count(), 'filter' => ['status' => 'accepted']],
        ];
    }

    protected function bulkActions(): array
    {
        return [
            'assign' => ['label' => 'M’affecter ces demandes', 'permission' => 'applications.review'],
            'archive' => ['label' => 'Archiver', 'permission' => 'applications.review', 'confirm' => 'Les demandes archivées sortent de la file de traitement ; leur échéance de conservation est recalculée.'],
        ];
    }

    /** @param  Collection<int, Model>  $models */
    protected function bulkAssign($models): int
    {
        $n = 0;
        foreach ($models as $a) {
            if (Gate::allows('update', $a) && $a->status !== ApplicationStatus::Archived) {
                $a->update(['assigned_to' => auth()->id()]);
                $n++;
            }
        }

        return $n;
    }

    /** @param  Collection<int, Model>  $models */
    protected function bulkArchive($models): int
    {
        $n = 0;
        foreach ($models as $a) {
            if (Gate::allows('update', $a) && $a->status->canMoveTo(ApplicationStatus::Archived)) {
                app(ApplicationWorkflow::class)->archive($a, auth()->user());
                $n++;
            }
        }

        return $n;
    }

    protected function columns(): array
    {
        return [
            'reference' => ['label' => 'Référence', 'sort' => 'reference', 'value' => fn (MembershipApplication $a) => $a->reference],
            'submitted_at' => ['label' => 'Reçue le', 'sort' => 'submitted_at', 'value' => fn (MembershipApplication $a) => $a->submitted_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? ''],
            'person' => ['label' => 'Demandeur', 'value' => fn (MembershipApplication $a, bool $pii) => $pii ? $a->first_name.' '.$a->last_name : Mask::email((string) $a->email)],
            'city' => ['label' => 'Ville', 'value' => fn (MembershipApplication $a, bool $pii) => $pii ? (string) $a->city : ''],
            'interests' => ['label' => 'Intérêts', 'value' => fn (MembershipApplication $a) => collect((array) $a->interests)->map(fn ($i) => InterestArea::tryFrom((string) $i)?->label() ?? $i)->implode(', ')],
            'assignee' => ['label' => 'Affectée à', 'value' => fn (MembershipApplication $a) => $a->assignee?->name ?? '—'],
            'age' => ['label' => 'Ancienneté', 'value' => fn (MembershipApplication $a) => $a->submitted_at ? $a->submitted_at->diffInDays(now()).' j'.(in_array($a->status->value, ['new', 'in_review'], true) && $a->submitted_at->diffInDays(now()) > self::AGED_DAYS ? ' (en retard)' : '') : ''],
            'status' => ['label' => 'Statut', 'sort' => 'status', 'badge' => fn (MembershipApplication $a) => [$a->status->label(), match ($a->status) {
                ApplicationStatus::New => 'badge-warn', ApplicationStatus::Accepted => 'badge-ok', ApplicationStatus::Rejected => 'badge-danger', default => 'badge-neutral'
            }]],
        ];
    }

    protected function rowUrl(Model $model): ?string
    {
        return route('admin.applications.show', $model);
    }

    public static function exportHeaders(): array
    {
        return ['Référence', 'Reçue le', 'Prénom', 'Nom', 'E-mail', 'Ville', 'Centres d’intérêt', 'Statut', 'Affectée à'];
    }

    public static function exportRow(Model $model, bool $pii): array
    {
        /** @var MembershipApplication $a */
        $a = $model;

        return [$a->reference, $a->submitted_at?->format('Y-m-d H:i'), $pii ? $a->first_name : mb_substr((string) $a->first_name, 0, 1).'•••', $pii ? $a->last_name : mb_substr((string) $a->last_name, 0, 1).'•••',
            $pii ? $a->email : Mask::email((string) $a->email), $pii ? $a->city : '', collect((array) $a->interests)->implode(', '), $a->status->label(), $a->assignee?->name ?? ''];
    }
}
