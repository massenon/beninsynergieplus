<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Newsletter;

use App\Livewire\Admin\SettingsForm;

/** NL « Réglages » : expéditeur, introduction de l'e-mail de confirmation, délai d'expiration du lien. Lecture `newsletter.view`, écriture `newsletter.update`. */
class Settings extends SettingsForm
{
    protected function title(): string
    {
        return 'Lettre d’information : réglages';
    }

    protected function group(): string
    {
        return 'newsletter';
    }

    protected function viewPermission(): string
    {
        return 'newsletter.view';
    }

    protected function updatePermission(): string
    {
        return 'newsletter.update';
    }

    protected function intro(): string
    {
        return 'Ces réglages s’appliquent à l’e-mail de confirmation (double opt-in). Les campagnes d’envoi ne sont pas encore proposées. La purge des inscrits non confirmés suit la durée de conservation de la page « Conservation ».';
    }

    protected function fields(): array
    {
        return [
            'newsletter.sender_name' => ['label' => 'Nom de l’expéditeur', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:120'], 'help' => 'Laisser vide pour le nom de l’application.'],
            'newsletter.sender_address' => ['label' => 'Adresse de l’expéditeur', 'type' => 'text', 'rules' => ['nullable', 'email:rfc', 'max:190'], 'help' => 'Laisser vide pour l’adresse d’envoi du site. Elle doit être autorisée par votre hébergeur de messagerie.'],
            'newsletter.confirm_intro' => ['label' => 'Phrase d’introduction de l’e-mail de confirmation', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:400'], 'help' => 'Laisser vide pour le texte par défaut.'],
            'newsletter.expiry_hours' => ['label' => 'Validité du lien de confirmation (heures)', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:1', 'max:168'], 'help' => 'Par défaut 48 heures.', 'default' => 48],
        ];
    }
}
