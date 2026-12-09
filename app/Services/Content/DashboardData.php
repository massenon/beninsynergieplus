<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\DataRequestStatus;
use App\Models\ContactMessage;
use App\Models\DataRequest;
use App\Models\Donation;
use App\Models\MembershipApplication;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Services\Privacy\PurgeExpired;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

/**
 * Tableau de bord de la relation (FRS DASH-1, plan 8.7). Agrégats uniquement : AUCUNE donnée personnelle (DASH-AC-03), chaque carte
 * ouvre la liste filtrée qui donne le même nombre (DASH-AC-01) et n'apparaît qu'avec la permission du module. Cache de 5 minutes (DASH-AC-02).
 */
final class DashboardData
{
    public const TTL = 300;

    /** @return array<string, array<string, mixed>> KPI par clé (selon les permissions de l'utilisateur) */
    public function kpis(User $user): array
    {
        $out = [];
        if ($user->can('applications.view')) {
            $month = $this->cached('applications.month', fn (): array => [
                'now' => MembershipApplication::query()->where('submitted_at', '>=', now()->startOfMonth())->count(),
                'previous' => MembershipApplication::query()->whereBetween('submitted_at', [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()])->count(),
            ]);
            $out['applications_month'] = ['label' => 'Nouvelles adhésions ce mois', 'value' => $month['now'], 'hint' => $this->variation($month['now'], $month['previous']), 'url' => route('admin.applications.index', ['f' => ['from' => now()->startOfMonth()->toDateString()]])];
            $out['applications_open'] = ['label' => 'Demandes à traiter', 'value' => $this->cached('applications.open', fn (): int => MembershipApplication::query()->whereIn('status', ['new', 'in_review'])->count()), 'hint' => '', 'url' => route('admin.applications.index', ['f' => ['status' => 'new']])];
        }
        if ($user->can('donations.view')) {
            $d = $this->cached('donations.month', fn (): array => ['n' => Donation::query()->where('created_at', '>=', now()->startOfMonth())->count(), 'sum' => (int) Donation::query()->where('created_at', '>=', now()->startOfMonth())->whereNotIn('status', ['failed', 'voided'])->sum('amount')]);
            $out['donations_month'] = ['label' => 'Intentions de don ce mois', 'value' => $d['n'], 'hint' => $user->can('dashboard.kpi_finance') ? number_format($d['sum'], 0, ',', "\u{202F}").' XOF déclarés' : '', 'url' => route('admin.donations.index')];
        }
        if ($user->can('messages.view')) {
            $out['messages_new'] = ['label' => 'Messages non lus', 'value' => $this->cached('messages.new', fn (): int => ContactMessage::query()->where('status', 'new')->count()), 'hint' => '', 'url' => route('admin.messages.index', ['f' => ['status' => 'new']])];
        }
        if ($user->can('newsletter.view')) {
            $out['subscribers'] = ['label' => 'Inscrits confirmés à la lettre', 'value' => $this->cached('subscribers.confirmed', fn (): int => NewsletterSubscriber::query()->where('status', 'confirmed')->count()), 'hint' => '', 'url' => route('admin.subscribers.index', ['f' => ['status' => 'confirmed']])];
        }
        if ($user->can('users.view')) {
            $out['no_2fa'] = ['label' => 'Comptes sans double authentification', 'value' => $this->cached('users.no2fa', fn (): int => User::query()->whereNotNull('email_verified_at')->whereNull('two_factor_confirmed_at')->whereHas('roles', fn ($q) => $q->whereIn('name', (array) config('besyp.admin_roles')))->count()), 'hint' => 'Doit rester à 0', 'url' => route('admin.users.index')];
        }

        return $out;
    }

    private function variation(int $now, int $previous): string
    {
        if ($previous === 0) {
            return $now === 0 ? 'Stable' : 'Mois précédent : aucune';
        }
        $pct = (int) round((($now - $previous) / $previous) * 100);

        return ($pct >= 0 ? '+' : '').$pct.' % par rapport au mois précédent';
    }

