<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /** Accueil provisoire (phase 0) : les chiffres viennent des réglages éditables. */
    public function __invoke(): View
    {
        return view('public.home', [
            'stats' => [
                'members' => (int) Setting::get('stats.members_count'),
                'associations' => (int) Setting::get('stats.associations_count'),
                'years' => Setting::yearsOfExistence(),
                'partners' => (int) Setting::get('stats.partners_count'),
            ],
        ]);
    }
}
