<?php

declare(strict_types=1);

namespace App\Services\Forms;

use App\Models\Setting;

/** Interrupteur général des formulaires publics et réglages associés (phase 6, plan §6.6 : parade au risque RK-03). */
final class FormGate
{
    /** Vrai si les formulaires acceptent des envois (réglage `forms.enabled`, sinon `config('besyp.forms.enabled')`). */
    public static function enabled(): bool
    {
        return (bool) Setting::get('forms.enabled', (bool) config('besyp.forms.enabled'));
    }

    /** Délai de réponse annoncé aux personnes (jours). */
    public static function replyDays(): int
    {
        return max(1, (int) Setting::get('forms.reply_days', (int) config('besyp.forms.reply_days')));
    }

    /** Accusé de réception du formulaire de contact (option, réglage `forms.contact_ack`, activé par défaut). */
    public static function contactAck(): bool
    {
        return (bool) Setting::get('forms.contact_ack', true);
    }

    /** @return list<int> montants suggérés en XOF (vides par défaut : jamais inventés) */
    public static function suggestedAmounts(): array
    {
        $raw = Setting::get('forms.donation_suggested_amounts');
        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map('intval', $raw), fn (int $v): bool => $v > 0)));
    }

    public static function minAmount(): int
    {
        return max(1, (int) Setting::get('forms.donation_min', (int) config('besyp.donations.min_amount')));
    }

    public static function maxAmount(): int
    {
        return max(self::minAmount(), (int) Setting::get('forms.donation_max', (int) config('besyp.donations.max_amount')));
    }
}
