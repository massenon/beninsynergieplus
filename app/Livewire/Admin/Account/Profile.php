<?php

namespace App\Livewire\Admin\Account;

use App\Actions\Fortify\PasswordValidationRules;
use App\Actions\Security\ChangePassword;
use App\Livewire\Concerns\WithToasts;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Mon compte : nom affiché et changement de mot de passe (mot de passe actuel exigé, historique, sessions fermées). */
#[Layout('components.layouts.admin', ['title' => 'Mon compte'])]
class Profile extends Component
{
    use PasswordValidationRules, WithToasts;

    public string $name = '';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $this->name = (string) Auth::user()?->name;
    }

    public function saveName(): void
    {
        $this->validate(['name' => ['required', 'string', 'min:2', 'max:120']], [], ['name' => 'nom']);
        $user = Auth::user();
        $user->forceFill(['name' => trim($this->name)])->save();
        $this->success('Profil enregistré.');
    }

    public function changePassword(ChangePassword $action): void
    {
        $user = Auth::user();
        $key = 'change-password:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('current_password', 'Trop de tentatives. Réessayez dans '.RateLimiter::availableIn($key).' secondes.');

            return;
        }

        $this->validate([
            'current_password' => ['required', 'string'],
            'password' => $this->passwordRules($user),
        ], [], ['current_password' => 'mot de passe actuel', 'password' => 'nouveau mot de passe']);

        if (! Hash::check($this->current_password, $user->password)) {
            RateLimiter::hit($key, 300);
            $this->addError('current_password', 'Le mot de passe actuel est incorrect.');

            return;
        }
        RateLimiter::clear($key);

        // La session courante est conservée ; toutes les autres sont fermées (SL-21)
        $action->handle($user, $this->password, session()->getId());
        session()->put('auth.password_confirmed_at', time());
        $this->reset('current_password', 'password', 'password_confirmation');
        $this->success('Mot de passe modifié.', 'Vos autres sessions ont été fermées.');
    }

    public function render(): View
    {
        return view('livewire.admin.account.profile', ['user' => Auth::user()]);
    }
}
