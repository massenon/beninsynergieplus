<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Livewire\Concerns\WithToasts;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Écran de réglages à champs déclarés (texte, texte long, nombre, case) : lecture et écriture par permission, validation, journal
 * des changements (clés et valeurs non personnelles), retour par toast. Les clés `a.b` sont exposées au navigateur sous la forme `a__b`.
 */
#[Layout('components.layouts.admin')]
abstract class SettingsForm extends Component
{
    use WithToasts;

    /** @var array<string, mixed> */
    public array $values = [];

    abstract protected function title(): string;

    /** @return array<string, array{label: string, type: 'text'|'textarea'|'number'|'bool', rules?: list<string>, help?: string, default?: mixed, readonly_unless?: string}> */
    abstract protected function fields(): array;

    abstract protected function viewPermission(): string;

    abstract protected function updatePermission(): string;

    protected function group(): string
    {
        return 'misc';
    }

    protected function intro(): string
    {
        return '';
    }

    protected function afterSave(): void {}

    public function mount(): void
    {
        Gate::authorize($this->viewPermission());
        foreach ($this->fields() as $key => $def) {
            $value = Setting::get($key, $def['default'] ?? null);
            $this->values[self::fieldId($key)] = $def['type'] === 'bool' ? (bool) $value : (string) ($value ?? '');
        }
    }

    public function hydrate(): void
    {
        Gate::authorize($this->viewPermission());
    }

    public static function fieldId(string $key): string
    {
        return str_replace('.', '__', $key);
    }

    private function editable(string $key): bool
    {
        $def = $this->fields()[$key];

        return Gate::allows($this->updatePermission()) && (! isset($def['readonly_unless']) || Gate::allows($def['readonly_unless']));
    }

    public function save(): void
    {
        Gate::authorize($this->updatePermission());
        $rules = $names = [];
        foreach ($this->fields() as $key => $def) {
            if ($this->editable($key)) {
                $rules['values.'.self::fieldId($key)] = $def['rules'] ?? ($def['type'] === 'bool' ? ['boolean'] : ['nullable', 'string', 'max:500']);
                $names['values.'.self::fieldId($key)] = mb_strtolower($def['label']);
            }
        }
        $this->validate($rules, [], $names);
        $changes = [];
        foreach ($this->fields() as $key => $def) {
            if (! $this->editable($key)) {
                continue;
            }
            $raw = $this->values[self::fieldId($key)] ?? null;
            $value = match ($def['type']) {
                'bool' => (bool) $raw,
                'number' => ($raw === '' || $raw === null) ? null : (int) $raw,
                default => ($raw === '' || $raw === null) ? null : trim((string) $raw),
            };
            $before = Setting::get($key, $def['default'] ?? null);
            if ($before !== $value && ! ($before === null && $value === null)) {
                $changes[$key] = ['avant' => $before, 'apres' => $value];
                Setting::query()->updateOrCreate(['key' => $key], ['value' => $value, 'group' => $this->group(), 'label' => $def['label']]);
            }
        }
        if ($changes !== []) {
            activity('settings')->causedBy(Auth::user())->event('updated')->withProperties(['changements' => $changes])->log('Réglages modifiés : '.$this->title());
            $this->afterSave();
        }
        $this->success('Réglages enregistrés');
    }

    public function render(): View
    {
        $fields = [];
        foreach ($this->fields() as $key => $def) {
            $fields[self::fieldId($key)] = $def + ['editable' => $this->editable($key)];
        }

        return view('livewire.admin.lists.settings-form', [
            'fields' => $fields, 'intro' => $this->intro(), 'canUpdate' => Gate::allows($this->updatePermission()),
        ])->title($this->title());
    }
}
