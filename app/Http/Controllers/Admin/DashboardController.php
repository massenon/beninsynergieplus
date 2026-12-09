<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\Content\ContentKpis;
use App\Services\Content\DashboardData;
use Illuminate\Contracts\View\View;
use Spatie\Activitylog\Models\Activity;

class DashboardController extends Controller
{
    /** Tableau de bord (phases 7 et 8) : KPI de la relation, file à traiter, courbe hebdomadaire, échéances, santé, contenus et qualité. */
    public function __invoke(ContentKpis $kpis, DashboardData $data): View
    {
        $user = auth()->user();

        return view('admin.dashboard', [
            'kpis' => $data->kpis($user), 'queue' => $data->queue($user), 'weekly' => $data->weekly($user), 'deadlines' => $data->deadlines($user), 'health' => $data->health($user),
            'singleSuperAdmin' => $user->can('users.view') && $data->superAdminCount() < 2,
            'counts' => $user->can('content.view') ? $kpis->counts() : null,
            'quality' => $user->can('content.view') ? $kpis->quality() : null,
            'unpublished' => $user->can('content.view') ? $kpis->unpublished() : [],
            'recent' => $user->can('activity.view') ? Activity::query()->latest('id')->limit(8)->get() : collect(),
            'stats' => [
                'members' => (int) Setting::get('stats.members_count'),
                'associations' => (int) Setting::get('stats.associations_count'),
                'years' => Setting::yearsOfExistence(),
                'partners' => (int) Setting::get('stats.partners_count'),
            ],
        ]);
    }
}
