<?php

namespace App\Livewire\Admin\Settings;

use App\Livewire\Concerns\WithToasts;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Paramètres : chiffres officiels du réseau (D-10, D-13, ADR-31 amendé).
 * Le site public les lit (Stat / Setting) ; les années d'action sont calculées depuis l'année de création.
 * Voir : droit `settings.view` ; modifier : `settings.update`. Chaque changement est journalisé (valeurs seulement, aucune donnée personnelle).
 */
#[Layout('components.layouts.admin', ['title' => 'Paramètres'])]
class OfficialFigures extends Component
{
    use WithToasts;

    /** Réglage => [propriété, libellé, minimum] */
    public const FIELDS = [
        'stats.associations_count' => ['associations', 'Nombre d’associations affiliées', 1],
        'stats.founded_year' => ['founded', 'Année de création du réseau', 1900],
        'stats.members_count' => ['members', 'Nombre de membres engagés', 0],
        'stats.partners_count' => ['partners', 'Nombre de partenaires stratégiques', 0],
    ];

    public string $associations = '';

    public string $founded = '';

    public string $members = '';

    public string $partners = '';

    public function mount(): void
    {
        Gate::authorize('settings.view');
        foreach (self::FIELDS as $key => [$property]) {
            $this->{$property} = (string) Setting::get($key);
        }
    }

    public function save(): void
    {
        Gate::authorize('settings.update');

        $rules = [];
        $names = [];
        foreach (self::FIELDS as [$property, $label, $min]) {
            $max = $property === 'founded' ? (int) now()->year : 1000000;
            $rules[$property] = ['required', 'integer', 'min:'.$min, 'max:'.$max];
            $names[$property] = mb_strtolower($label);
        }
        $this->validate($rules, [], $names);

        $changes = [];
        foreach (self::FIELDS as $key => [$property]) {
            $old = (int) Setting::get($key);
            $new = (int) $this->{$property};
            if ($old !== $new) {
                Setting::put($key, $new);
                $changes[$key] = ['avant' => $old, 'apres' => $new];
            }
        }

        if ($changes === []) {
            $this->success('Aucune modification.');

            return;
        }
        activity('settings')->causedBy(Auth::user())->event('updated')->withProperties(['changements' => $changes])->log('Chiffres officiels modifiés');
        $this->success('Chiffres officiels enregistrés.', 'Le site public est à jour.');
    }

    public function render(): View
    {
        Gate::authorize('settings.view');

        return view('livewire.admin.settings.official-figures', [
            'years' => max(0, (int) now()->year - (int) ($this->founded !== '' && ctype_digit($this->founded) ? $this->founded : Setting::get('stats.founded_year'))),
            'canUpdate' => Gate::allows('settings.update'),
        ]);
    }
}
