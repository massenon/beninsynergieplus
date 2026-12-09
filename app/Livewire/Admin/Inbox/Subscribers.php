<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Inbox;

use App\Enums\NewsletterStatus;
use App\Livewire\Admin\Resources\ResourceManager;
use App\Models\NewsletterSubscriber;
use App\Support\Mask;
use Illuminate\Support\Facades\Gate;

/** Abonnés à la lettre d'information : LISTE en lecture seule (export et réglages : phase 8.4). Adresses masquées sans `members.view_pii`. */
class Subscribers extends ResourceManager
{
    protected function model(): string
    {
        return NewsletterSubscriber::class;
    }

    protected function title(): string
    {
        return 'Abonnés à la lettre d’information';
    }

    protected function singular(): string
    {
        return 'abonné';
    }

    protected function readOnly(): bool
    {
        return true;
    }

    protected function intro(): string
    {
        return 'Inscriptions avec confirmation par e-mail (double consentement). Les adresses sont chiffrées en base ; seules les personnes autorisées les voient en clair.';
    }

    protected function sortable(): array
    {
        return ['created_at', 'status'];
    }

    protected function filterDefs(): array
    {
        return ['status' => ['label' => 'Statut', 'options' => collect(NewsletterStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all(), 'apply' => fn ($q, $v) => $q->where('status', $v)]];
    }

    protected function columns(): array
    {
        $pii = Gate::allows('members.view_pii');

        return [
            'email' => ['label' => 'Adresse', 'value' => fn (NewsletterSubscriber $s) => $pii ? (string) $s->email : Mask::email((string) $s->email)],
            'created_at' => ['label' => 'Inscrit le', 'sort' => 'created_at', 'value' => fn (NewsletterSubscriber $s) => $s->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? ''],
            'status' => ['label' => 'Statut', 'sort' => 'status', 'badge' => fn (NewsletterSubscriber $s) => [$s->status->label(), $s->status === NewsletterStatus::Confirmed ? 'badge-ok' : 'badge-neutral']],
        ];
    }

    protected function fields(): array
    {
        return [];
    }
}
