<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Settings;

use App\Livewire\Concerns\WithToasts;
use App\Models\Setting;
use App\Services\Site\ContentReader;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Paramètres (plan 7.4) : organisation, pied de page, liens. Chaque valeur lue par le site public (pied de page, données structurées)
 * est modifiable ici ; chaque changement est journalisé (clés seulement). Droits : `settings.view` / `settings.update`.
 */
#[Layout('components.layouts.admin', ['title' => 'Paramètres de l’organisation'])]
class Site extends Component
{
    use WithToasts;

    /** clé => [libellé, type de saisie, règles, aide, où c'est utilisé] */
    public const GROUPS = [
        'organisation' => ['Organisation', [
            'site.name' => ['Nom complet', 'text', ['required', 'string', 'max:120'], null],
            'site.short_name' => ['Sigle', 'text', ['required', 'string', 'max:30'], null],
            'contact.email' => ['Adresse e-mail de contact', 'email', ['required', 'email:rfc', 'max:190'], 'Affichée dans le pied de page et dans les données structurées.'],
            'contact.phone_1' => ['Téléphone principal', 'text', ['nullable', 'string', 'max:30'], 'Données structurées ; le numéro cliquable du pied de page reste celui du gabarit.'],
            'contact.phone_2' => ['Téléphone secondaire', 'text', ['nullable', 'string', 'max:30'], null],
            'contact.whatsapp' => ['WhatsApp', 'text', ['nullable', 'string', 'max:30'], null],
            'contact.address' => ['Adresse', 'textarea', ['required', 'string', 'max:400'], 'Affichée dans le pied de page.'],
            'org.registration_text' => ['Enregistrement officiel', 'textarea', ['nullable', 'string', 'max:1500'], null],
        ]],
        'pied' => ['Pied de page', [
            'footer.tagline' => ['Phrase de présentation', 'textarea', ['required', 'string', 'max:400'], 'Écrivez « LGBTQ » : n’utilisez pas d’autre sigle.'],
            'footer.copyright' => ['Mention de droits', 'text', ['required', 'string', 'max:190', 'regex:/\{year\}/'], 'Gardez {year} : l’année est mise à jour automatiquement.'],
        ]],
        'liens' => ['Liens externes', [
            'site.forum_url' => ['Forum GANXÔ', 'url', ['required', 'url:https,http', 'max:255'], null],
            'site.alert_url' => ['Alerte GANHO', 'url', ['required', 'url:https,http', 'max:255'], null],
            'team.org_chart_url' => ['Organigramme (PDF)', 'url', ['nullable', 'url:https,http', 'max:255'], null],
        ]],
    ];

    #[Url(as: 'groupe')]
    public string $group = 'organisation';

    /** @var array<string, string> */
    public array $values = [];

    public function mount(): void
    {
        Gate::authorize('settings.view');
        if (! array_key_exists($this->group, self::GROUPS)) {
            $this->group = 'organisation';
        }
        foreach (self::GROUPS as [, $fields]) {
            foreach (array_keys($fields) as $key) {
                $this->values[self::prop($key)] = (string) Setting::get($key);
            }
        }
    }

    public static function prop(string $key): string
    {
        return str_replace('.', '__', $key);
    }

    public function save(): void
    {
        Gate::authorize('settings.update');
        [$label, $fields] = self::GROUPS[$this->group];
        $rules = [];
        $names = [];
        foreach ($fields as $key => [$name, , $r]) {
            $rules['values.'.self::prop($key)] = $r;
            $names['values.'.self::prop($key)] = mb_strtolower($name);
        }
        $this->validate($rules, ['values.*.regex' => 'Gardez {year} dans la mention.'], $names);

        $changed = [];
        foreach (array_keys($fields) as $key) {
            $new = trim((string) $this->values[self::prop($key)]);
            if ($new !== (string) Setting::get($key)) {
                Setting::put($key, $new);
                $changed[] = $key;
            }
        }
        if ($changed === []) {
            $this->success('Aucune modification.');

            return;
        }
        ContentReader::flush();
        activity('settings')->causedBy(Auth::user())->event('updated')->withProperties(['reglages' => $changed])->log('Paramètres « '.$label.' » modifiés');
        $this->success('Paramètres enregistrés.', 'Le site public est à jour.');
    }

    public function render(): View
    {
        return view('livewire.admin.settings.site', ['groups' => self::GROUPS, 'canEdit' => Gate::allows('settings.update')]);
    }
}
