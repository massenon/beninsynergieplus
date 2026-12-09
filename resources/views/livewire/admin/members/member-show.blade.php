<div>
    <p class="mb-3"><a class="font-bold text-indigo underline" href="{{ route('admin.members.index') }}" wire:navigate>← Tous les membres</a></p>
    <div class="card mb-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-sm text-muted">Membre {{ $m->member_number }} · adhésion le {{ $m->joined_at?->format('d/m/Y') }}</p>
            <p class="text-xl font-extrabold">{{ $name }}</p>
            <p class="mt-1 flex flex-wrap items-center gap-2 text-sm">
                <span class="badge {{ match ($m->status->value) { 'active' => 'badge-ok', 'suspended' => 'badge-warn', default => 'badge-neutral' } }}">{{ $m->status->label() }}</span>
                @if ($m->application)<a class="font-bold text-indigo underline" href="{{ route('admin.applications.show', $m->application) }}" wire:navigate>Demande {{ $m->application->reference }}</a>@endif
            </p>
        </div>
        @if ($can['update'] && ! $m->isAnonymized())
            <div class="flex flex-wrap gap-2" role="group" aria-label="Statut du membre">
                @if ($m->status->value === 'active')
                    <button type="button" class="btn btn-line" data-confirm data-call="suspend" data-confirm-title="Suspendre ce membre ?" data-confirm-text="Il reste enregistré ; vous pourrez le réactiver." data-confirm-button="Suspendre">Suspendre</button>
                    <button type="button" class="btn btn-line" wire:click="openEnd">Terminer l’adhésion</button>
                @else
                    <button type="button" class="btn btn-violet" wire:click="reactivate">Réactiver</button>
                    @if ($m->status->value === 'suspended')<button type="button" class="btn btn-line" wire:click="openEnd">Terminer l’adhésion</button>@endif
                @endif
            </div>
        @endif
    </div>

    <div role="tablist" aria-label="Sections de la fiche" class="tabs mb-4">
        @foreach (['identite' => 'Identité et contact', 'adhesion' => 'Adhésion', 'notes' => 'Notes', 'consentement' => 'Consentement et conservation'] as $key => $label)
            <button type="button" role="tab" id="tab-m-{{ $key }}" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" aria-controls="panel-m" wire:click="setTab('{{ $key }}')">{{ $label }}</button>
        @endforeach
    </div>

    <section id="panel-m" role="tabpanel" aria-labelledby="tab-m-{{ $tab }}">
    @if ($tab === 'identite')
        <div class="card">
            @if (! $m->isAnonymized())
                <div class="mb-4 flex flex-wrap items-center gap-3">
                    @if ($can['pii'])
                        @if ($clear)<button type="button" class="btn btn-sm btn-line" wire:click="hide">Masquer les coordonnées</button>
                        @else<button type="button" class="btn btn-sm btn-line" wire:click="reveal">Afficher les coordonnées</button><span class="text-sm text-muted">L’affichage est enregistré dans le journal.</span>@endif
                        @if ($can['update'])<button type="button" class="btn btn-sm btn-violet" wire:click="edit">Modifier l’identité</button>@endif
                    @else<span class="text-sm text-muted">Votre rôle ne donne pas accès aux coordonnées en clair.</span>@endif
                </div>
            @endif
            <dl class="grid gap-x-8 gap-y-3 sm:grid-cols-2">
                <div><dt class="text-sm text-muted">Nom</dt><dd class="font-bold">{{ $name }}</dd></div>
                <div><dt class="text-sm text-muted">E-mail</dt><dd class="font-bold break-all">{{ $email }}</dd></div>
                <div><dt class="text-sm text-muted">Téléphone</dt><dd class="font-bold">{{ $phone ?: '—' }}</dd></div>
                <div><dt class="text-sm text-muted">Ville</dt><dd class="font-bold">{{ $clear ? ($m->city ?: '—') : ($m->city ? '••••' : '—') }}</dd></div>
            </dl>
            @if ($can['update'] && ! $m->isAnonymized())
                <hr class="my-5 border-ink/10">
                <h2 class="mb-3 text-lg font-extrabold">Écrire au membre</h2>
                <form wire:submit="sendReply" novalidate class="max-w-2xl">
                    <div class="mb-3"><label class="field-label" for="mr-sub">Objet</label><input class="field-input" id="mr-sub" type="text" wire:model="replySubject" maxlength="190">@error('replySubject')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
                    <div class="mb-3"><label class="field-label" for="mr-body">Message</label><textarea class="field-input min-h-32" id="mr-body" wire:model="replyBody" maxlength="5000"></textarea>@error('replyBody')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
                    <button type="submit" class="btn btn-violet" wire:loading.attr="disabled" wire:target="sendReply">Envoyer</button>
                </form>
            @endif
        </div>
    @elseif ($tab === 'adhesion')
        <div class="card">
            <dl class="grid gap-x-8 gap-y-3 sm:grid-cols-3">
                <div><dt class="text-sm text-muted">Statut</dt><dd class="font-bold">{{ $m->status->label() }}</dd></div>
                <div><dt class="text-sm text-muted">Date d’adhésion</dt><dd class="font-bold">{{ $m->joined_at?->format('d/m/Y') }}</dd></div>
                <div><dt class="text-sm text-muted">Date de fin</dt><dd class="font-bold">{{ $m->left_at?->format('d/m/Y') ?? '—' }}</dd></div>
                <div class="sm:col-span-3"><dt class="text-sm text-muted">Motif de fin</dt><dd>{{ $clear ? ($m->end_reason ?: '—') : ($m->end_reason ? 'Masqué : affichez les coordonnées.' : '—') }}</dd></div>
            </dl>
            <h2 class="mb-2 mt-5 text-lg font-extrabold">Cotisations</h2>
            <ul class="divide-y divide-ink/10">@forelse ($subscriptions as $s)<li class="py-2 text-sm">{{ $s->period_start?->format('d/m/Y') }} au {{ $s->period_end?->format('d/m/Y') }} · {{ $s->status }}@if ($s->amount) · {{ number_format($s->amount, 0, ',', "\u{202F}") }} {{ $s->currency }}@endif</li>@empty<li class="py-2 text-muted">Aucune cotisation enregistrée.</li>@endforelse</ul>
        </div>
    @elseif ($tab === 'notes')
        <div class="card">
            @if ($can['update'])
                <form wire:submit="addNote" novalidate class="mb-5">
                    <label class="field-label" for="mn-body">Nouvelle note (privée)</label>
                    <textarea class="field-input min-h-28" id="mn-body" wire:model="note" maxlength="2000"></textarea>@error('note')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                    <button type="submit" class="btn btn-violet mt-2">Ajouter la note</button>
                </form>
            @endif
            @forelse ($notes as $n)<article class="border-t border-ink/10 py-3"><p class="text-sm text-muted">{{ $n->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }} · {{ $n->author?->name ?? 'Utilisateur supprimé' }}</p><p class="whitespace-pre-line">{{ $n->body }}</p></article>@empty<p class="text-muted">Aucune note.</p>@endforelse
        </div>
    @else
        <div class="card">
            <dl class="mb-4 grid gap-3 sm:grid-cols-3">
                <div><dt class="text-sm text-muted">Échéance de conservation</dt><dd class="font-bold">{{ $m->retention_until?->format('d/m/Y') ?? 'Illimitée (durée à valider)' }}</dd></div>
                <div><dt class="text-sm text-muted">Anonymisé</dt><dd class="font-bold">{{ $m->anonymized_at ? $m->anonymized_at->format('d/m/Y') : 'Non' }}</dd></div>
            </dl>
            @if ($can['erase'] && ! $m->isAnonymized())
                <button type="button" class="btn btn-red" data-confirm data-call="erase" data-confirm-level="2" data-confirm-title="Effacer les données de cette personne ?" data-confirm-text="Toutes ses fiches sont anonymisées. Action irréversible, mot de passe demandé." data-confirm-button="Effacer">Effacer les données de cette personne</button>
            @endif
        </div>
    @endif
    </section>

    @if ($can['update'])
        <x-admin.modal name="member-identity" title="Modifier l’identité" size="md">
            <form wire:submit="saveIdentity" novalidate id="member-identity-el" class="grid gap-3">
                @foreach (['first_name' => 'Prénom', 'last_name' => 'Nom', 'email' => 'E-mail', 'phone' => 'Téléphone', 'city' => 'Ville'] as $f => $l)
                    <div><label class="field-label" for="mi-{{ $f }}">{{ $l }}</label><input class="field-input" id="mi-{{ $f }}" type="{{ $f === 'email' ? 'email' : 'text' }}" wire:model="identity.{{ $f }}" @error('identity.'.$f) aria-invalid="true" @enderror>@error('identity.'.$f)<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
                @endforeach
            </form>
            <x-slot:footer><button type="button" class="btn btn-line" data-close-modal>Annuler</button><button type="submit" form="member-identity-el" class="btn btn-violet">Enregistrer</button></x-slot:footer>
        </x-admin.modal>
        <x-admin.modal name="member-end" title="Terminer l’adhésion" size="md">
            <form wire:submit="endMembership" novalidate id="member-end-el" class="grid gap-3">
                <div><label class="field-label" for="me-date">Date de fin</label><input class="field-input" id="me-date" type="date" wire:model="endDate">@error('endDate')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
                <div><label class="field-label" for="me-reason">Motif (facultatif)</label><textarea class="field-input min-h-24" id="me-reason" wire:model="endReason" maxlength="500"></textarea></div>
                <p class="field-help">L’échéance de conservation est recalculée à partir de la date de fin.</p>
            </form>
            <x-slot:footer><button type="button" class="btn btn-line" data-close-modal>Annuler</button><button type="submit" form="member-end-el" class="btn btn-violet">Terminer l’adhésion</button></x-slot:footer>
        </x-admin.modal>
    @endif
</div>
