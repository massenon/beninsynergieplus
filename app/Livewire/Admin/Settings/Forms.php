<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Settings;

use App\Livewire\Concerns\WithToasts;
use App\Models\Setting;
use App\Services\Forms\FormGate;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Réglages des formulaires publics : interrupteur général (parade au risque d'un texte légal devenu faux, RK-03), accusé de contact,
 * délai de réponse annoncé, montants suggérés en XOF (VIDES par défaut : jamais inventés) et bornes. Lecture `settings.view`, écriture `settings.update`.
 */
#[Layout('components.layouts.admin', ['title' => 'Formulaires publics'])]
class Forms extends Component
{
    use WithToasts;

    public bool $enabled = true;

    public bool $contactAck = true;

    public string $replyDays = '7';

    public string $amounts = '';

    public string $min = '';

    public string $max = '';

    public function mount(): void
    {
        Gate::authorize('settings.view');
        $this->enabled = FormGate::enabled();
        $this->contactAck = FormGate::contactAck();
        $this->replyDays = (string) FormGate::replyDays();
        $this->amounts = implode(', ', FormGate::suggestedAmounts());
        $this->min = (string) FormGate::minAmount();
        $this->max = (string) FormGate::maxAmount();
    }

    public function save(): void
    {
        Gate::authorize('settings.update');
        $this->validate([
            'replyDays' => ['required', 'integer', 'min:1', 'max:60'],
            'min' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'max' => ['required', 'integer', 'gte:min', 'max:1000000000000'],
            'amounts' => ['nullable', 'regex:/^\s*\d+(\s*[,;]\s*\d+)*\s*$/'],
        ], ['amounts.regex' => 'Saisissez des montants entiers séparés par des virgules, par exemple 5000, 10000, 25000.', 'max.gte' => 'Le plafond doit être supérieur ou égal au minimum.'], [
            'replyDays' => 'délai de réponse', 'min' => 'montant minimum', 'max' => 'montant maximum', 'amounts' => 'montants suggérés',
        ]);

        $list = $this->amounts === '' ? [] : array_values(array_unique(array_map('intval', preg_split('/\s*[,;]\s*/', trim($this->amounts)) ?: [])));
        sort($list);
        if (array_filter($list, fn (int $a): bool => $a < (int) $this->min || $a > (int) $this->max) !== []) {
            $this->addError('amounts', 'Chaque montant suggéré doit être compris entre le minimum et le plafond.');

            return;
        }

        $values = ['forms.enabled' => $this->enabled, 'forms.contact_ack' => $this->contactAck, 'forms.reply_days' => (int) $this->replyDays,
            'forms.donation_suggested_amounts' => $list === [] ? null : $list, 'forms.donation_min' => (int) $this->min, 'forms.donation_max' => (int) $this->max];
        $changes = [];
        foreach ($values as $key => $value) {
            if (Setting::get($key) !== $value) {
                $changes[$key] = ['avant' => Setting::get($key), 'apres' => $value];
                Setting::query()->updateOrCreate(['key' => $key], ['value' => $value, 'group' => 'forms', 'label' => $key]);
            }
        }
        if ($changes !== []) {
            activity('settings')->causedBy(Auth::user())->event('updated')->withProperties(['changements' => $changes])->log('Réglages des formulaires modifiés');
        }
        $this->success('Réglages enregistrés', $this->enabled ? 'Les formulaires sont ouverts.' : 'Les formulaires sont fermés : le site affiche les coordonnées de repli.');
    }

    public function render(): View
    {
        Gate::authorize('settings.view');

        return view('livewire.admin.settings.forms', ['canUpdate' => Gate::allows('settings.update')]);
    }
}
