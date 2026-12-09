<?php

declare(strict_types=1);

namespace App\Http\Requests\Public;

use App\Enums\InterestArea;
use Illuminate\Validation\Rule;

/** FR-FORM-ADH (assistant en 3 étapes : les règles sont les mêmes à l'envoi ; le JavaScript ne valide que l'avancement). */
class MembershipRequest extends PublicFormRequest
{
    public function formKey(): string
    {
        return 'membership';
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'min:2', 'max:120'],
            'last_name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ().\-]{8,30}$/'],
            'profession' => ['nullable', 'string', 'max:190'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'interests' => ['nullable', 'array', 'max:4'],
            'interests.*' => ['string', Rule::in(InterestArea::values())],
            'skills' => ['nullable', 'string', 'max:2000'],
            'motivations' => ['required', 'string', 'min:20', 'max:3000'],
            'experience' => ['nullable', 'string', 'max:2000'],
            'consent' => ['accepted'],
            'newsletter_optin' => ['nullable', 'boolean'],
            'create_account' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + ['motivations.min' => 'Décrivez vos motivations en quelques phrases (20 caractères au moins).', 'phone.regex' => 'Saisissez un numéro valide, par exemple +229 01 02 03 04 05.', 'interests.*.in' => 'Un centre d’intérêt choisi n’est pas valide.'];
    }

    /** Étape (1 à 3) qui contient le premier champ en erreur, pour rouvrir l'assistant au bon endroit. */
    public static function stepOf(string $field): int
    {
        return match (explode('.', $field)[0]) {
            'first_name', 'last_name', 'email', 'phone' => 1,
            'profession', 'address', 'city', 'interests', 'skills' => 2,
            default => 3,
        };
    }
}
