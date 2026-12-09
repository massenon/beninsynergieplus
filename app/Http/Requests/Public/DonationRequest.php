<?php

declare(strict_types=1);

namespace App\Http\Requests\Public;

use App\Enums\PaymentMethod;
use App\Models\DonationFund;
use App\Services\Forms\FormGate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * FR-FORM-DON en XOF (D-06) : montant ENTIER en francs CFA (aucun décimal), entre le minimum et le plafond réglés en administration.
 * Aucune donnée de paiement n'est demandée.
 */
class DonationRequest extends PublicFormRequest
{
    public function formKey(): string
    {
        return 'donation';
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $suggested = array_map('strval', FormGate::suggestedAmounts());

        return [
            'first_name' => ['required', 'string', 'min:2', 'max:120'],
            'last_name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'payment_method' => ['required', Rule::in(PaymentMethod::values())],
            // Sans montant suggéré (réglage vide par défaut), seul le champ libre existe.
            'amount_choice' => [$suggested === [] ? 'nullable' : 'required', Rule::in([...$suggested, 'other'])],
            'amount_custom' => ['nullable', 'string', 'max:20'],
            'fund' => ['nullable', 'string', 'max:120', Rule::exists('donation_funds', 'slug')->where('is_active', true)->whereNull('deleted_at')],
            'how_heard' => ['nullable', 'string', 'max:190'],
            'consent' => ['accepted'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            if ($v->errors()->has('amount_choice') || $v->errors()->has('amount_custom')) {
                return;
            }
            $amount = $this->amount();
            $min = FormGate::minAmount();
            $max = FormGate::maxAmount();
            $field = $this->usesCustomAmount() ? 'amount_custom' : 'amount_choice';
            if ($amount === null) {
                $v->errors()->add($field, $this->usesCustomAmount()
                    ? 'Saisissez un montant entier en francs CFA, sans décimale (par exemple 10 000).'
                    : 'Choisissez un montant.');
            } elseif ($amount < $min || $amount > $max) {
                $v->errors()->add($field, 'Le montant doit être compris entre '.number_format($min, 0, ',', "\u{202F}").' et '.number_format($max, 0, ',', "\u{202F}").' XOF.');
            }
        });
    }

    public function usesCustomAmount(): bool
    {
        return FormGate::suggestedAmounts() === [] || $this->input('amount_choice') === 'other';
    }

    /** Montant en XOF entier, ou null s'il est absent, négatif, nul ou décimal. */
    public function amount(): ?int
    {
        $raw = $this->usesCustomAmount() ? (string) $this->input('amount_custom') : (string) $this->input('amount_choice');
        $raw = str_replace([' ', "\u{00A0}", "\u{202F}", "\u{2009}"], '', $raw);

        return ctype_digit($raw) && strlen($raw) <= 12 && (int) $raw > 0 ? (int) $raw : null;
    }

    public function fund(): ?DonationFund
    {
        $slug = (string) $this->input('fund');

        return $slug === '' ? null : DonationFund::query()->where('slug', $slug)->where('is_active', true)->first();
    }

    public function messages(): array
    {
        return parent::messages() + ['amount_choice.required' => 'Choisissez un montant.', 'amount_choice.in' => 'Le montant choisi n’est pas valide.'];
    }
}
