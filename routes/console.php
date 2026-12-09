<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Publication programmée (phase 7) : à planifier avec `* * * * * php artisan schedule:run` (cPanel : voir DEPLOIEMENT_CPANEL.md)
Schedule::command('besyp:publish-scheduled')->everyMinute()->withoutOverlapping();

// Phase 8 : conformité et échéances (cPanel : le même `schedule:run` chaque minute suffit)
Schedule::command('besyp:purge-expired')->dailyAt('03:15')->withoutOverlapping();
Schedule::command('besyp:notify-deadlines')->dailyAt('07:30')->withoutOverlapping();
Schedule::command('besyp:privacy-report')->monthlyOn(1, '07:45')->withoutOverlapping();

// Battement du planificateur (écran « Santé » : dernière exécution)
Schedule::call(fn () => Cache::forever('scheduler.last_run', now()->timestamp))->everyMinute()->name('scheduler-heartbeat');
