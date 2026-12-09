<?php

declare(strict_types=1);

namespace App\Services\Forms;

use Illuminate\Support\MessageBag;

/**
 * État d'affichage d'un formulaire public SANS session : erreurs et saisie de la requête en cours.
 * Les vues le lisent à la place de `old()` et `$errors` (qui exigent une session, absente du site public, ADR-46).
 * Singleton rempli par PublicFormRequest::failedValidation() avant le nouveau rendu de la page (statut 422).
 */
final class FormState
{
    public MessageBag $errors;

    /** @var array<string, mixed> */
    private array $old = [];

    public ?string $form = null;

    public function __construct()
    {
        $this->errors = new MessageBag;
    }

    /** @param  array<string, mixed>  $input */
    public function fill(string $form, MessageBag $errors, array $input): void
    {
        $this->form = $form;
        $this->errors = $errors;
        $this->old = array_diff_key($input, array_flip(['_form_token', 'valid_from']));
    }

    public function failed(string $form): bool
    {
        return $this->form === $form && $this->errors->isNotEmpty();
    }

    public function old(string $key, mixed $default = ''): mixed
    {
        return $this->old[$key] ?? $default;
    }

    public function checked(string $key, mixed $value = null): bool
    {
        $v = $this->old[$key] ?? null;
        if ($value === null) {
            return filter_var($v, FILTER_VALIDATE_BOOLEAN);
        }

        return is_array($v) ? in_array((string) $value, array_map('strval', $v), true) : (string) $v === (string) $value;
    }

    public function error(string $key): ?string
    {
        return $this->errors->first($key) ?: null;
    }
}
