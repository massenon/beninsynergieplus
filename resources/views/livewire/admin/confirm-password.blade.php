<div>
    <x-admin.modal name="confirm-password" title="Confirmez votre mot de passe" size="sm">
        <form wire:submit="confirm" id="confirm-password-form" novalidate>
            <p class="mb-4 text-sm text-muted">Cette action est sensible. Pour continuer, saisissez à nouveau votre mot de passe. Vous ne serez pas redemandé pendant {{ (int) (config('auth.password_timeout') / 60) }} minutes.</p>
            <x-admin.input name="password" fid="f-confirm-password" label="Mot de passe" type="password" autocomplete="current-password" wire:model="password" data-autofocus />
        </form>
        <x-slot:footer>
            <button type="button" class="btn btn-line" data-close-modal>Annuler</button>
            <button type="submit" form="confirm-password-form" class="btn btn-violet" wire:loading.attr="disabled" wire:target="confirm">Confirmer</button>
        </x-slot:footer>
    </x-admin.modal>
</div>
