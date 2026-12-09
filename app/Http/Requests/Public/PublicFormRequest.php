<?php

declare(strict_types=1);

namespace App\Http\Requests\Public;

use App\Services\Forms\FormRerender;
use App\Services\Forms\FormState;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Base des formulaires publics SANS session (ADR-46) : en cas d'erreur, la page est rendue de nouveau (422) avec la saisie
 * et les messages, au lieu du « back() » qui exige une session. Les champs de l'antispam (leurre, délai) ne sont jamais validés.
 */
abstract class PublicFormRequest extends FormRequest
{
    /** Clé du formulaire : contact | membership | donation | newsletter. */
    abstract public function formKey(): string;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'first_name' => 'prénom', 'last_name' => 'nom', 'name' => 'nom', 'email' => 'adresse e-mail', 'phone' => 'téléphone',
            'message' => 'message', 'subject' => 'motif', 'consent' => 'consentement', 'motivations' => 'motivations',
            'interests' => 'centres d’intérêt', 'amount_custom' => 'montant', 'payment_method' => 'mode de paiement',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => 'Le champ « :attribute » est obligatoire.',
            'email' => 'Saisissez une adresse e-mail valide, par exemple nom@exemple.org.',
            'max' => 'Le champ « :attribute » est trop long (:max caractères au plus).',
            'min' => 'Le champ « :attribute » est trop court (:min caractères au moins).',
            'in' => 'Le choix « :attribute » n’est pas valide.',
            'accepted' => 'Vous devez cocher cette case pour envoyer le formulaire.',
            'regex' => 'Le format du champ « :attribute » n’est pas valide.',
            'array' => 'Le champ « :attribute » n’est pas valide.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $clean = [];
        foreach ($this->all() as $key => $value) {
            if (is_string($value)) {
                $value = trim(str_replace("\0", '', $value));
                $clean[$key] = $key === 'email' ? mb_strtolower($value) : $value;
            }
        }
        $this->merge($clean);
    }

    protected function failedValidation(Validator $validator): void
    {
        app(FormState::class)->fill($this->formKey(), $validator->errors(), $this->all());

        throw new HttpResponseException(app(FormRerender::class)->response($this->formKey()));
    }
}
