<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Activity;

use App\Services\Content\ActivityQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity;

/** Journal d'activité (plan 7.8, TP-ADM-10) : lecture et filtres ; l'export CSV est réservé à `activity.export`. Aucune valeur de champ n'est affichée. */
#[Layout('components.layouts.admin', ['title' => 'Journal d’activité'])]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'journal')]
    public string $log = '';

    #[Url(as: 'evenement')]
    public string $event = '';

    #[Url(as: 'du')]
    public string $from = '';

    #[Url(as: 'au')]
    public string $to = '';

    #[Url(as: 'q')]
    public string $q = '';

    public function mount(): void
    {
        Gate::authorize('activity.view');
    }

    public function updated(string $name): void
    {
        $this->resetPage();
    }

    public function reset_(): void
    {
        $this->reset(['log', 'event', 'from', 'to', 'q']);
        $this->resetPage();
    }

    /** @return array<string, string> */
    private function filters(): array
    {
        return ['log' => $this->log, 'event' => $this->event, 'from' => $this->from, 'to' => $this->to, 'q' => $this->q];
    }

    public function render(): View
    {
        return view('livewire.admin.activity.index', [
            'rows' => ActivityQuery::build($this->filters())->paginate(25),
            'logs' => Activity::query()->distinct()->orderBy('log_name')->pluck('log_name')->filter()->values(),
            'events' => Activity::query()->distinct()->orderBy('event')->pluck('event')->filter()->values(),
            'canExport' => Gate::allows('activity.export'),
            'exportQuery' => array_filter($this->filters()),
        ]);
    }
}
