<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\Content\ContentKpis;
use Illuminate\Contracts\View\View;
use Spatie\Activitylog\Models\Activity;

class DashboardController extends Controller
{
    /** Tableau de bord : chiffres du site, contenus et qualité (phase 7) ; les files de travail (dons, adhésions, messages) arrivent en phase 8. */
    public function __invoke(ContentKpis $kpis): View
    {
        $user = auth()->user();

        return view('admin.dashboard', [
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
