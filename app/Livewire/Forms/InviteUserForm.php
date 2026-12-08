<?php

namespace App\Livewire\Forms;

use Livewire\Form;

class InviteUserForm extends Form
{
    public string $name = '';

    public string $email = '';

    public string $role = 'editor';

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'role' => ['required', 'string'],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return ['name' => 'nom', 'email' => 'adresse e-mail', 'role' => 'rôle'];
    }
}
