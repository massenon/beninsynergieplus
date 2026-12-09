<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Services\Forms\FormToken;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;

/** Exécute le traitement d'un formulaire UNE seule fois par jeton (double clic, envois simultanés) puis redirige vers le résultat (PRG). */
trait RunsFormOnce
{
    /** @param  Closure(): string  $callback  renvoie l'adresse de la page de résultat */
    protected function once(Request $request, Closure $callback): RedirectResponse
    {
        $nonce = (string) $request->attributes->get('form_nonce');

        return Cache::lock('form-lock:'.$nonce, 20)->block(10, function () use ($nonce, $callback): RedirectResponse {
            $url = FormToken::done($nonce) ?? tap($callback(), fn (string $u) => FormToken::complete($nonce, $u));

            return redirect($url);
        });
    }

    /** Page de remerciement signée (référence incluse), valable une heure : aucune session nécessaire. */
    protected function thanksUrl(string $form, string $reference): string
    {
        return URL::temporarySignedRoute('forms.thanks', now()->addHour(), ['form' => $form, 'ref' => $reference]);
    }
}
