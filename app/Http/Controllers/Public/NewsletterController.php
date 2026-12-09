<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Actions\Forms\ConfirmNewsletterSubscription;
use App\Actions\Forms\SubscribeToNewsletter;
use App\Actions\Forms\UnsubscribeFromNewsletter;
use App\Http\Controllers\Concerns\RunsFormOnce;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\NewsletterRequest;
use App\Services\Seo\SeoBuilder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Lettre d'information : inscription, confirmation par lien signé (double opt-in), désinscription (plan 6.5). */
class NewsletterController extends Controller
{
    use RunsFormOnce;

    /** Page de repli du formulaire du pied de page (sans JavaScript, ou après une erreur de saisie). */
    public function show(SeoBuilder $seo): View
    {
        return view('public.forms.newsletter', ['seo' => $seo->noindex('Recevoir les informations de BESYP', 'Inscription aux informations de BESYP.', '/newsletter')]);
    }

    public function store(Request $request, NewsletterRequest $form, SubscribeToNewsletter $action): RedirectResponse
    {
        return $this->once($request, function () use ($form, $action, $request): string {
            $action->handle((string) $form->validated('email'), 'footer', $request->ip());

            return route('newsletter.thanks');
        });
    }

    /** Réponse identique pour toute adresse (pas d'énumération). */
    public function thanks(SeoBuilder $seo): View
    {
        return view('public.forms.newsletter-result', [
            'seo' => $seo->noindex('Vérifiez votre messagerie | BESYP', 'Inscription aux informations de BESYP.', '/newsletter/merci'),
            'title' => 'Vérifiez votre messagerie',
            'text' => 'Si cette adresse est valide, vous recevrez un e-mail de confirmation. Cliquez sur le lien qu’il contient pour terminer l’inscription (il est valable 48 heures). Sans confirmation, vous ne recevrez rien.',
        ]);
    }

    public function confirm(Request $request, SeoBuilder $seo, ConfirmNewsletterSubscription $action, int $subscriber): View
    {
        $ok = $action->handle($subscriber, (string) $request->query('token'), $request->ip()) === ConfirmNewsletterSubscription::CONFIRMED;

        return view('public.forms.newsletter-result', [
            'seo' => $seo->noindex('Inscription aux informations | BESYP', '', '/newsletter/confirmation'),
            'title' => $ok ? 'Inscription confirmée' : 'Lien invalide ou expiré',
            'text' => $ok
                ? 'Merci : vous recevrez désormais les informations de BESYP. Chaque message contient un lien pour vous désinscrire à tout moment.'
                : 'Ce lien a expiré ou a déjà été utilisé. Si vous souhaitez recevoir nos informations, inscrivez-vous de nouveau avec le formulaire du pied de page.',
        ]);
    }

    public function unsubscribeForm(SeoBuilder $seo, int $subscriber): View
    {
        return view('public.forms.unsubscribe', ['seo' => $seo->noindex('Se désinscrire | BESYP', '', '/newsletter/desinscription'), 'subscriber' => $subscriber]);
    }

    public function unsubscribe(SeoBuilder $seo, UnsubscribeFromNewsletter $action, int $subscriber): View
    {
        $action->handle($subscriber);

        return view('public.forms.newsletter-result', [
            'seo' => $seo->noindex('Désinscription | BESYP', '', '/newsletter/desinscription'),
            'title' => 'Vous êtes désinscrit·e',
            'text' => 'Vous ne recevrez plus les informations de BESYP à cette adresse. Vous pouvez vous réinscrire à tout moment avec le formulaire du pied de page.',
        ]);
    }
}
