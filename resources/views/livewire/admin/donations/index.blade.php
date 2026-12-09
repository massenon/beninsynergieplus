@php
    $mask = fn (?string $v) => $v === null || $v === '' ? '' : mb_substr($v, 0, 1).'•••';
    $badge = fn ($s) => match ($s->value) { 'confirmed' => 'badge-ok', 'pending' => 'badge-warn', 'failed', 'voided' => 'badge-neutral', default => 'badge-info' };
    $confirmed = $totals['confirmed'] ?? null;
    $pending = $totals['pending'] ?? null;
@endphp
<div>
    <p class="mb-5 max-w-[70ch] text-muted">Suivi des dons en francs CFA (XOF). Les dons sont enregistrés « en attente » : le personnel les <strong>confirme</strong> après réception, puis les <strong>rapproche</strong> avec le relevé. Aucune coordonnée de paiement n’est publiée sur le site ; aucun prélèvement n’est fait par le site.</p>

    <dl class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card"><dt class="text-sm text-muted">Dons confirmés</dt><dd class="text-2xl font-extrabold">{{ $confirmed?->n ?? 0 }}</dd></div>
        <div class="card"><dt class="text-sm text-muted">Total confirmé</dt><dd class="text-2xl font-extrabold">{{ number_format((int) ($confirmed?->total ?? 0), 0, ',', "\u{202F}") }} XOF</dd></div>
        <div class="card"><dt class="text-sm text-muted">En attente</dt><dd class="text-2xl font-extrabold">{{ $pending?->n ?? 0 }}</dd></div>
        <div class="card"><dt class="text-sm text-muted">Montant en attente</dt><dd class="text-2xl font-extrabold">{{ number_format((int) ($pending?->total ?? 0), 0, ',', "\u{202F}") }} XOF</dd></div>
    </dl>

    <div role="tablist" aria-label="Sections" class="tabs mb-4">
        @foreach (['dons' => 'Dons', 'fonds' => 'Fonds', 'journal' => 'Journal', 'rapport' => 'Rapport'] + ($can['gateways'] ? ['passerelles' => 'Passerelles'] : []) as $key => $label)
            <button type="button" role="tab" id="tab-d-{{ $key }}" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" aria-controls="panel-d" wire:click="setTab('{{ $key }}')">{{ $label }}</button>
        @endforeach
    </div>

    <section id="panel-d" role="tabpanel" aria-labelledby="tab-d-{{ $tab }}">
    @if ($tab === 'dons')
        <div class="mb-4 flex flex-wrap items-end gap-3">
            <div><label class="field-label" for="d-status">Statut</label>
                <select class="field-input" id="d-status" wire:model.live="status"><option value="">Tous</option>@foreach (\App\Enums\DonationStatus::cases() as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach</select></div>
            <div><label class="field-label" for="d-fund">Fonds</label>
                <select class="field-input" id="d-fund" wire:model.live="fundFilter"><option value="">Tous</option>@foreach ($fundOptions as $f)<option value="{{ $f->id }}">{{ $f->name }}</option>@endforeach</select></div>
            <div><label class="field-label" for="d-q">Référence</label><input class="field-input" id="d-q" type="search" wire:model.live.debounce.400ms="search" placeholder="DON-2026-…"></div>
            @if ($can['export'])<a class="btn btn-line ml-auto" href="{{ route('admin.donations.export', array_filter(['statut' => $status, 'fonds' => $fundFilter])) }}">Exporter en CSV</a>@endif
        </div>
        <div class="card overflow-x-auto p-0">
            <table class="table w-full text-sm">
                <caption class="sr-only">Liste des dons</caption>
                <thead><tr><th scope="col">Référence</th><th scope="col">Date</th><th scope="col">Donateur</th><th scope="col" class="text-right">Montant</th><th scope="col">Mode</th><th scope="col">Fonds</th><th scope="col">Statut</th><th scope="col">Actions</th></tr></thead>
                <tbody>
                @forelse ($donations as $d)
                    @php($cert = $d->certificates->firstWhere('voided_at', null))
                    <tr wire:key="don-{{ $d->id }}">
                        <th scope="row" class="whitespace-nowrap"><a class="font-bold text-indigo underline" href="{{ route('admin.donations.show', $d) }}" wire:navigate>{{ $d->reference }}</a></th>
                        <td class="whitespace-nowrap">{{ $d->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                        <td>@if ($d->isAnonymized())<em>Anonymisé</em>@elseif ($pii){{ $d->first_name }} {{ $d->last_name }}<br><span class="text-muted">{{ $d->email }}</span>@else{{ $mask($d->first_name) }} {{ $mask($d->last_name) }}<br><span class="text-muted">{{ \App\Support\Mask::email($d->email) }}</span>@endif</td>
                        <td class="whitespace-nowrap text-right font-bold">{{ $d->formattedAmount() }}</td>
                        <td>{{ $d->payment_method?->label() }}</td>
                        <td>{{ $d->fund?->name }}</td>
                        <td><span class="badge {{ $badge($d->status) }}">{{ $d->status->label() }}</span>@if ($d->reconciled_at)<span class="badge badge-ok">Rapproché</span>@endif</td>
                        <td><div class="row-actions">
                            @if ($d->status === \App\Enums\DonationStatus::Pending)
                                @if ($can['confirm'])
                                    <button type="button" class="btn btn-sm btn-violet" data-confirm data-call="confirmDonation" data-args="[{{ $d->id }}]" data-confirm-level="2" data-confirm-title="Confirmer le don {{ $d->reference }} ?" data-confirm-text="Confirmez seulement si les {{ $d->formattedAmount() }} ont bien été reçus. Le montant sera inscrit au journal." data-confirm-button="Confirmer la réception">Confirmer<span class="sr-only"> {{ $d->reference }}</span></button>
                                    <button type="button" class="btn btn-sm btn-line" data-confirm data-call="failDonation" data-args="[{{ $d->id }}]" data-confirm-level="2" data-confirm-title="Marquer le don {{ $d->reference }} comme échoué ?" data-confirm-text="Le don restera consultable mais ne comptera pas dans les totaux." data-confirm-button="Marquer échoué">Échec<span class="sr-only"> {{ $d->reference }}</span></button>
                                @endif
                            @endif
                            @if ($d->status === \App\Enums\DonationStatus::Confirmed)
                                @if ($can['reconcile'] && ! $d->reconciled_at)
                                    <button type="button" class="btn btn-sm btn-violet" data-confirm data-call="reconcileDonation" data-args="[{{ $d->id }}]" data-confirm-level="2" data-confirm-title="Rapprocher le don {{ $d->reference }} ?" data-confirm-text="Vous attestez avoir retrouvé ce montant sur le relevé (mobile money, banque ou caisse)." data-confirm-button="Rapprocher">Rapprocher<span class="sr-only"> {{ $d->reference }}</span></button>
                                @endif
                                @if ($can['confirm'])
                                    @if ($cert)
                                        <a class="btn btn-sm btn-line" href="{{ route('admin.donations.certificate', $cert) }}">Attestation PDF<span class="sr-only"> {{ $cert->number }}</span></a>
                                    @else
                                        <button type="button" class="btn btn-sm btn-line" wire:click="issueCertificate({{ $d->id }})">Émettre l’attestation<span class="sr-only"> {{ $d->reference }}</span></button>
                                    @endif
                                @endif
                                @if ($can['correct'])
                                    @if ($cert)<button type="button" class="btn btn-sm btn-line" wire:click="askReason('void-certificate', {{ $cert->id }})">Annuler l’attestation<span class="sr-only"> {{ $cert->number }}</span></button>@endif
                                    <button type="button" class="btn btn-sm btn-red" wire:click="askReason('refund', {{ $d->id }})">Rembourser<span class="sr-only"> {{ $d->reference }}</span></button>
                                @endif
                            @endif
                            @if ($can['correct'] && in_array($d->status, [\App\Enums\DonationStatus::Pending, \App\Enums\DonationStatus::Failed], true))
                                <button type="button" class="btn btn-sm btn-line" wire:click="askReason('void', {{ $d->id }})">Annuler<span class="sr-only"> {{ $d->reference }}</span></button>
                            @endif
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="p-8 text-center text-muted">Aucun don pour le moment.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $donations->links() }}</div>
    @elseif ($tab === 'fonds')
        <div class="mb-4 flex justify-between gap-3"><p class="text-muted">Un fonds regroupe les dons destinés à un même usage. Le fonds « par défaut » reçoit les dons sans choix.</p>
            @if ($can['correct'])<button type="button" class="btn btn-violet" wire:click="newFund">Nouveau fonds</button>@endif</div>
        <div class="card overflow-x-auto p-0">
            <table class="table w-full text-sm"><caption class="sr-only">Fonds de donation</caption>
                <thead><tr><th scope="col">Fonds</th><th scope="col" class="text-right">Dons</th><th scope="col" class="text-right">Total confirmé</th><th scope="col" class="text-right">Objectif</th><th scope="col">État</th><th scope="col">Actions</th></tr></thead>
                <tbody>
                @foreach ($funds as $f)
                    <tr wire:key="fund-{{ $f->id }}"><th scope="row">{{ $f->name }}@if ($f->is_default) <span class="badge badge-info">Par défaut</span>@endif</th>
                        <td class="text-right">{{ $f->donations_count }}</td><td class="text-right">{{ number_format((int) $f->confirmed_total, 0, ',', "\u{202F}") }} XOF</td>
                        <td class="text-right">{{ $f->target_amount === null ? '—' : number_format($f->target_amount, 0, ',', "\u{202F}").' XOF' }}</td>
                        <td><span class="badge {{ $f->is_active ? 'badge-ok' : 'badge-neutral' }}">{{ $f->is_active ? 'Actif' : 'Inactif' }}</span></td>
                        <td><div class="row-actions">@if ($can['correct'])
                            <button type="button" class="btn btn-sm btn-line" wire:click="editFund({{ $f->id }})">Modifier<span class="sr-only"> {{ $f->name }}</span></button>
                            @if ($f->donations_count === 0 && ! $f->is_default)<button type="button" class="btn btn-sm btn-red" data-confirm data-call="deleteFund" data-args="[{{ $f->id }}]" data-confirm-level="2" data-confirm-title="Supprimer le fonds {{ $f->name }} ?" data-confirm-text="Ce fonds n’a aucun don." data-confirm-button="Supprimer">Supprimer<span class="sr-only"> {{ $f->name }}</span></button>@endif
                        @endif</div></td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @elseif ($tab === 'journal')
        <p class="mb-4 text-muted">Journal des mouvements en ajout seul : une écriture ne se modifie ni ne se supprime ; une correction ajoute une écriture inverse.</p>
        <div class="card overflow-x-auto p-0">
            <table class="table w-full text-sm"><caption class="sr-only">Journal des dons</caption>
                <thead><tr><th scope="col">Date</th><th scope="col">Don</th><th scope="col">Mouvement</th><th scope="col" class="text-right">Montant</th><th scope="col">Note</th></tr></thead>
                <tbody>
                @forelse ($ledger as $e)
                    <tr wire:key="led-{{ $e->id }}"><td class="whitespace-nowrap">{{ $e->occurred_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td><td>{{ $e->donation?->reference }}</td><td>{{ $e->type->label() }}</td><td class="whitespace-nowrap text-right font-bold">{{ number_format($e->amount, 0, ',', "\u{202F}") }} {{ $e->currency }}</td><td>{{ $e->note }}</td></tr>
                @empty
                    <tr><td colspan="5" class="p-8 text-center text-muted">Aucune écriture.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $ledger->links() }}</div>
    @elseif ($tab === 'rapport')
        <form class="mb-4 flex flex-wrap items-end gap-3" wire:submit.prevent>
            <div><label class="field-label" for="rp-from">Du</label><input class="field-input" id="rp-from" type="date" wire:model.live="reportFrom"></div>
            <div><label class="field-label" for="rp-to">Au</label><input class="field-input" id="rp-to" type="date" wire:model.live="reportTo"></div>
            @if ($can['export'])<a class="btn btn-line ml-auto" href="{{ route('admin.donations.report.export', ['du' => $report['from'], 'au' => $report['to']]) }}">Exporter le rapport en CSV</a>@endif
        </form>
        <p class="mb-4 text-muted">Dons confirmés du {{ \Illuminate\Support\Carbon::parse($report['from'])->format('d/m/Y') }} au {{ \Illuminate\Support\Carbon::parse($report['to'])->format('d/m/Y') }}, selon la date de confirmation. Aucune coordonnée de donateur dans ce rapport.</p>
        <dl class="mb-5 grid gap-4 sm:grid-cols-2">
            <div class="card"><dt class="text-sm text-muted">Dons confirmés</dt><dd class="text-2xl font-extrabold">{{ $report['count'] }}</dd></div>
            <div class="card"><dt class="text-sm text-muted">Montant confirmé</dt><dd class="text-2xl font-extrabold">{{ number_format($report['total'], 0, ',', "\u{202F}") }} XOF</dd></div>
        </dl>
        <div class="grid gap-5 lg:grid-cols-2">
            <div class="card overflow-x-auto p-0"><table class="table w-full text-sm"><caption class="sr-only">Répartition par mode de paiement</caption>
                <thead><tr><th scope="col">Mode</th><th scope="col" class="text-right">Dons</th><th scope="col" class="text-right">Montant</th></tr></thead>
                <tbody>@forelse ($report['by_method'] as $r)<tr><th scope="row">{{ $r['label'] }}</th><td class="text-right">{{ $r['n'] }}</td><td class="text-right">{{ number_format($r['total'], 0, ',', "\u{202F}") }} XOF</td></tr>@empty<tr><td colspan="3" class="p-6 text-center text-muted">Aucun don confirmé sur la période.</td></tr>@endforelse</tbody></table></div>
            <div class="card overflow-x-auto p-0"><table class="table w-full text-sm"><caption class="sr-only">Répartition par mois</caption>
                <thead><tr><th scope="col">Mois</th><th scope="col" class="text-right">Dons</th><th scope="col" class="text-right">Montant</th></tr></thead>
                <tbody>@forelse ($report['by_month'] as $r)<tr><th scope="row">{{ \Illuminate\Support\Carbon::parse($r['month'].'-01')->translatedFormat('F Y') }}</th><td class="text-right">{{ $r['n'] }}</td><td class="text-right">{{ number_format($r['total'], 0, ',', "\u{202F}") }} XOF</td></tr>@empty<tr><td colspan="3" class="p-6 text-center text-muted">Aucun don confirmé sur la période.</td></tr>@endforelse</tbody></table></div>
        </div>
    @elseif ($tab === 'passerelles' && $can['gateways'])
        <p class="mb-4 max-w-[70ch] text-muted">Seul l’enregistrement en base est actif. KKiaPay, FedaPay et PayPal sont des squelettes non activés : ils le seront par configuration (.env) et accord du client. Aucune clé n’est affichée ici.</p>
        <div class="card overflow-x-auto p-0"><table class="table w-full text-sm"><caption class="sr-only">État des passerelles</caption>
            <thead><tr><th scope="col">Passerelle</th><th scope="col">Configurée</th><th scope="col">Active</th></tr></thead><tbody>
            @foreach ($gateways as $g)
                <tr><th scope="row">{{ $g->key()->label() }}</th><td>{{ $g->key() === \App\Enums\DonationGateway::RecordOnly ? 'Sans objet' : ($g->isConfigured() ? 'Oui' : 'Non') }}</td><td><span class="badge {{ $g->isEnabled() ? 'badge-ok' : 'badge-neutral' }}">{{ $g->isEnabled() ? 'Active' : 'Inactive' }}</span></td></tr>
            @endforeach
            </tbody></table></div>
        <p class="mt-4 text-sm text-muted">Réglages des formulaires (interrupteur, montants suggérés en XOF) : <a class="font-bold text-indigo underline" href="{{ route('admin.settings.forms') }}" wire:navigate>Paramètres des formulaires</a>.</p>
    @endif
    </section>

    <x-admin.modal name="donation-reason" title="Motif obligatoire">
        <form wire:submit="submitReason" novalidate>
            <div class="mb-3"><label class="field-label" for="reason">Motif (120 caractères au plus)</label>
                <input class="field-input" id="reason" type="text" wire:model="reason" maxlength="120" required @error('reason') aria-invalid="true" aria-describedby="reason-err" @enderror>
                @error('reason')<p class="field-error" id="reason-err" role="alert">{{ $message }}</p>@enderror</div>
            <div class="flex gap-2"><button type="submit" class="btn btn-violet" wire:loading.attr="disabled" wire:target="submitReason">Valider</button><button type="button" class="btn btn-line" data-close-modal>Annuler</button></div>
        </form>
    </x-admin.modal>

    <x-admin.modal name="fund-edit" title="{{ $fundId ? 'Modifier le fonds' : 'Nouveau fonds' }}">
        <form wire:submit="saveFund" novalidate>
            <div class="mb-3"><label class="field-label" for="fund-name">Nom</label><input class="field-input" id="fund-name" type="text" wire:model="fundName" required @error('fundName') aria-invalid="true" aria-describedby="fund-name-err" @enderror>@error('fundName')<p class="field-error" id="fund-name-err" role="alert">{{ $message }}</p>@enderror</div>
            <div class="mb-3"><label class="field-label" for="fund-desc">Description</label><textarea class="field-input" id="fund-desc" rows="3" wire:model="fundDescription"></textarea></div>
            <div class="mb-3"><label class="field-label" for="fund-target">Objectif en XOF (facultatif)</label><input class="field-input" id="fund-target" type="text" inputmode="numeric" wire:model="fundTarget" @error('fundTarget') aria-invalid="true" aria-describedby="fund-target-err" @enderror>@error('fundTarget')<p class="field-error" id="fund-target-err" role="alert">{{ $message }}</p>@enderror</div>
            <label class="mb-2 flex items-center gap-2"><input type="checkbox" wire:model="fundActive"> Fonds actif (proposé aux donateurs s’il y en a plusieurs)</label>
            <label class="mb-4 flex items-center gap-2"><input type="checkbox" wire:model="fundDefault"> Fonds par défaut</label>
            <div class="flex gap-2"><button type="submit" class="btn btn-violet" wire:loading.attr="disabled" wire:target="saveFund">Enregistrer</button><button type="button" class="btn btn-line" data-close-modal>Annuler</button></div>
        </form>
    </x-admin.modal>
</div>
