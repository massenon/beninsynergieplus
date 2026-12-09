<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Forms\FormGate;
use App\Services\Forms\FormRerender;
use App\Services\Forms\FormState;
use App\Services\Forms\FormToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\MessageBag;
use Symfony\Component\HttpFoundation\Response;

/**
 * Garde commune des envois de formulaires publics (`form:<clé>`) : interrupteur général, jeton signé (ADR-46),
 * envoi déjà traité (double clic, rechargement : même résultat, aucune seconde fiche).
 */
class EnsureFormSubmission
{
    public function handle(Request $request, Closure $next, string $form): Response
    {
        if (! FormGate::enabled()) {
            return response()->view('public.forms.disabled', ['form' => $form], 503);
        }

        [$status, $nonce] = FormToken::inspect((string) $request->input('_form_token'), $form);
        if ($status === FormToken::VALID && $nonce !== null && ($url = FormToken::done($nonce)) !== null) {
            return redirect($url);
        }
        if ($status !== FormToken::VALID) {
            $message = $status === FormToken::EXPIRED
                ? 'Le formulaire est resté ouvert trop longtemps. Vérifiez votre saisie, elle est conservée, puis envoyez-le de nouveau.'
                : 'Le formulaire n’est plus valide. Votre saisie est conservée : envoyez-le de nouveau.';
            app(FormState::class)->fill($form, new MessageBag(['form' => [$message]]), $request->all());

            return app(FormRerender::class)->response($form);
        }
        $request->attributes->set('form_nonce', $nonce);

        return $next($request);
    }
}
