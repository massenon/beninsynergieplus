<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Legal;

use App\Livewire\Admin\SettingsForm;

/**
 * LEG « Bandeau » : textes du bandeau de cookies et durée de mémorisation du choix (12 mois ; modifiable par le seul super-administrateur,
 * `settings.security`). Lecture `settings.view`, écriture `settings.update`. Les valeurs vides reprennent les textes d'origine.
 */
class Banner extends SettingsForm
{
    protected function title(): string
    {
        return 'Bandeau de cookies';
    }

    protected function group(): string
    {
        return 'cookies';
    }

    protected function viewPermission(): string
    {
        return 'settings.view';
    }

    protected function updatePermission(): string
    {
        return 'settings.update';
    }

    protected function intro(): string
    {
        return 'Textes affichés dans le bandeau du site public. Laissez un champ vide pour garder le texte d’origine. La mesure d’audience n’est chargée qu’après « Tout accepter ».';
    }

    protected function fields(): array
    {
        return [
            'cookies.banner_title' => ['label' => 'Titre', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:90'], 'help' => 'Par défaut : « Vos cookies, votre choix ».'],
            'cookies.banner_text' => ['label' => 'Paragraphe', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:500'], 'help' => 'Remplace la phrase d’explication (les liens vers les politiques restent ajoutés automatiquement).'],
            'cookies.btn_accept' => ['label' => 'Libellé du bouton d’acceptation', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:40'], 'help' => 'Par défaut : « Tout accepter ».'],
            'cookies.btn_refuse' => ['label' => 'Libellé du bouton de refus', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:40'], 'help' => 'Par défaut : « Refuser les optionnels ».'],
            'cookies.memory_months' => ['label' => 'Durée de mémorisation du choix (mois)', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:1', 'max:13'], 'default' => 12, 'readonly_unless' => 'settings.security', 'help' => 'Réservé au super-administrateur ; 13 mois au plus (recommandation CNIL).'],
        ];
    }
}
