<?php

namespace App\Livewire\Auth;

use App\Actions\Fortify\PasswordValidationRules;
use App\Models\User;
use App\Models\UserInvitation;
use App\Services\UserAdministration;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Création du compte d'administration à partir d'une invitation, en 3 étapes (THREESTEP) :
 * 1. confirmer l'invitation et son nom ; 2. choisir le mot de passe ; 3. vérifier et créer le compte.
 * Le lien est signé (72 h), usage unique ; chaque action revérifie le jeton côté serveur (jamais le navigateur).
 */
#[Layout('components.layouts.auth', ['title' => 'Activation du compte'])]
class ActivateAccount extends Component
{
    use PasswordValidationRules;

    #[Locked]
    public int $invitationId = 0;

    #[Locked]
    public string $token = '';

    #[Locked]
    public int $step = 1;

    public string $name = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(Request $request, UserInvitation $invitation): void
    {
        $token = (string) $request->query('token');
        abort_unless($token !== '' && $invitation->matches($token) && $invitation->isUsable(), 410, 'Cette invitation n\'est plus valable.');

        $this->invitationId = $invitation->getKey();
        $this->token = $token;
        $this->name = $invitation->name;
    }

    private function invitation(): UserInvitation
    {
        $invitation = UserInvitation::query()->findOrFail($this->invitationId);
        abort_unless($invitation->matches($this->token) && $invitation->isUsable(), 410, 'Cette invitation n\'est plus valable.');

        return $invitation;
    }

    public function next(): void
    {
        $invitation = $this->invitation();

        if ($this->step === 1) {
            $this->validate(['name' => ['required', 'string', 'min:2', 'max:120']], [], ['name' => 'nom']);
            $this->step = 2;
        } elseif ($this->step === 2) {
            $this->validate(['password' => $this->passwordRules(null, $invitation->email, $this->name)], [], ['password' => 'mot de passe']);
            $this->step = 3;
        }
        $this->dispatch('step-changed', step: $this->step);
    }

    public function previous(): void
    {
        $this->step = max(1, $this->step - 1);
        $this->dispatch('step-changed', step: $this->step);
    }

    public function activate(): void
    {
        $key = 'activate:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('password', 'Trop de tentatives. Réessayez dans quelques minutes.');

            return;
        }
        RateLimiter::hit($key, 600);

        $invitation = $this->invitation();
        $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'password' => $this->passwordRules(null, $invitation->email, $this->name),
        ], [], ['name' => 'nom', 'password' => 'mot de passe']);

        if (User::withTrashed()->where('email', $invitation->email)->exists()) {
            $this->addError('password', 'Un compte existe déjà pour cette adresse.');

            return;
        }

        DB::transaction(function () use ($invitation): void {
            $user = User::create(['name' => trim($this->name), 'email' => $invitation->email, 'password' => $this->password]);
            $user->forceFill(['email_verified_at' => now(), 'password_changed_at' => now()])->save();
            $user->assignRole($invitation->role);
            $invitation->forceFill(['accepted_at' => now()])->save();
            activity('security')->causedBy($user)->performedOn($user)->event('account_activated')
                ->withProperties(['role' => $invitation->role])->log('Compte activé depuis une invitation');
        });

        $this->reset('password', 'password_confirmation');
        session()->flash('toast', ['type' => 'success', 'title' => 'Compte créé.', 'message' => 'Connectez-vous : vous configurerez ensuite la double authentification.']);
        $this->redirectRoute('login');
    }

    public function render(): View
    {
        $invitation = $this->invitation();

        return view('livewire.auth.activate-account', [
            'invitation' => $invitation,
            'roleLabel' => UserAdministration::ROLE_LABELS[$invitation->role] ?? $invitation->role,
        ]);
    }
}
