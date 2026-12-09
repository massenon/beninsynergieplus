<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Seo;

use App\Enums\PublicationStatus;
use App\Livewire\Concerns\WithToasts;
use App\Models\Article;
use App\Models\Event;
use App\Models\LegalDocument;
use App\Models\Page;
use App\Models\Setting;
use App\Services\Seo\SeoAudit;
use App\Services\Seo\SeoBuilder;
use App\Support\Figures;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Éditeur SEO par entité (phase 5) : titre, description, Open Graph, robots, sitemap et canonique des pages, événements
 * et articles, plus les directives complémentaires de robots.txt. Lecture : `content.view` ; modification : droit de
 * modification de l'entité (`pages.update`, `events.update`, `articles.update`) ou `settings.update` pour robots.txt.
 * Les longueurs recommandées sont des avertissements, jamais des blocages (SRS-SEO-01/02).
 */
#[Layout('components.layouts.admin', ['title' => 'SEO'])]
class Index extends Component
{
    use WithToasts;

    public const CHANGEFREQ = ['always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never'];

    public string $tab = 'pages';

    public ?int $editingId = null;

    public string $editingType = 'page';

    /** @var array<string, string> */
    public array $form = ['seo_title' => '', 'seo_description' => '', 'og_title' => '', 'og_description' => '', 'robots' => 'index', 'sitemap_priority' => '', 'sitemap_changefreq' => '', 'canonical_path' => ''];

    public string $robotsExtra = '';

    public function mount(): void
    {
        Gate::authorize('content.view');
        $this->robotsExtra = (string) Setting::get('seo.robots_extra', '');
    }

    /** @return array{model: class-string<Model>, permission: string} */
    private function config(string $type): array
    {
        return match ($type) {
            'event' => ['model' => Event::class, 'permission' => 'events.update'],
            'article' => ['model' => Article::class, 'permission' => 'articles.update'],
            'legal' => ['model' => LegalDocument::class, 'permission' => 'pages.update'],
            default => ['model' => Page::class, 'permission' => 'pages.update'],
        };
    }

    /** Colonnes SEO de l'entité (les articles utilisent meta_title / meta_description). */
    private function columns(string $type): array
    {
        return match ($type) {
            'article' => ['title' => 'meta_title', 'description' => 'meta_description'],
            'legal' => ['title' => 'title', 'description' => 'description'],
            default => ['title' => 'seo_title', 'description' => 'seo_description'],
        };
    }

    public function edit(string $type, int $id): void
    {
        $cfg = $this->config($type);
        Gate::authorize($cfg['permission']);
        /** @var Model $row */
        $row = $cfg['model']::query()->findOrFail($id);
        $cols = $this->columns($type);
        $this->editingType = $type;
        $this->editingId = $row->getKey();
        $this->form = [
            'seo_title' => (string) $row->getAttribute($cols['title']),
            'seo_description' => (string) $row->getAttribute($cols['description']),
            'og_title' => (string) ($row->getAttribute('og_title') ?? ''),
            'og_description' => (string) ($row->getAttribute('og_description') ?? ''),
            'robots' => str_starts_with((string) ($row->getAttribute('robots') ?? 'index'), 'noindex') ? 'noindex' : 'index',
            'sitemap_priority' => (string) ($row->getAttribute('sitemap_priority') ?? ''),
            'sitemap_changefreq' => (string) ($row->getAttribute('sitemap_changefreq') ?? ''),
            'canonical_path' => (string) ($row->getAttribute('canonical_path') ?? ''),
        ];
        $this->resetErrorBag();
        $this->dispatch('open-modal', name: 'seo-edit');
    }

