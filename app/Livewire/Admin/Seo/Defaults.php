<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Seo;

use App\Livewire\Admin\SettingsForm;

/** SEO « Valeurs par défaut » : suffixe de titre, description de repli, compte X (Twitter). Lecture `content.view`, écriture `settings.update`. Les données de l'organisation (JSON-LD) sont dans Paramètres. */
class Defaults extends SettingsForm
{
    protected function title(): string
    {
        return 'SEO : valeurs par défaut';
    }

    protected function group(): string
    {
        return 'seo';
    }

    protected function viewPermission(): string
    {
        return 'content.view';
    }

    protected function updatePermission(): string
    {
        return 'settings.update';
    }

    protected function intro(): string
    {
        return 'Valeurs de repli quand un contenu n’a pas les siennes. Le nom, l’e-mail, le téléphone, l’adresse et les réseaux (données de l’organisation du JSON-LD) se règlent dans « Organisation et pied de page ».';
    }

    protected function fields(): array
    {
        return [
            'seo.title_suffix' => ['label' => 'Suffixe des titres', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:40'], 'help' => 'Ajouté aux titres sans titre SEO propre. Par défaut : « | BESYP ».'],
            'seo.default_description' => ['label' => 'Description par défaut', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:160'], 'help' => 'Utilisée seulement quand une page n’a aucune description (160 caractères au plus).'],
            'seo.twitter_handle' => ['label' => 'Compte X (Twitter) de l’organisation', 'type' => 'text', 'rules' => ['nullable', 'regex:/^@[A-Za-z0-9_]{1,15}$/'], 'help' => 'Au format @compte. Laisser vide si le compte n’existe pas.'],
        ];
    }
}
