<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Inbox;

use App\Enums\ContactStatus;
use App\Livewire\Admin\Resources\ResourceManager;
use App\Models\ContactMessage;
use App\Support\Mask;
use Illuminate\Support\Facades\Gate;

/** Messages de contact : LISTE en lecture seule (la boîte de réception, la réponse et le spam sont la phase 8.3). Données masquées sans `members.view_pii`. */
class Messages extends ResourceManager
{
    protected function model(): string
    {
        return ContactMessage::class;
    }

    protected function title(): string
    {
        return 'Messages de contact';
    }

    protected function singular(): string
    {
        return 'message';
    }

    protected function readOnly(): bool
    {
        return true;
    }

    protected function intro(): string
    {
        return 'Messages reçus par le formulaire de contact. Les coordonnées sont chiffrées en base et masquées selon votre rôle. Le traitement (réponse, spam, archivage) arrive à la phase suivante.';
    }

    protected function searchable(): array
    {
        return ['reference'];
    }

    protected function filterDefs(): array
    {
        return ['status' => ['label' => 'Statut', 'options' => collect(ContactStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all(), 'apply' => fn ($q, $v) => $q->where('status', $v)]];
    }

    protected function sortable(): array
    {
        return ['reference', 'created_at', 'status'];
    }

    protected function columns(): array
    {
        $pii = Gate::allows('members.view_pii');

        return [
            'reference' => ['label' => 'Référence', 'sort' => 'reference', 'value' => fn (ContactMessage $m) => $m->reference],
            'created_at' => ['label' => 'Reçu le', 'sort' => 'created_at', 'value' => fn (ContactMessage $m) => $m->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? ''],
            'contact' => ['label' => 'Expéditeur', 'value' => fn (ContactMessage $m) => $pii ? $m->name.' · '.$m->email : Mask::email((string) $m->email)],
            'subject' => ['label' => 'Sujet', 'value' => fn (ContactMessage $m) => $m->subject instanceof \BackedEnum && method_exists($m->subject, 'label') ? $m->subject->label() : (string) ($m->subject?->value ?? $m->subject)],
            'status' => ['label' => 'Statut', 'sort' => 'status', 'badge' => fn (ContactMessage $m) => [$m->status->label(), $m->status === ContactStatus::New ? 'badge-warn' : 'badge-neutral']],
        ];
    }

    protected function fields(): array
    {
        return [];
    }
}
