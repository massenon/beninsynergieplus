<?php

namespace App\Livewire\Forms;

use Livewire\Form;

class EditUserForm extends Form
{
    public string $name = '';

    public string $role = '';

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'role' => ['required', 'string'],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return ['name' => 'nom', 'role' => 'rôle'];
    }
}
