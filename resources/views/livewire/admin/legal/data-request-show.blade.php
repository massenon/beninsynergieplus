<div class="max-w-3xl">
    <p class="mb-3"><a class="font-bold text-indigo underline" href="{{ route('admin.privacy.requests') }}" wire:navigate>← Registre des demandes</a></p>
    @if (! $r)
        <form wire:submit="create" novalidate class="card grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><label class="field-label" for="dq-email">E-mail du demandeur</label><input class="field-input" id="dq-email" type="email" autocomplete="off" wire:model="email" @error('email') aria-invalid="true" aria-describedby="dq-email-err" @enderror>@error('email')<p class="field-error" id="dq-email-err" role="alert">{{ $message }}</p>@enderror
                <p class="field-help">L’adresse est chiffrée en base et n’apparaît jamais dans le journal.</p></div>
            <div><label class="field-label" for="dq-type">Type de demande</label><select class="field-input" id="dq-type" wire:model="type">@foreach ($types as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
            <div><label class="field-label" for="dq-rec">Date de réception</label><input class="field-input" id="dq-rec" type="date" wire:model="received">@error('received')<p class="field-error" role="alert">{{ $message }}</p>@enderror<p class="field-help">L’échéance est fixée à un mois.</p></div>
            <div class="sm:col-span-2"><button type="submit" class="btn btn-violet" wire:loading.attr="disabled">Enregistrer la demande</button></div>
        </form>
    @else
        <div class="card mb-5">
            <p class="text-sm text-muted">Référence {{ $r->reference }} · reçue le {{ $r->received_at?->timezone(config('app.timezone'))->format('d/m/Y') }}</p>
            <p class="text-xl font-extrabold">{{ $r->type->label() }}</p>
            <p class="mt-1 flex flex-wrap items-center gap-2 text-sm"><span class="badge {{ match ($r->status->value) { 'received' => 'badge-warn', 'in_progress' => 'badge-info', default => 'badge-ok' } }}">{{ $r->status->label() }}</span><span class="text-muted">Échéance : {{ $r->due_at?->format('d/m/Y') }}</span>@if ($r->handler)<span class="text-muted">Responsable : {{ $r->handler->name }}</span>@endif</p>
            <p class="mt-3 text-sm">Demandeur : <strong class="break-all">{{ $r->isAnonymized() ? 'Personne effacée' : $email_shown }}</strong>
                @if ($can['pii'] && ! $revealed && ! $r->isAnonymized())<button type="button" class="ml-2 font-bold text-indigo underline" wire:click="reveal">Afficher (journalisé)</button>@endif</p>
            @if ($message)<p class="mt-2 text-sm">Message lié : <a class="font-bold text-indigo underline" href="{{ route('admin.messages.show', $message) }}" wire:navigate>{{ $message->reference }}</a></p>@endif
        </div>
        @if ($r->status->value !== 'closed' && $can['manage'])
            <div class="card mb-5">
                <h2 class="mb-3 text-lg font-extrabold">Traitement</h2>
                @if ($r->status->value === 'received')<button type="button" class="btn btn-line mb-4" wire:click="start">Prendre en charge</button>@endif
                <form wire:submit="close" novalidate>
                    <label class="field-label" for="dq-out">Résultat (obligatoire pour clôturer)</label>
                    <textarea class="field-input min-h-24" id="dq-out" wire:model="outcome" maxlength="255" @error('outcome') aria-invalid="true" aria-describedby="dq-out-err" @enderror></textarea>@error('outcome')<p class="field-error" id="dq-out-err" role="alert">{{ $message }}</p>@enderror
                    <p class="field-help">Indiquez ce qui a été fait, sans recopier de données personnelles.</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-violet">Clôturer la demande</button>
                        @if ($r->type->value === 'erasure' && ! $r->isAnonymized())<button type="button" class="btn btn-red" data-confirm data-call="erasePerson" data-confirm-level="2" data-confirm-title="Effacer les données de cette personne ?" data-confirm-text="Toutes ses fiches sont anonymisées, puis la demande est clôturée. Irréversible, mot de passe demandé." data-confirm-button="Effacer">Effacer les données de la personne</button>@endif
                    </div>
                </form>
            </div>
        @elseif ($r->status->value === 'closed')
            <div class="card"><h2 class="mb-2 text-lg font-extrabold">Clôture</h2><p class="text-sm text-muted">Le {{ $r->closed_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</p><p>{{ $r->outcome }}</p></div>
        @endif
    @endif
</div>
