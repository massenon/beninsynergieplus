<div>
    <x-admin.account-tabs current="sessions" />
    <p class="mb-5 max-w-[68ch] text-muted">Voici les appareils connectés à votre compte. Fermez ceux que vous ne reconnaissez pas, puis changez votre mot de passe.</p>
    <div class="card !p-0 overflow-hidden">
        <table class="tbl">
            <caption class="sr-only">Sessions ouvertes sur votre compte</caption>
            <thead><tr><th scope="col">Appareil</th><th scope="col">Adresse IP (partielle)</th><th scope="col">Dernière activité</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
            @foreach ($sessions as $s)
                <tr wire:key="s-{{ $s['id'] }}">
                    <td data-label="Appareil"><strong>{{ $s['device'] }}</strong> @if ($s['current'])<span class="badge badge-ok">Cette session</span>@endif</td>
                    <td data-label="Adresse IP">{{ $s['ip'] }}</td>
                    <td data-label="Dernière activité">{{ $s['last']->translatedFormat('d/m/Y H\hi') }}</td>
                    <td data-label="Actions">
                        @unless ($s['current'])
                            <button type="button" class="btn btn-sm btn-line" wire:click="revoke('{{ $s['id'] }}')">Fermer<span class="sr-only"> la session {{ $s['device'] }}</span></button>
                        @endunless
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @if ($sessions->count() > 1)
        <div class="mt-5">
            <button type="button" class="btn btn-red" data-confirm data-call="revokeOthers" data-args="[]" data-confirm-level="2"
                data-confirm-title="Fermer toutes les autres sessions ?"
                data-confirm-text="Tous vos autres appareils seront déconnectés. Votre mot de passe vous sera demandé."
                data-confirm-button="Fermer les autres sessions">Fermer toutes les autres sessions</button>
        </div>
    @endif
</div>
