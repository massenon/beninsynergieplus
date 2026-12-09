<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Legal;

use App\Models\Consent;
use App\Models\ContactMessage;
use App\Models\LegalDocumentVersion;
use App\Models\Member;
use App\Models\MembershipApplication;
use App\Models\NewsletterSubscriber;
use App\Support\Hash;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * LEG « Consentements » : journal AGRÉGÉ (par version du texte et par finalité, avec les retraits), sans identité. La recherche par
 * e-mail EXACT (empreinte) sert à répondre à une demande : elle affiche les consentements de cette personne sans afficher son adresse.
 * Lecture `privacy.view`. Chaque recherche par e-mail est journalisée (sans l'adresse).
 */
#[Layout('components.layouts.admin')]
class Consents extends Component
{
    public string $email = '';

    /** @var list<array{purpose: string, granted_at: string, version: string, withdrawn_at: string, record: string}> */
    public array $found = [];

    public bool $searched = false;

    public function mount(): void
    {
        Gate::authorize('privacy.view');
    }

    public function hydrate(): void
    {
        Gate::authorize('privacy.view');
    }

    public function search(): void
    {
        Gate::authorize('privacy.view');
        $this->validate(['email' => ['required', 'email:rfc', 'max:190']], [], ['email' => 'e-mail']);
        $hash = Hash::email($this->email);
        $models = [MembershipApplication::class => 'Demande d’adhésion', Member::class => 'Membre', ContactMessage::class => 'Message', NewsletterSubscriber::class => 'Abonné'];
        $found = [];
        foreach ($models as $class => $label) {
            $probe = new $class;
            $column = (new \ReflectionMethod($probe, 'emailHashColumn'))->invoke($probe);
            foreach ($class::query()->where($column, $hash)->get(['id']) as $record) {
                foreach (Consent::query()->with('legalVersion.document:id,title')->where('consentable_type', $record->getMorphClass())->where('consentable_id', $record->id)->get() as $c) {
                    $found[] = [
                        'purpose' => $c->purpose->label(), 'granted_at' => $c->granted_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? '',
                        'version' => $c->legalVersion ? ($c->legalVersion->document?->title ?? 'Texte').' v'.$c->legalVersion->version : '—',
                        'withdrawn_at' => $c->withdrawn_at?->timezone(config('app.timezone'))->format('d/m/Y') ?? '', 'record' => $label,
                    ];
                }
            }
        }
        $this->found = $found;
        $this->searched = true;
        activity('privacy')->causedBy(auth()->user())->event('consent_lookup')->withProperties(['resultats' => count($found)])->log('Recherche de consentements par e-mail');
    }

    public function render(): View
    {
        $rows = Consent::query()->selectRaw('legal_document_version_id, purpose, count(*) as granted, sum(withdrawn_at is not null) as withdrawn')
            ->groupBy('legal_document_version_id', 'purpose')->orderBy('legal_document_version_id')->get();
        $versions = LegalDocumentVersion::query()->with('document:id,title')->whereIn('id', $rows->pluck('legal_document_version_id')->filter())->get()->keyBy('id');

        return view('livewire.admin.legal.consents', [
            'rows' => $rows->map(fn ($r): array => [
                'version' => $r->legal_document_version_id ? (($versions[$r->legal_document_version_id]->document?->title ?? 'Texte').' v'.$versions[$r->legal_document_version_id]->version) : 'Sans version',
                'purpose' => $r->purpose?->label() ?? '',
                'granted' => (int) $r->granted, 'withdrawn' => (int) $r->withdrawn,
            ]),
        ])->title('Consentements');
    }
}
