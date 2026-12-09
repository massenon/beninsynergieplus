<div>
    <p class="mb-3"><a class="font-bold text-indigo underline" href="{{ route('admin.applications.index') }}" wire:navigate>← Toutes les demandes</a></p>

    <div class="card mb-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-sm text-muted">Référence {{ $a->reference }} · reçue le {{ $a->submitted_at?->timezone(config('app.timezone'))->format('d/m/Y à H:i') }}</p>
            <p class="text-xl font-extrabold">{{ $name }}</p>
            <p class="mt-1 flex flex-wrap items-center gap-2 text-sm">
                <span class="badge {{ match ($a->status->value) { 'new' => 'badge-warn', 'accepted' => 'badge-ok', 'rejected' => 'badge-danger', default => 'badge-neutral' } }}">{{ $a->status->label() }}</span>
                @if ($a->assignee)<span class="text-muted">Affectée à {{ $a->assignee->name }}</span>@endif
                @if ($a->member)<a class="font-bold text-indigo underline" href="{{ route('admin.members.show', $a->member) }}" wire:navigate>Fiche membre {{ $a->member->member_number }}</a>@endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2" role="group" aria-label="Instruction de la demande">
            @if ($can['review'] && in_array('in_review', $moves, true) && $a->status->value === 'new')<button type="button" class="btn btn-line" wire:click="takeCharge">Prendre en charge</button>@endif
            @if ($can['review'] && $a->assigned_to !== auth()->id() && $a->status->value !== 'archived')<button type="button" class="btn btn-line" wire:click="assignToMe">M’affecter</button>@endif
            @if ($can['accept'] && in_array('accepted', $moves, true))
                <button type="button" class="btn btn-violet" data-confirm data-call="accept" data-confirm-title="Accepter cette demande ?" data-confirm-text="Une fiche membre est créée automatiquement." data-confirm-button="Accepter">Accepter</button>
            @endif
            @if ($can['reject'] && in_array('rejected', $moves, true))
                <button type="button" class="btn btn-red" wire:click="openReject">Refuser</button>
            @endif
            @if ($can['review'] && in_array('archived', $moves, true))
                <button type="button" class="btn btn-line" data-confirm data-call="archive" data-confirm-title="Archiver cette demande ?" data-confirm-text="Elle sort de la file de traitement." data-confirm-button="Archiver">Archiver</button>
            @endif
            @if ($can['override'] && in_array('in_review', $moves, true) && ! in_array($a->status->value, ['new', 'in_review'], true))
                <button type="button" class="btn btn-line" data-confirm data-call="reopen" data-confirm-title="Rouvrir cette décision ?" data-confirm-text="La demande repasse « En examen »." data-confirm-button="Rouvrir">Rouvrir la décision</button>
            @endif
        </div>
    </div>

    <div role="tablist" aria-label="Sections de la fiche" class="tabs mb-4">
        @foreach (['demande' => 'Demande', 'echanges' => 'Échanges', 'notes' => 'Notes internes', 'consentement' => 'Consentement', 'historique' => 'Historique'] as $key => $label)
            <button type="button" role="tab" id="tab-a-{{ $key }}" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" aria-controls="panel-a" wire:click="setTab('{{ $key }}')">{{ $label }}</button>
        @endforeach
    </div>

    <section id="panel-a" role="tabpanel" aria-labelledby="tab-a-{{ $tab }}">
    @if ($tab === 'demande')
        <div class="card">
            @if ($contactable)
                <div class="mb-4 flex flex-wrap items-center gap-3">
                    @if ($can['pii'])
                        @if ($clear)<button type="button" class="btn btn-sm btn-line" wire:click="hide">Masquer les coordonnées</button>
                        @else<button type="button" class="btn btn-sm btn-line" wire:click="reveal">Afficher les coordonnées</button><span class="text-sm text-muted">L’affichage est enregistré dans le journal.</span>@endif
                    @else<span class="text-sm text-muted">Votre rôle ne donne pas accès aux coordonnées en clair.</span>@endif
                </div>
            @endif
            <dl class="grid gap-x-8 gap-y-3 sm:grid-cols-2">
                <div><dt class="text-sm text-muted">Nom</dt><dd class="font-bold">{{ $name }}</dd></div>
                <div><dt class="text-sm text-muted">E-mail</dt><dd class="font-bold break-all">{{ $email }}</dd></div>
                <div><dt class="text-sm text-muted">Téléphone</dt><dd class="font-bold">{{ $phone ?: '—' }}</dd></div>
                <div><dt class="text-sm text-muted">Ville</dt><dd class="font-bold">{{ $clear ? ($a->city ?: '—') : ($a->city ? '••••' : '—') }}</dd></div>
                <div><dt class="text-sm text-muted">Profession</dt><dd class="font-bold">{{ $clear ? ($a->profession ?: '—') : ($a->profession ? '••••' : '—') }}</dd></div>
                <div><dt class="text-sm text-muted">Adresse</dt><dd class="font-bold">{{ $clear ? ($a->address ?: '—') : ($a->address ? '••••' : '—') }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-sm text-muted">Centres d’intérêt</dt><dd class="font-bold">{{ $interestLabels ? implode(' · ', $interestLabels) : '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-sm text-muted">Compétences</dt><dd class="whitespace-pre-line">{{ $clear ? ($a->skills ?: '—') : ($a->skills ? 'Masqué : affichez les coordonnées pour lire le texte libre.' : '—') }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-sm text-muted">Motivations</dt><dd class="whitespace-pre-line">{{ $clear ? ($a->motivations ?: '—') : ($a->motivations ? 'Masqué : affichez les coordonnées pour lire le texte libre.' : '—') }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-sm text-muted">Expérience</dt><dd class="whitespace-pre-line">{{ $clear ? ($a->experience ?: '—') : ($a->experience ? 'Masqué : affichez les coordonnées pour lire le texte libre.' : '—') }}</dd></div>
                @if ($a->status->value === 'rejected')<div class="sm:col-span-2"><dt class="text-sm text-muted">Motif du refus</dt><dd class="whitespace-pre-line">{{ $clear ? $a->decision_reason : 'Masqué.' }}</dd></div>@endif
            </dl>
        </div>
    @elseif ($tab === 'echanges')
        <div class="grid gap-5 lg:grid-cols-2">
            <div class="card">
                <h2 class="mb-3 text-lg font-extrabold">Répondre par e-mail</h2>
                @if ($can['review'] && $contactable)
                    <form wire:submit="sendReply" novalidate>
                        <div class="mb-3"><label class="field-label" for="r-tpl">Modèle de réponse</label>
                            <select class="field-input" id="r-tpl" wire:model="replyTemplate" wire:change="applyTemplate"><option value="">Aucun</option>@foreach ($templates as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                        <div class="mb-3"><label class="field-label" for="r-sub">Objet</label><input class="field-input" id="r-sub" type="text" wire:model="replySubject" maxlength="190" @error('replySubject') aria-invalid="true" @enderror>@error('replySubject')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
                        <div class="mb-3"><label class="field-label" for="r-body">Message</label><textarea class="field-input min-h-40" id="r-body" wire:model="replyBody" maxlength="5000" @error('replyBody') aria-invalid="true" @enderror></textarea>@error('replyBody')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
                        <button type="submit" class="btn btn-violet" wire:loading.attr="disabled" wire:target="sendReply">Envoyer la réponse</button>
                    </form>
                @else<p class="text-muted">Vous ne pouvez pas répondre depuis cette fiche.</p>@endif
            </div>
            <div class="card">
                <h2 class="mb-3 text-lg font-extrabold">E-mails envoyés</h2>
                @forelse ($emails as $e)
                    <article class="border-t border-ink/10 py-3 first:border-0"><p class="font-bold">{{ $e->subject }}</p><p class="text-sm text-muted">{{ $e->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }} · {{ $e->sender?->name ?? 'Système' }} · {{ ['sent' => 'envoyé', 'failed' => 'échec', 'queued' => 'en attente'][$e->status] ?? $e->status }}</p></article>
                @empty<p class="text-muted">Aucun e-mail envoyé depuis cette fiche.</p>@endforelse
            </div>
        </div>
    @elseif ($tab === 'notes')
        <div class="card">
            @if ($can['review'])
                <form wire:submit="addNote" novalidate class="mb-5">
                    <label class="field-label" for="n-body">Nouvelle note (privée, visible du personnel habilité)</label>
                    <textarea class="field-input min-h-28" id="n-body" wire:model="note" maxlength="2000" @error('note') aria-invalid="true" @enderror></textarea>@error('note')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                    <button type="submit" class="btn btn-violet mt-2">Ajouter la note</button>
                </form>
            @endif
            @forelse ($notes as $n)
                <article class="border-t border-ink/10 py-3"><p class="text-sm text-muted">{{ $n->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }} · {{ $n->author?->name ?? 'Utilisateur supprimé' }}</p><p class="whitespace-pre-line">{{ $n->body }}</p></article>
            @empty<p class="text-muted">Aucune note.</p>@endforelse
        </div>
    @elseif ($tab === 'consentement')
        <div class="card">
            <dl class="mb-4 grid gap-3 sm:grid-cols-3">
                <div><dt class="text-sm text-muted">Échéance de conservation</dt><dd class="font-bold">{{ $a->retention_until?->format('d/m/Y') ?? 'Illimitée (durée à valider)' }}</dd></div>
                <div><dt class="text-sm text-muted">Anonymisée</dt><dd class="font-bold">{{ $a->anonymized_at ? $a->anonymized_at->format('d/m/Y') : 'Non' }}</dd></div>
                <div><dt class="text-sm text-muted">Dernier contact</dt><dd class="font-bold">{{ $a->last_contact_at?->format('d/m/Y') ?? '—' }}</dd></div>
            </dl>
            <h2 class="mb-2 text-lg font-extrabold">Consentements enregistrés</h2>
            <ul class="mb-5 divide-y divide-ink/10">
                @forelse ($consents as $c)
                    <li class="py-2 text-sm"><strong>{{ $c->purpose->label() }}</strong> · accordé le {{ $c->granted_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }} · {{ $c->legalVersion ? ($c->legalVersion->document?->title ?? 'Texte').' (version '.$c->legalVersion->version.')' : 'version non renseignée' }}@if ($c->withdrawn_at) · <span class="badge badge-warn">retiré le {{ $c->withdrawn_at->format('d/m/Y') }}</span>@endif</li>
                @empty<li class="py-2 text-muted">Aucun consentement enregistré.</li>@endforelse
            </ul>
            @if ($can['erase'] && $contactable)
                <button type="button" class="btn btn-red" data-confirm data-call="erase" data-confirm-level="2" data-confirm-title="Effacer les données de cette personne ?" data-confirm-text="Toutes ses fiches (adhésion, membre, messages, abonnement, dons) sont anonymisées. Action irréversible, mot de passe demandé." data-confirm-button="Effacer">Effacer les données de cette personne</button>
            @endif
        </div>
    @else
        <div class="card overflow-x-auto p-0">
            <table class="tbl"><caption class="sr-only">Historique de la fiche</caption>
                <thead><tr><th scope="col">Date</th><th scope="col">Auteur</th><th scope="col">Action</th><th scope="col">Champs concernés</th></tr></thead>
                <tbody>@forelse ($history as $h)<tr><td data-label="Date">{{ $h['at'] }}</td><td data-label="Auteur">{{ $h['who'] }}</td><td data-label="Action">{{ $h['what'] }}</td><td data-label="Champs">{{ $h['keys'] ?: '—' }}</td></tr>@empty<tr><td colspan="4" class="p-6 text-center text-muted">Aucune action enregistrée.</td></tr>@endforelse</tbody>
            </table>
        </div>
    @endif
    </section>

    @if ($can['reject'])
        <x-admin.modal name="reject-form" title="Refuser la demande" size="md">
            <form wire:submit="reject" novalidate id="reject-form-el">
                <label class="field-label" for="rej-reason">Motif du refus (obligatoire)</label>
                <textarea class="field-input min-h-28" id="rej-reason" wire:model="reason" maxlength="500" @error('reason') aria-invalid="true" aria-describedby="rej-err" @enderror></textarea>
                @error('reason')<p class="field-error" id="rej-err" role="alert">{{ $message }}</p>@enderror
                <p class="field-help mt-1">Le motif est chiffré en base et lisible du personnel habilité seulement.</p>
            </form>
            <x-slot:footer><button type="button" class="btn btn-line" data-close-modal>Annuler</button><button type="submit" form="reject-form-el" class="btn btn-red">Refuser la demande</button></x-slot:footer>
        </x-admin.modal>
    @endif
</div>
