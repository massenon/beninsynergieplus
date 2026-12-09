<div>
    <p class="mb-3"><a class="font-bold text-indigo underline" href="{{ route('admin.donations.index') }}" wire:navigate>← Tous les dons</a></p>
    <div class="card mb-5">
        <p class="text-sm text-muted">Référence {{ $d->reference }} · enregistré le {{ $d->created_at->timezone(config('app.timezone'))->format('d/m/Y à H:i') }}</p>
        <p class="text-xl font-extrabold">{{ $name }} · {{ $d->formattedAmount() }}</p>
        <p class="mt-1 flex flex-wrap items-center gap-2 text-sm"><span class="badge {{ match ($d->status->value) { 'confirmed' => 'badge-ok', 'pending' => 'badge-warn', default => 'badge-neutral' } }}">{{ $d->status->label() }}</span>@if ($d->reconciled_at)<span class="badge badge-ok">Rapproché</span>@endif<span class="text-muted">Les actions (confirmer, rapprocher, attestation, remboursement) sont sur la <a class="font-bold text-indigo underline" href="{{ route('admin.donations.index') }}" wire:navigate>liste des dons</a>.</span></p>
    </div>

    <div role="tablist" aria-label="Sections de la fiche" class="tabs mb-4">
        @foreach (['demande' => 'Demande', 'confirmation' => 'Confirmation', 'echanges' => 'Échanges', 'notes' => 'Notes', 'conservation' => 'Conservation'] as $key => $label)
            <button type="button" role="tab" id="tab-dn-{{ $key }}" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" aria-controls="panel-dn" wire:click="setTab('{{ $key }}')">{{ $label }}</button>
        @endforeach
    </div>

    <section id="panel-dn" role="tabpanel" aria-labelledby="tab-dn-{{ $tab }}">
    @if ($tab === 'demande')
        <div class="card">
            @if (! $anon)
                <div class="mb-4 flex flex-wrap items-center gap-3">
                    @if ($can['pii'])
                        @if ($clear)<button type="button" class="btn btn-sm btn-line" wire:click="hide">Masquer les coordonnées</button>
                        @else<button type="button" class="btn btn-sm btn-line" wire:click="reveal">Afficher les coordonnées</button><span class="text-sm text-muted">L’affichage est enregistré dans le journal.</span>@endif
                    @else<span class="text-sm text-muted">Votre rôle ne donne pas accès aux coordonnées en clair.</span>@endif
                </div>
            @endif
            <dl class="grid gap-x-8 gap-y-3 sm:grid-cols-2">
                <div><dt class="text-sm text-muted">Donateur</dt><dd class="font-bold">{{ $name }}</dd></div>
                <div><dt class="text-sm text-muted">E-mail</dt><dd class="font-bold break-all">{{ $email }}</dd></div>
                <div><dt class="text-sm text-muted">Montant déclaré</dt><dd class="font-bold">{{ $d->formattedAmount() }}</dd></div>
                <div><dt class="text-sm text-muted">Mode de paiement</dt><dd class="font-bold">{{ $d->payment_method?->label() ?? '—' }}</dd></div>
                <div><dt class="text-sm text-muted">Fonds</dt><dd class="font-bold">{{ $d->fund?->name ?? '—' }}</dd></div>
                <div><dt class="text-sm text-muted">Passerelle</dt><dd class="font-bold">{{ $d->gateway->label() }}</dd></div>
            </dl>
        </div>
    @elseif ($tab === 'confirmation')
        <div class="card">
            <dl class="mb-4 grid gap-x-8 gap-y-3 sm:grid-cols-3">
                <div><dt class="text-sm text-muted">Confirmé le</dt><dd class="font-bold">{{ $d->confirmed_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? '—' }}</dd></div>
                <div><dt class="text-sm text-muted">Rapproché le</dt><dd class="font-bold">{{ $d->reconciled_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? '—' }}</dd></div>
                <div><dt class="text-sm text-muted">Attestation</dt><dd class="font-bold">{{ ($c = $d->certificates->firstWhere('voided_at', null)) ? $c->number : 'Aucune' }}</dd></div>
            </dl>
            <h2 class="mb-2 text-lg font-extrabold">Mouvements au registre</h2>
            <ul class="divide-y divide-ink/10">@forelse ($d->ledgerEntries as $e)<li class="py-2 text-sm">{{ $e->occurred_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }} · {{ $e->type->value }} · {{ number_format((int) $e->amount, 0, ',', "\u{202F}") }} XOF</li>@empty<li class="py-2 text-muted">Aucun mouvement.</li>@endforelse</ul>
            <p class="field-help mt-3">Aucune donnée bancaire n’est saisie ni conservée ici ; la référence de transaction éventuelle est un champ libre court et non sensible.</p>
        </div>
    @elseif ($tab === 'echanges')
        <div class="grid gap-5 lg:grid-cols-2">
            <div class="card"><h2 class="mb-3 text-lg font-extrabold">Écrire au donateur</h2>
                @if ($can['write'] && ! $anon)
                    <form wire:submit="sendReply" novalidate>
                        <div class="mb-3"><label class="field-label" for="dr-sub">Objet</label><input class="field-input" id="dr-sub" type="text" wire:model="replySubject" maxlength="190">@error('replySubject')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
                        <div class="mb-3"><label class="field-label" for="dr-body">Message</label><textarea class="field-input min-h-36" id="dr-body" wire:model="replyBody" maxlength="5000"></textarea>@error('replyBody')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
                        <button type="submit" class="btn btn-violet" wire:loading.attr="disabled" wire:target="sendReply">Envoyer</button>
                    </form>
                @else<p class="text-muted">Envoi indisponible.</p>@endif
            </div>
            <div class="card"><h2 class="mb-3 text-lg font-extrabold">E-mails envoyés</h2>
                @forelse ($emails as $e)<article class="border-t border-ink/10 py-3 first:border-0"><p class="font-bold">{{ $e->subject }}</p><p class="text-sm text-muted">{{ $e->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }} · {{ $e->sender?->name ?? 'Système' }} · {{ ['sent' => 'envoyé', 'failed' => 'échec', 'queued' => 'en attente'][$e->status] ?? $e->status }}</p></article>@empty<p class="text-muted">Aucun e-mail envoyé.</p>@endforelse
            </div>
        </div>
    @elseif ($tab === 'notes')
        <div class="card">
            @if ($can['write'])<form wire:submit="addNote" novalidate class="mb-5"><label class="field-label" for="dn-body">Nouvelle note (privée)</label><textarea class="field-input min-h-28" id="dn-body" wire:model="note" maxlength="2000"></textarea>@error('note')<p class="field-error" role="alert">{{ $message }}</p>@enderror<button type="submit" class="btn btn-violet mt-2">Ajouter la note</button></form>@endif
            @forelse ($notes as $n)<article class="border-t border-ink/10 py-3"><p class="text-sm text-muted">{{ $n->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }} · {{ $n->author?->name ?? 'Utilisateur supprimé' }}</p><p class="whitespace-pre-line">{{ $n->body }}</p></article>@empty<p class="text-muted">Aucune note.</p>@endforelse
        </div>
    @else
        <div class="card">
            <dl class="mb-4 grid gap-3 sm:grid-cols-3">
                <div><dt class="text-sm text-muted">Échéance de conservation</dt><dd class="font-bold">{{ $d->retention_until?->format('d/m/Y') ?? 'Illimitée (durée à valider)' }}</dd></div>
                <div><dt class="text-sm text-muted">Anonymisé</dt><dd class="font-bold">{{ $d->anonymized_at ? $d->anonymized_at->format('d/m/Y') : 'Non' }}</dd></div>
            </dl>
            <p class="field-help mb-4">L’effacement anonymise l’identité du donateur ; le montant et la date restent au registre (obligation comptable).</p>
            @if ($can['erase'] && ! $anon)<button type="button" class="btn btn-red" data-confirm data-call="erase" data-confirm-level="2" data-confirm-title="Effacer les données de cette personne ?" data-confirm-text="Toutes ses fiches sont anonymisées. Action irréversible, mot de passe demandé." data-confirm-button="Effacer">Effacer les données de cette personne</button>@endif
        </div>
    @endif
    </section>
</div>
