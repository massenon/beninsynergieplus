<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Content;

use App\Livewire\Admin\Resources\ResourceManager;
use App\Models\Redirect;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** Gestion des redirections (reliquat de la phase 5) : boucles et chaînes refusées à l'enregistrement par le modèle. */
class Redirects extends ResourceManager
{
    protected function model(): string
    {
        return Redirect::class;
    }

    protected function title(): string
    {
        return 'Redirections';
    }

    protected function singular(): string
    {
        return 'redirection';
    }

    protected function intro(): string
    {
        return 'Anciennes adresses redirigées vers les nouvelles (301 définitif, 302 temporaire, 410 contenu supprimé). Les boucles sont refusées.';
    }

    protected function searchable(): array
    {
        return ['from_path', 'to_path'];
    }

    protected function visibleColumn(): ?string
    {
        return 'is_active';
    }

    protected function columns(): array
    {
        return [
            'from_path' => ['label' => 'De', 'sort' => 'from_path', 'value' => fn (Redirect $r) => $r->from_path],
            'to_path' => ['label' => 'Vers', 'value' => fn (Redirect $r) => $r->to_path ?: '—'],
            'status_code' => ['label' => 'Code', 'sort' => 'status_code', 'value' => fn (Redirect $r) => (string) $r->status_code],
            'hits' => ['label' => 'Usages', 'sort' => 'hits', 'value' => fn (Redirect $r) => (string) $r->hits],
            'active' => ['label' => 'État', 'badge' => fn (Redirect $r) => $r->is_active ? ['Active', 'badge-ok'] : ['Désactivée', 'badge-neutral']],
        ];
    }

    protected function fields(): array
    {
        return [
            'from_path' => ['label' => 'Adresse de départ', 'type' => 'text', 'required' => true, 'max' => 190, 'help' => 'Commence par « / », sans paramètre.'],
            'to_path' => ['label' => 'Destination', 'type' => 'text', 'max' => 255, 'help' => 'Adresse interne (« /… ») ou URL complète. Vide pour le code 410.'],
            'status_code' => ['label' => 'Code', 'type' => 'select', 'required' => true, 'options' => ['301' => '301 : déplacée définitivement', '302' => '302 : temporaire', '307' => '307 : temporaire (méthode conservée)', '308' => '308 : définitive (méthode conservée)', '410' => '410 : supprimée']],
            'is_active' => ['label' => 'Active', 'type' => 'bool', 'default' => true],
        ];
    }

    protected function defaults(): array
    {
        return ['status_code' => '301', 'is_active' => true];
    }

    protected function extraRules(?Model $model): array
    {
        return ['form.from_path' => ['required', 'string', 'max:190', Rule::unique('redirects', 'from_path')->ignore($model?->getKey())]];
    }

    protected function prepare(array $attrs, ?Model $model): array
    {
        $attrs['status_code'] = (int) $attrs['status_code'];
        $attrs['to_path'] = (string) ($attrs['to_path'] ?? '');
        $attrs['from_path'] = '/'.trim((string) $attrs['from_path'], '/') === '/' ? '/' : '/'.trim((string) $attrs['from_path'], '/');

        return $attrs;
    }
}
