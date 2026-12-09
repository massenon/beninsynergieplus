<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Platform;

use App\Livewire\Concerns\WithToasts;
use App\Services\Site\ContentReader;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * DASH-2 « Santé et maintenance » (super-administrateur, `platform.health`) : système (versions, extensions, mémoire, disque), tâches (file,
 * échecs avec relance, battement du planificateur) et caches (contenu, sitemap, vues). Rien d'affiché ne contient de donnée personnelle.
 * Non fait : sauvegardes (dépendent de l'hébergeur) et mode maintenance (voir docs/PLAN_IMPLEMENTATION.md).
 */
#[Layout('components.layouts.admin')]
class Health extends Component
{
    use WithToasts;

    #[Url(as: 'onglet')]
    public string $tab = 'systeme';

    public function mount(): void
    {
        Gate::authorize('platform.health');
        $this->tab = in_array($this->tab, ['systeme', 'taches', 'caches'], true) ? $this->tab : 'systeme';
    }

    public function hydrate(): void
    {
        Gate::authorize('platform.health');
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['systeme', 'taches', 'caches'], true) ? $tab : 'systeme';
    }

    public function retry(string $uuid): void
    {
        Gate::authorize('platform.health');
        if (Schema::hasTable('failed_jobs') && DB::table('failed_jobs')->where('uuid', $uuid)->exists()) {
            Artisan::call('queue:retry', ['id' => [$uuid]]);
            activity('platform')->causedBy(auth()->user())->event('job_retried')->log('Tâche échouée relancée');
            $this->success('Tâche remise en file');
        }
    }

    public function forgetFailed(string $uuid): void
    {
        Gate::authorize('platform.health');
        DB::table('failed_jobs')->where('uuid', $uuid)->delete();
        $this->success('Tâche échouée supprimée');
    }

    public function clearCache(string $which): void
    {
        Gate::authorize('platform.health');
        match ($which) {
            'content', 'sitemap' => ContentReader::flush(),
            'views' => Artisan::call('view:clear'),
            default => null,
        };
        if (in_array($which, ['content', 'sitemap', 'views'], true)) {
            activity('platform')->causedBy(auth()->user())->event('cache_cleared')->withProperties(['cache' => $which])->log('Cache vidé');
            $this->success('Cache vidé');
        }
    }

    /** @return array<string, mixed> */
    private function system(): array
    {
        $free = @disk_free_space(base_path());
        $total = @disk_total_space(base_path());
        $required = ['pdo_mysql', 'mbstring', 'openssl', 'gd', 'fileinfo', 'intl', 'curl', 'zip', 'dom'];

        return [
            'php' => PHP_VERSION, 'laravel' => app()->version(), 'env' => app()->environment(), 'debug' => (bool) config('app.debug'), 'version' => config('besyp.version', '0.1.0'),
            'memory' => ini_get('memory_limit'), 'free' => $free === false ? null : round($free / 1073741824, 1), 'total' => $total === false ? null : round($total / 1073741824, 1),
            'extensions' => collect($required)->mapWithKeys(fn (string $e): array => [$e => extension_loaded($e)])->all(),
            'opcache' => (bool) ini_get('opcache.enable'),
        ];
    }

    public function render(): View
    {
        $heartbeat = (int) Cache::get('scheduler.last_run', 0);
        $failed = $this->tab === 'taches' && Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->orderByDesc('id')->limit(20)->get(['uuid', 'queue', 'failed_at', 'exception']) : collect();

        return view('livewire.admin.platform.health', [
            'system' => $this->tab === 'systeme' ? $this->system() : [],
            'queue' => $this->tab === 'taches' ? ['pending' => Schema::hasTable('jobs') ? DB::table('jobs')->count() : 0, 'failed' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0, 'driver' => (string) config('queue.default')] : [],
            'failedJobs' => $failed->map(fn ($j): array => ['uuid' => $j->uuid, 'queue' => $j->queue, 'failed_at' => $j->failed_at, 'error' => Str::limit((string) strtok((string) $j->exception, "\n"), 160)]),
            'heartbeat' => $heartbeat > 0 ? Carbon::createFromTimestamp($heartbeat)->timezone(config('app.timezone')) : null,
        ])->title('Santé et maintenance');
    }
}
