<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Publication programmée (phase 7) : à planifier avec `* * * * * php artisan schedule:run` (cPanel : voir DEPLOIEMENT_CPANEL.md)
Schedule::command('besyp:publish-scheduled')->everyMinute()->withoutOverlapping();
