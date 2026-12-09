<div class="max-w-2xl">
    <p class="mb-5 text-muted">Ces réglages s’appliquent immédiatement au site public. Tant que la version 2 des textes légaux n’est pas validée par BESYP (ou son juriste), il est prudent de <strong>fermer les formulaires</strong> : les visiteurs voient alors le téléphone, WhatsApp et l’e-mail.</p>
    <form wire:submit="save" novalidate class="card">
        <fieldset @disabled(! $canUpdate)>
            <label class="mb-4 flex items-center gap-2 font-bold"><input type="checkbox" wire:model="enabled"> Formulaires ouverts (contact, adhésion, don, lettre d’information)</label>
            <label class="mb-4 flex items-center gap-2"><input type="checkbox" wire:model="contactAck"> Envoyer un accusé de réception aux messages de contact</label>
            <div class="mb-4"><label class="field-label" for="s-days">Délai de réponse annoncé (jours)</label><input class="field-input" id="s-days" type="text" inputmode="numeric" wire:model="replyDays" @error('replyDays') aria-invalid="true" aria-describedby="s-days-err" @enderror>@error('replyDays')<p class="field-error" id="s-days-err" role="alert">{{ $message }}</p>@enderror</div>
            <div class="mb-4"><label class="field-label" for="s-amounts">Montants de don suggérés en XOF (séparés par des virgules ; vide = champ libre seulement)</label><input class="field-input" id="s-amounts" type="text" wire:model="amounts" placeholder="ex. 5000, 10000, 25000" @error('amounts') aria-invalid="true" aria-describedby="s-amounts-err" @enderror>@error('amounts')<p class="field-error" id="s-amounts-err" role="alert">{{ $message }}</p>@enderror</div>
            <div class="mb-4 grid gap-4 sm:grid-cols-2">
                <div><label class="field-label" for="s-min">Montant minimum (XOF)</label><input class="field-input" id="s-min" type="text" inputmode="numeric" wire:model="min" @error('min') aria-invalid="true" aria-describedby="s-min-err" @enderror>@error('min')<p class="field-error" id="s-min-err" role="alert">{{ $message }}</p>@enderror</div>
                <div><label class="field-label" for="s-max">Plafond (XOF)</label><input class="field-input" id="s-max" type="text" inputmode="numeric" wire:model="max" @error('max') aria-invalid="true" aria-describedby="s-max-err" @enderror>@error('max')<p class="field-error" id="s-max-err" role="alert">{{ $message }}</p>@enderror</div>
            </div>
            @if ($canUpdate)<button type="submit" class="btn btn-violet" wire:loading.attr="disabled" wire:target="save">Enregistrer</button>@else<p class="text-sm text-muted">Lecture seule : vous n’avez pas le droit de modifier ces réglages.</p>@endif
        </fieldset>
    </form>
</div>
