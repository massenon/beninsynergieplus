<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class PingController extends Controller
{
    /** « Rester connecté » : la simple requête (hors X-Poll) prolonge l'activité de session (SessionPolicy). */
    public function __invoke(): Response
    {
        return response()->noContent();
    }
}
