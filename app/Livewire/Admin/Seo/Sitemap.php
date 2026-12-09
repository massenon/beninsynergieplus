<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Seo;

use App\Livewire\Concerns\WithToasts;
use App\Services\Seo\SeoBuilder;
use App\Services\Seo\SitemapBuilder;
use App\Services\Site\ContentReader;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** SEO « Sitemap et robots » : aperçu du sitemap (nombre d'adresses, XML), vidage du cache. Lecture `content.view`, vidage `settings.update`. */
#[Layout('components.layouts.admin')]
class Sitemap extends Component
{
    use WithToasts;

    public function mount(): void
    {
        Gate::authorize('content.view');
    }

    public function hydrate(): void
    {
        Gate::authorize('content.view');
    }

    public function clearCache(): void
    {
        Gate::authorize('settings.update');
        ContentReader::flush();
        activity('settings')->causedBy(auth()->user())->event('cache_cleared')->log('Cache du sitemap vidé');
        $this->success('Cache vidé', 'Le sitemap sera régénéré à la prochaine visite.');
    }

    public function render(SitemapBuilder $builder): View
    {
        $xml = $builder->xml();

        return view('livewire.admin.seo.sitemap', [
            'count' => substr_count($xml, '<url>'), 'preview' => mb_substr($xml, 0, 3500), 'truncated' => mb_strlen($xml) > 3500,
            'robotsIndexed' => app()->isProduction(), 'canClear' => Gate::allows('settings.update'),
            'url' => SeoBuilder::base().'/sitemap.xml',
        ])->title('Sitemap et robots');
    }
}
