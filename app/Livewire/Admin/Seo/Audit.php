<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Seo;

use App\Services\Seo\SeoAuditRunner;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** SEO « Audit » : exécution à la demande (lecture seule, aucune donnée personnelle). Lecture `content.view` ; export CSV du dernier audit via le lien dédié. */
#[Layout('components.layouts.admin')]
class Audit extends Component
{
    /** @var list<array{severity: string, check: string, target: string, detail: string}> */
    public array $issues = [];

    public bool $ran = false;

    public function mount(): void
    {
        Gate::authorize('content.view');
    }

    public function hydrate(): void
    {
        Gate::authorize('content.view');
    }

    public function run(SeoAuditRunner $runner): void
    {
        Gate::authorize('content.view');
        $this->issues = $runner->run();
        $this->ran = true;
        activity('seo')->causedBy(auth()->user())->event('audit')->withProperties(['problemes' => count($this->issues)])->log('Audit SEO exécuté');
    }

    public function render(): View
    {
        return view('livewire.admin.seo.audit', ['byCheck' => collect($this->issues)->groupBy('check')->map->count()->sortDesc()])->title('Audit SEO');
    }
}
