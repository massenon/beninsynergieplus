<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    /** Tableau de bord minimal de la phase 0 : le contenu des modules arrive aux phases 7 et 8. */
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'stats' => [
                'members' => (int) Setting::get('stats.members_count'),
                'associations' => (int) Setting::get('stats.associations_count'),
                'years' => Setting::yearsOfExistence(),
                'partners' => (int) Setting::get('stats.partners_count'),
            ],
        ]);
    }
}
