<?php

declare(strict_types=1);

namespace App\Http\Requests\Public;

use App\Enums\ContactSubject;
use Illuminate\Validation\Rule;

/** FR-FORM-CONTACT. */
class ContactRequest extends PublicFormRequest
{
    public function formKey(): string
    {
        return 'contact';
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ().\-]{8,30}$/'],
            'subject' => ['required', Rule::in(ContactSubject::values())],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'consent' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + ['message.min' => 'Votre message est trop court (10 caractères au moins).', 'phone.regex' => 'Saisissez un numéro valide, par exemple +229 01 02 03 04 05.'];
    }
}
