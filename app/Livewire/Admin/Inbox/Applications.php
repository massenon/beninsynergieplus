<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Inbox;

use App\Enums\ApplicationStatus;
use App\Livewire\Admin\Resources\ResourceManager;
use App\Models\MembershipApplication;
use App\Support\Mask;
use Illuminate\Support\Facades\Gate;

/** Demandes d'adhésion : LISTE en lecture seule (fiche, machine à états et création du membre : phase 8.1). */
class Applications extends ResourceManager
{
    protected function model(): string
    {
        return MembershipApplication::class;
    }

    protected function title(): string
    {
        return 'Demandes d’adhésion';
    }

    protected function singular(): string
    {
        return 'demande';
    }

    protected function readOnly(): bool
    {
        return true;
    }

    protected function intro(): string
    {
        return 'Demandes reçues par le formulaire « Devenir membre ». Données chiffrées en base et masquées selon votre rôle. L’instruction (acceptation, refus, fiche membre) arrive à la phase suivante.';
    }

    protected function searchable(): array
    {
        return ['reference'];
    }

    protected function filterDefs(): array
    {
        return ['status' => ['label' => 'Statut', 'options' => collect(ApplicationStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all(), 'apply' => fn ($q, $v) => $q->where('status', $v)]];
    }

    protected function sortable(): array
    {
        return ['reference', 'created_at', 'status'];
    }

    protected function columns(): array
    {
        $pii = Gate::allows('members.view_pii');

        return [
            'reference' => ['label' => 'Référence', 'sort' => 'reference', 'value' => fn (MembershipApplication $a) => $a->reference],
            'created_at' => ['label' => 'Reçue le', 'sort' => 'created_at', 'value' => fn (MembershipApplication $a) => $a->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? ''],
            'person' => ['label' => 'Demandeur', 'value' => fn (MembershipApplication $a) => $pii ? $a->first_name.' '.$a->last_name.' · '.$a->email : Mask::email((string) $a->email)],
            'status' => ['label' => 'Statut', 'sort' => 'status', 'badge' => fn (MembershipApplication $a) => [$a->status->label(), $a->status === ApplicationStatus::New ? 'badge-warn' : 'badge-neutral']],
        ];
    }

    protected function fields(): array
    {
        return [];
    }
}
