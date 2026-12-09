<?php

declare(strict_types=1);

namespace App\Http\Requests\Public;

/** FR-FORM-NL : un seul champ. Le consentement est donné par le clic de confirmation (double opt-in). */
class NewsletterRequest extends PublicFormRequest
{
    public function formKey(): string
    {
        return 'newsletter';
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['email' => ['required', 'string', 'email:rfc', 'max:190']];
    }
}
