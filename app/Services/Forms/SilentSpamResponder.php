<?php

declare(strict_types=1);

namespace App\Services\Forms;

use Closure;
use Illuminate\Http\Request;
use Spatie\Honeypot\SpamResponder\SpamResponder;
use Symfony\Component\HttpFoundation\Response;

/**
 * Réponse aux envois détectés comme automatiques (leurre rempli, envoi trop rapide) : « acceptation apparente »
 * (TP-FORM-06/07). Rien n'est enregistré et aucune trace n'est écrite (pas de journal, pas d'IP).
 */
class SilentSpamResponder implements SpamResponder
{
    public function respond(Request $request, Closure $next): Response
    {
        return redirect()->route('forms.received');
    }
}
