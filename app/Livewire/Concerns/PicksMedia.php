<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Models\Media;
use Illuminate\Support\Collection;

/**
 * Sélecteur de médias (plan 7.1) : une fenêtre modale liste la médiathèque ; le composant stocke l'identifiant choisi
 * dans `$form[<champ>]`. Seuls les médias prêts pour le public (alt et titre renseignés) sont proposés.
 */
trait PicksMedia
{
    public string $pickerField = '';

    public string $pickerSearch = '';

    public bool $pickerOpen = false;

    public function openPicker(string $field): void
    {
        if (! array_key_exists($field, $this->fields())) {
            return;
        }
        $this->pickerField = $field;
        $this->pickerSearch = '';
        $this->pickerOpen = true;
        $this->dispatch('open-modal', name: 'media-picker');
    }

    public function pickMedia(int $id): void
    {
        if ($this->pickerField === '' || ! Media::query()->readyForPublic()->whereKey($id)->exists()) {
            return;
        }
        $this->form[$this->pickerField] = $id;
        $this->pickerOpen = false;
        $this->dispatch('close-modal', name: 'media-picker');
    }

    public function clearMedia(string $field): void
    {
        if (array_key_exists($field, $this->fields())) {
            $this->form[$field] = null;
        }
    }

    /** @return Collection<int, Media> */
    protected function pickerMedia(): Collection
    {
        if (! $this->pickerOpen) {
            return new Collection;
        }
        $term = trim($this->pickerSearch);

        return Media::query()->readyForPublic()
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$term}%")->orWhere('alt', 'like', "%{$term}%")->orWhere('base_name', 'like', "%{$term}%")))
            ->orderByDesc('id')->limit(36)->get();
    }
}
