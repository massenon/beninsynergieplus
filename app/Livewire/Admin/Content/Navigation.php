<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Content;

use App\Enums\NavigationMenu;
use App\Livewire\Admin\Resources\ResourceManager;
use App\Models\NavigationItem;
use App\Models\Page;
use Illuminate\Database\Eloquent\Model;

/** Navigation et pied de page : menu de l'en-tête, bouton d'action, liens « Nos actions » et liens légaux (le site public lit ces lignes). */
class Navigation extends ResourceManager
{
    protected function model(): string
    {
        return NavigationItem::class;
    }

    protected function title(): string
    {
        return 'Navigation et pied de page';
    }

    protected function singular(): string
    {
        return 'lien';
    }

    protected function intro(): string
    {
        return 'Liens du menu principal, du bouton « Faire un don », de la liste « Nos actions » et des informations légales du pied de page.';
    }

    protected function searchable(): array
    {
        return ['label', 'url'];
    }

    protected function orderScope(): array
    {
        return ['menu'];
    }

    protected function filterDefs(): array
    {
        return ['menu' => ['label' => 'Menu', 'options' => collect(NavigationMenu::cases())->mapWithKeys(fn ($m) => [$m->value => $m->label()])->all(), 'apply' => fn ($q, $v) => $q->where('menu', $v)]];
    }

    protected function columns(): array
    {
        return [
            'label' => ['label' => 'Libellé', 'sort' => 'label', 'value' => fn (NavigationItem $n) => $n->label],
            'menu' => ['label' => 'Menu', 'sort' => 'menu', 'value' => fn (NavigationItem $n) => $n->menu->label()],
            'url' => ['label' => 'Adresse', 'value' => fn (NavigationItem $n) => ($n->url ?? '').($n->anchor ? '#'.$n->anchor : '')],
            'visible' => ['label' => 'Affichage', 'badge' => fn (NavigationItem $n) => $n->is_visible ? ['Affiché', 'badge-ok'] : ['Masqué', 'badge-neutral']],
        ];
    }

    protected function defaultSort(): string
    {
        return 'menu';
    }

    protected function defaultSortDir(): string
    {
        return 'asc';
    }

    protected function fields(): array
    {
        return [
            'menu' => ['label' => 'Menu', 'type' => 'select', 'required' => true, 'options' => collect(NavigationMenu::cases())->mapWithKeys(fn ($m) => [$m->value => $m->label()])->all()],
            'label' => ['label' => 'Libellé', 'type' => 'text', 'required' => true, 'max' => 120],
            'url' => ['label' => 'Adresse', 'type' => 'text', 'required' => true, 'max' => 255, 'help' => 'Page du site (« /contact ») ou adresse complète (« https://… »).', 'rules' => ['regex:~^(/[a-z0-9/_-]*|https?://\S+)$~i']],
            'anchor' => ['label' => 'Ancre (facultatif)', 'type' => 'text', 'max' => 60, 'rules' => ['regex:/^[a-z0-9-]*$/']],
            'opens_new_tab' => ['label' => 'Lien externe (ouvre le site distant)', 'type' => 'bool'],
            'position' => ['label' => 'Ordre', 'type' => 'number', 'default' => '0', 'null' => false],
            'is_visible' => ['label' => 'Affiché', 'type' => 'bool', 'default' => true],
        ];
    }

    protected function defaults(): array
    {
        return ['menu' => 'header', 'is_visible' => true];
    }

    protected function prepare(array $attrs, ?Model $model): array
    {
        $attrs['style'] = $model?->style ?? ($attrs['menu'] === 'header_actions' ? 'sun' : 'leaf');
        $path = parse_url((string) $attrs['url'], PHP_URL_PATH);
        $attrs['page_id'] = str_starts_with((string) $attrs['url'], '/') ? Page::query()->where('slug', trim((string) $path, '/'))->value('id') : null;

        return $attrs;
    }
}
