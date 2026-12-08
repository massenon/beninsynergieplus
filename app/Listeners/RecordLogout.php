<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;

class RecordLogout
{
    public function handle(Logout $event): void
    {
        if ($event->user instanceof Model) {
            activity('security')->causedBy($event->user)->event('logout')->log('Déconnexion');
        }
    }
}
