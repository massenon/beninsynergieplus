<?php

namespace App\Livewire\Concerns;

use Livewire\Attributes\On;

/**
 * Confirmation du mot de passe pour les actions sensibles (SECURITE_LOGIN §9, TS-45).
 * Le serveur est l'autorité : `requirePassword()` lit l'horodatage en session ; la modale
 * <livewire:admin.confirm-password> ne fait que le mettre à jour puis relancer l'action (liste blanche).
 */
trait ConfirmsPassword
{
    /** @return array<int, string> méthodes publiques relançables après confirmation */
    abstract protected function sensitiveActions(): array;

    protected function passwordRecentlyConfirmed(): bool
    {
        $at = (int) session('auth.password_confirmed_at', 0);

        return $at > 0 && (time() - $at) < (int) config('auth.password_timeout');
    }

    /** @param  array<int, scalar>  $params */
    protected function requirePassword(string $action, array $params = []): bool
    {
        if ($this->passwordRecentlyConfirmed()) {
            return true;
        }
        $this->dispatch('confirm-password-required', action: $action, params: $params);

        return false;
    }

    /** @param  array<int, mixed>  $params */
    #[On('password-confirmed')]
    public function resumeAfterPassword(string $action = '', array $params = []): void
    {
        // L'événement vient du navigateur : on revérifie l'allowlist ET la confirmation côté serveur.
        if (! in_array($action, $this->sensitiveActions(), true) || ! $this->passwordRecentlyConfirmed()) {
            return;
        }
        // Appel par le conteneur : les services typés (UserAdministration…) sont injectés comme lors d'un appel Livewire normal.
        $params = array_values(array_filter($params, 'is_scalar'));
        $named = [];
        foreach ((new \ReflectionMethod($this, $action))->getParameters() as $i => $parameter) {
            if (array_key_exists($i, $params) && $parameter->getType() instanceof \ReflectionNamedType && $parameter->getType()->isBuiltin()) {
                $named[$parameter->getName()] = $params[$i];
            }
        }
        app()->call([$this, $action], $named);
    }
}
