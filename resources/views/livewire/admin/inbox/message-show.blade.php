<div>
    <p class="mb-3"><a class="font-bold text-indigo underline" href="{{ route('admin.messages.index') }}" wire:navigate>← Tous les messages</a></p>
    <div class="card mb-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-sm text-muted">Référence {{ $m->reference }} · reçu le {{ $m->created_at?->timezone(config('app.timezone'))->format('d/m/Y à H:i') }} · {{ $subjectLabel }}</p>
            <p class="text-xl font-extrabold">{{ $name }}</p>
            <p class="mt-1 flex flex-wrap items-center gap-2 text-sm"><span class="badge {{ match ($m->status->value) { 'new' => 'badge-warn', 'replied' => 'badge-ok', 'spam' => 'badge-danger', default => 'badge-neutral' } }}">{{ $m->status->label() }}</span>@if ($m->assignee)<span class="text-muted">Affecté à {{ $m->assignee->name }}</span>@endif</p>
        </div>
        <div class="flex flex-wrap gap-2" role="group" aria-label="Traitement du message">
            @if ($can['archive'] && $m->status->value !== 'spam')<button type="button" class="btn btn-line" data-confirm data-call="markSpam" data-confirm-title="Classer ce message comme indésirable ?" data-confirm-text="Il sort de la boîte de réception." data-confirm-button="Classer">Marquer comme indésirable</button>@endif
            @if ($can['archive'] && $m->status->value !== 'archived')<button type="button" class="btn btn-line" data-confirm data-call="archive" data-confirm-title="Archiver ce message ?" data-confirm-text="Il reste consultable ; son échéance de conservation est recalculée." data-confirm-button="Archiver">Archiver</button>@endif
            @if ($can['reply'] && in_array($m->status->value, ['spam', 'archived'], true))<button type="button" class="btn btn-violet" wire:click="reopen">Remettre dans la boîte</button>@endif
        </div>
    </div>

    <div role="tablist" aria-label="Sections du message" class="tabs mb-4">
        @foreach (['message' => 'Message', 'reponse' => 'Réponse', 'notes' => 'Notes', 'conservation' => 'Conservation'] as $key => $label)
            <button type="button" role="tab" id="tab-s-{{ $key }}" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" aria-controls="panel-s" wire:click="setTab('{{ $key }}')">{{ $label }}</button>
        @endforeach
    </div>

    <section id="panel-s" role="tabpanel" aria-labelledby="tab-s-{{ $tab }}">
    @if ($tab === 'message')
        <div class="card">
            <p class="alert-box alert-info mb-4" role="note">Ce message peut contenir des informations sensibles. Ne le diffusez pas et ne le recopiez pas hors de l’administration.</p>
            @if ($isTestimony)<p class="alert-box alert-warn mb-4" role="note">Motif « Témoignage » : ne diffusez rien sans l’accord écrit de la personne.</p>@endif
            @if (! $anon)
                <div class="mb-4 flex flex-wrap items-center gap-3">
                    @if ($can['pii'])
                        @if ($clear)<button type="button" class="btn btn-sm btn-line" wire:click="hide">Masquer le contenu</button>
                        @else<button type="button" class="btn btn-sm btn-line" wire:click="reveal">Afficher les coordonnées et le texte</button><span class="text-sm text-muted">L’affichage est enregistré dans le journal.</span>@endif
                    @else<span class="text-sm text-muted">Votre rôle ne donne pas accès au contenu en clair.</span>@endif
                </div>
            @endif
            <dl class="mb-4 grid gap-x-8 gap-y-3 sm:grid-cols-3">
                <div><dt class="text-sm text-muted">E-mail</dt><dd class="font-bold break-all">{{ $email }}</dd></div>
                <div><dt class="text-sm text-muted">Téléphone</dt><dd class="font-bold">{{ $phone ?: '—' }}</dd></div>
                <div><dt class="text-sm text-muted">Page d’origine</dt><dd class="font-bold">{{ $m->source_page ?: '—' }}</dd></div>
            </dl>
            <h2 class="mb-1 text-sm text-muted">Message</h2>
            <p class="whitespace-pre-line">{{ $anon ? 'Contenu effacé.' : ($clear ? $m->message : 'Masqué : affichez le contenu pour le lire.') }}</p>
        </div>
    @elseif ($tab === 'reponse')
        <div class="grid gap-5 lg:grid-cols-2">
            <div class="card">
                <h2 class="mb-3 text-lg font-extrabold">Répondre</h2>
                @if ($can['reply'] && ! $anon)
                    <form wire:submit="sendReply" novalidate>
                        <div class="mb-3"><label class="field-label" for="mr-tpl">Modèle de réponse</label>
                            <select class="field-input" id="mr-tpl" wire:model="replyTemplate" wire:change="applyTemplate"><option value="">Aucun</option>@foreach ($templates as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                        <div class="mb-3"><label class="field-label" for="mr-sub">Objet</label><input class="field-input" id="mr-sub" type="text" wire:model="replySubject" maxlength="190">@error('replySubject')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
                        <div class="mb-3"><label class="field-label" for="mr-body">Message</label><textarea class="field-input min-h-40" id="mr-body" wire:model="replyBody" maxlength="5000"></textarea>@error('replyBody')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
                        <button type="submit" class="btn btn-violet" wire:loading.attr="disabled" wire:target="sendReply">Envoyer la réponse</button>
                    </form>
                @else<p class="text-muted">Vous ne pouvez pas répondre depuis cette fiche.</p>@endif
            </div>
            <div class="card">
                <h2 class="mb-3 text-lg font-extrabold">Réponses envoyées</h2>
                @forelse ($emails as $e)<article class="border-t border-ink/10 py-3 first:border-0"><p class="font-bold">{{ $e->subject }}</p><p class="text-sm text-muted">{{ $e->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }} · {{ $e->sender?->name ?? 'Système' }} · {{ ['sent' => 'envoyé', 'failed' => 'échec', 'queued' => 'en attente'][$e->status] ?? $e->status }}</p></article>@empty<p class="text-muted">Aucune réponse envoyée.</p>@endforelse
            </div>
        </div>
    @elseif ($tab === 'notes')
        <div class="card">
            @if ($can['reply'])
                <form wire:submit="addNote" novalidate class="mb-5"><label class="field-label" for="mn-body">Nouvelle note (privée)</label><textarea class="field-input min-h-28" id="mn-body" wire:model="note" maxlength="2000"></textarea>@error('note')<p class="field-error" role="alert">{{ $message }}</p>@enderror<button type="submit" class="btn btn-violet mt-2">Ajouter la note</button></form>
            @endif
            @forelse ($notes as $n)<article class="border-t border-ink/10 py-3"><p class="text-sm text-muted">{{ $n->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }} · {{ $n->author?->name ?? 'Utilisateur supprimé' }}</p><p class="whitespace-pre-line">{{ $n->body }}</p></article>@empty<p class="text-muted">Aucune note.</p>@endforelse
        </div>
    @else
        <div class="card">
            <dl class="mb-4 grid gap-3 sm:grid-cols-3">
                <div><dt class="text-sm text-muted">Dernier échange</dt><dd class="font-bold">{{ ($m->last_contact_at ?? $m->replied_at ?? $m->created_at)?->format('d/m/Y') }}</dd></div>
                <div><dt class="text-sm text-muted">Échéance de conservation</dt><dd class="font-bold">{{ $m->retention_until?->format('d/m/Y') ?? 'Illimitée (durée à valider)' }}</dd></div>
                <div><dt class="text-sm text-muted">Anonymisé</dt><dd class="font-bold">{{ $m->anonymized_at ? $m->anonymized_at->format('d/m/Y') : 'Non' }}</dd></div>
            </dl>
            @if ($can['privacy'] && ! $anon)
                <h2 class="mb-2 text-lg font-extrabold">Demande de droits liée à ce message</h2>
                <form wire:submit="createRequest" class="mb-5 flex flex-wrap items-end gap-3">
                    <div><label class="field-label" for="dr-type">Type de demande</label><select class="field-input" id="dr-type" wire:model="requestType">@foreach ($requestTypes as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                    <button type="submit" class="btn btn-line">Enregistrer dans le registre</button>
                </form>
                <ul class="mb-5 divide-y divide-ink/10">@foreach ($requests as $r)<li class="py-2 text-sm">{{ $r->reference }} · {{ $r->type->label() }} · {{ $r->status->label() }} · échéance {{ $r->due_at?->format('d/m/Y') }}</li>@endforeach</ul>
                <button type="button" class="btn btn-red" data-confirm data-call="erase" data-confirm-level="2" data-confirm-title="Effacer les données de cette personne ?" data-confirm-text="Toutes ses fiches sont anonymisées. Action irréversible, mot de passe demandé." data-confirm-button="Effacer">Effacer les données de cette personne</button>
            @endif
        </div>
    @endif
    </section>
</div>