    /**
     * Les 10 plus anciennes demandes ouvertes (référence, type, âge) : sans nom ni e-mail. Une ligne par type autorisé.
     *
     * @return list<array{type: string, reference: string, days: int, late: bool, url: string}>
     */
    public function queue(User $user): array
    {
        $rows = [];
        $take = function (string $type, $query, string $at, \Closure $url) use (&$rows): void {
            foreach ($query->orderBy($at)->limit(10)->get(['id', 'reference', $at]) as $m) {
                $days = (int) Carbon::parse($m->{$at})->diffInDays(now());
                $rows[] = ['type' => $type, 'reference' => (string) $m->reference, 'days' => $days, 'late' => $days > 5, 'url' => $url($m), 'at' => Carbon::parse($m->{$at})->timestamp];
            }
        };
        if ($user->can('applications.view')) {
            $take('Adhésion', MembershipApplication::query()->whereIn('status', ['new', 'in_review']), 'submitted_at', fn ($m) => route('admin.applications.show', $m));
        }
        if ($user->can('donations.view')) {
            $take('Don', Donation::query()->where('status', 'pending'), 'created_at', fn ($m) => route('admin.donations.show', $m));
        }
        if ($user->can('messages.view')) {
            $take('Message', ContactMessage::query()->whereIn('status', ['new', 'read']), 'created_at', fn ($m) => route('admin.messages.show', $m));
        }
        usort($rows, fn (array $a, array $b): int => $a['at'] <=> $b['at']);

        return array_map(fn (array $r): array => Arr::except($r, 'at'), array_slice($rows, 0, 10));
    }

    /**
     * Demandes reçues par semaine sur 12 semaines (adhésions, dons, messages selon les permissions) : tableau + résumé textuel.
     *
     * @return array{weeks: list<array{label: string, total: int}>, summary: string}|null
     */
    public function weekly(User $user): ?array
    {
        $models = array_filter([
            $user->can('applications.view') ? ['membership_applications', 'submitted_at'] : null,
            $user->can('donations.view') ? ['donations', 'created_at'] : null,
            $user->can('messages.view') ? ['contact_messages', 'created_at'] : null,
        ]);
        if ($models === []) {
            return null;
        }
        $key = 'weekly.'.implode('.', array_column($models, 0));
        $counts = $this->cached($key, function () use ($models): array {
            $start = now()->startOfWeek()->subWeeks(11);
            $weeks = [];
            for ($i = 0; $i < 12; $i++) {
                $weeks[$start->copy()->addWeeks($i)->toDateString()] = 0;
            }
            foreach ($models as [$table, $column]) {
                foreach (DB::table($table)->where($column, '>=', $start)->pluck($column) as $date) {
                    $w = Carbon::parse($date)->startOfWeek()->toDateString();
                    if (isset($weeks[$w])) {
                        $weeks[$w]++;
                    }
                }
            }

            return $weeks;
        });
        $weeks = [];
        foreach ($counts as $date => $total) {
            $weeks[] = ['label' => 'Semaine du '.Carbon::parse($date)->format('d/m'), 'total' => (int) $total];
        }
        $sum = array_sum($counts);
        $max = max($counts);
        $summary = $sum === 0 ? 'Aucune demande reçue sur les 12 dernières semaines.' : "{$sum} demande(s) sur 12 semaines, jusqu'à {$max} par semaine.";

        return ['weeks' => $weeks, 'summary' => $summary];
    }

    /** @return array{rights_due: int, rights_late: int, purge_due: int, purge_upcoming: int}|null */
    public function deadlines(User $user): ?array
    {
        if (! $user->can('privacy.view')) {
            return null;
        }
        $open = fn () => DataRequest::query()->where('status', '!=', DataRequestStatus::Closed->value);
        $overview = app(PurgeExpired::class)->overview(30);

        return [
            'rights_due' => $open()->whereDate('due_at', '>=', now()->toDateString())->whereDate('due_at', '<=', now()->addDays(30)->toDateString())->count(),
            'rights_late' => $open()->whereDate('due_at', '<', now()->toDateString())->count(),
            'purge_due' => array_sum(array_column($overview, 'due')), 'purge_upcoming' => array_sum(array_column($overview, 'upcoming')),
        ];
    }

    /** @return array{queue_pending: int, queue_failed: int, heartbeat: ?Carbon, version: string, free_gb: ?float}|null */
    public function health(User $user): ?array
    {
        if (! Gate::forUser($user)->allows('platform.health')) {
            return null;
        }
        $beat = (int) Cache::get('scheduler.last_run', 0);
        $free = @disk_free_space(base_path());

        return [
            'queue_pending' => Schema::hasTable('jobs') ? DB::table('jobs')->count() : 0, 'queue_failed' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0,
            'heartbeat' => $beat > 0 ? Carbon::createFromTimestamp($beat)->timezone(config('app.timezone')) : null, 'version' => (string) config('besyp.version', '0.1.0'),
            'free_gb' => $free === false ? null : round($free / 1073741824, 1),
        ];
    }

    /** Super-administrateurs actifs : moins de 2 est une alerte (FRS USR-1, décision Q-13). */
    public function superAdminCount(): int
    {
        return $this->cached('users.superadmins', fn (): int => User::role('super-admin')->where('is_active', true)->count());
    }

    /** @param  \Closure(): mixed  $resolver */
    private function cached(string $key, \Closure $resolver): mixed
    {
        return Cache::remember('dashboard.v1.'.$key, self::TTL, $resolver);
    }
}
