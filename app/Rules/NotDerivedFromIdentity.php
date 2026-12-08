<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Refuse un mot de passe qui contient la partie locale de l'e-mail ou le nom du titulaire. */
class NotDerivedFromIdentity implements ValidationRule
{
    public function __construct(private ?string $email, private ?string $name) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $pw = mb_strtolower((string) $value);
        $parts = array_filter([
            $this->email ? mb_strtolower(explode('@', $this->email)[0]) : null,
            ...($this->name ? preg_split('/\s+/', mb_strtolower($this->name)) : []),
        ], fn ($p) => $p && mb_strlen($p) >= 4);

        foreach ($parts as $part) {
            if (str_contains($pw, $part)) {
                $fail('Le mot de passe ne doit pas contenir votre nom ou votre adresse e-mail.');

                return;
            }
        }
    }
}
