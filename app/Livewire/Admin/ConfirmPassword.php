<?php

namespace App\Livewire\Admin;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\On;
use Livewire\Component;

/** Modale de confirmation du mot de passe, montée une fois dans le gabarit admin (TS-45). */
class ConfirmPassword extends Component
{
    public string $password = '';

    /** Action à relancer (nom de méthode du composant d'origine) et ses paramètres scalaires. */
    public string $action = '';

    /** @var array<int, mixed> */
    public array $params = [];

    /** @param  array<int, mixed>  $params */
    #[On('confirm-password-required')]
    public function open(string $action = '', array $params = []): void
    {
        $this->reset('password');
        $this->resetValidation();
        $this->action = $action;
        $this->params = array_values(array_filter($params, 'is_scalar'));
        $this->dispatch('open-modal', name: 'confirm-password');
    }

    public function confirm(): void
    {
        $user = Auth::user();
        if ($user === null) {
            abort(403);
        }

        $key = 'password-confirm:'.$user->getKey();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('password', 'Trop de tentatives. Réessayez dans '.RateLimiter::availableIn($key).' secondes.');

            return;
        }

        $this->validate(['password' => ['required', 'string']], [], ['password' => 'mot de passe']);

        if (! Hash::check($this->password, $user->password)) {
            RateLimiter::hit($key, 60);
            activity('security')->causedBy($user)->event('password_confirm_failed')->log('Échec de confirmation du mot de passe');
            $this->addError('password', 'Le mot de passe est incorrect.');

            return;
        }

        RateLimiter::clear($key);
        session(['auth.password_confirmed_at' => time()]);
        $this->reset('password');
        $this->dispatch('close-modal', name: 'confirm-password');
        $this->dispatch('password-confirmed', action: $this->action, params: $this->params);
    }

    public function render(): View
    {
        return view('livewire.admin.confirm-password');
    }
}