    public function save(): void
    {
        $type = $this->editingType;
        $cfg = $this->config($type);
        Gate::authorize($cfg['permission']);

        $rules = [
            'form.seo_title' => ['nullable', 'string', 'max:190'],
            'form.seo_description' => ['nullable', 'string', 'max:320'],
            'form.og_title' => ['nullable', 'string', 'max:190'],
            'form.og_description' => ['nullable', 'string', 'max:320'],
        ];
        if ($type === 'legal') {
            $rules['form.seo_title'] = ['required', 'string', 'max:190'];
        }
        if ($type === 'page') {
            $rules += [
                'form.robots' => ['required', 'in:index,noindex'],
                'form.sitemap_priority' => ['nullable', 'numeric', 'between:0,1'],
                'form.sitemap_changefreq' => ['nullable', 'in:'.implode(',', self::CHANGEFREQ)],
                'form.canonical_path' => ['nullable', 'string', 'max:190', 'regex:~^/[^?#\s]*$~'],
            ];
        }
        $this->validate($rules, [
            'form.canonical_path.regex' => 'L’adresse canonique doit commencer par « / » et ne contenir ni paramètre ni espace.',
        ], [
            'form.seo_title' => 'titre', 'form.seo_description' => 'description', 'form.og_title' => 'titre Open Graph', 'form.og_description' => 'description Open Graph',
            'form.robots' => 'indexation', 'form.sitemap_priority' => 'priorité du sitemap', 'form.sitemap_changefreq' => 'fréquence du sitemap', 'form.canonical_path' => 'adresse canonique',
        ]);

        /** @var Model $row */
        $row = $cfg['model']::query()->findOrFail($this->editingId);
        $cols = $this->columns($type);
        $values = [$cols['title'] => $this->nullable($this->form['seo_title']), $cols['description'] => $this->nullable($this->form['seo_description'])];
        if (in_array($type, ['page', 'event'], true)) {
            $values += ['og_title' => $this->nullable($this->form['og_title']), 'og_description' => $this->nullable($this->form['og_description'])];
        }
        if ($type === 'page') {
            $values += [
                'robots' => $this->form['robots'] === 'noindex' ? 'noindex,follow' : SeoBuilder::ROBOTS_INDEX,
                'sitemap_priority' => $this->nullable($this->form['sitemap_priority']),
                'sitemap_changefreq' => $this->nullable($this->form['sitemap_changefreq']),
                'canonical_path' => $this->nullable($this->form['canonical_path']),
            ];
        }
        if (in_array($type, ['event', 'article'], true)) {
            $values['updated_by'] = Auth::id();
        }
        $row->forceFill($values)->save();

        $this->dispatch('close-modal', name: 'seo-edit');
        $this->success('Réglages SEO enregistrés', 'Le site public et le sitemap sont à jour.');
    }

    public function saveRobots(): void
    {
        Gate::authorize('settings.update');
        $this->validate(['robotsExtra' => ['nullable', 'string', 'max:2000']], [], ['robotsExtra' => 'directives']);
        $lines = [];
        foreach (preg_split('/\R/', $this->robotsExtra) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (preg_match('~^(Disallow|Allow):\s*/\S*$~i', $line) !== 1) {
                $this->addError('robotsExtra', 'Seules les lignes « Disallow: /chemin » et « Allow: /chemin » sont acceptées.');

                return;
            }
            $lines[] = $line;
        }
        $value = implode("\n", $lines);
        Setting::put('seo.robots_extra', $value);
        $this->robotsExtra = $value;
        activity('settings')->causedBy(Auth::user())->event('updated')->withProperties(['lignes' => count($lines)])->log('Directives robots.txt modifiées');
        $this->success('robots.txt mis à jour');
    }

    private function nullable(string $value): ?string
    {
        $value = trim($value);

        return $value === '' ? null : $value;
    }

    /** @return list<array<string, mixed>> */
    private function rows(string $type): array
    {
        $cfg = $this->config($type);
        $cols = $this->columns($type);
        $models = $cfg['model']::query()->orderBy($type === 'article' ? 'title' : 'id')->get();
        $descriptions = $models->mapWithKeys(fn (Model $m): array => [$m->getKey() => (string) Figures::inject((string) $m->getAttribute($cols['description']))]);
        $rows = [];
        foreach ($models as $m) {
            $title = (string) Figures::inject((string) ($m->getAttribute($cols['title']) ?: $m->getAttribute('title').SeoBuilder::suffix()));
            $desc = $descriptions[$m->getKey()];
            $others = $descriptions->except($m->getKey())->values()->all();
            $rows[] = [
                'id' => $m->getKey(), 'name' => (string) $m->getAttribute('title'), 'title' => $title, 'description' => $desc,
                'path' => match ($type) {
                    'page', 'legal' => '/'.$m->getAttribute('slug'), 'event' => '/evenements/'.$m->getAttribute('slug'), default => '/actualites/'.$m->getAttribute('slug')
                },
                'noindex' => $type === 'page' && str_starts_with((string) $m->getAttribute('robots'), 'noindex'),
                'status' => $m->getAttribute('status') instanceof PublicationStatus ? $m->getAttribute('status')->value : 'published',
                'warnings' => SeoAudit::warnings($title, $desc, $others),
            ];
        }

        return $rows;
    }

    public function render(): View
    {
        Gate::authorize('content.view');
        $type = ['pages' => 'page', 'events' => 'event', 'articles' => 'article', 'legal' => 'legal'][$this->tab] ?? null;
        $editingPermission = $this->config($this->editingType)['permission'];

        return view('livewire.admin.seo.index', [
            'rows' => $type ? $this->rows($type) : [],
            'type' => $type,
            'canEdit' => $type ? Gate::allows($this->config($type)['permission']) : false,
            'canRobots' => Gate::allows('settings.update'),
            'editingTypeLabel' => ['page' => 'la page', 'event' => 'l’événement', 'article' => 'l’article', 'legal' => 'le document'][$this->editingType],
            'canSaveEditing' => Gate::allows($editingPermission),
            'base' => SeoBuilder::base(),
        ]);
    }
}
