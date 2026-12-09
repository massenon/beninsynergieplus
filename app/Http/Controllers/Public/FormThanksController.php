<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Forms\FormGate;
use App\Services\Seo\SeoBuilder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Pages de résultat des formulaires : remerciement signé avec référence, et réponse générique (envois automatiques écartés en silence). */
class FormThanksController extends Controller
{
    private const MESSAGES = [
        'contact' => ['Message envoyé', 'Votre message est bien arrivé.'],
        'membership' => ['Demande d’adhésion enregistrée', 'Votre demande est enregistrée.'],
        'donation' => ['Merci pour votre don', 'Votre intention de don est enregistrée. Aucun paiement n’a été prélevé.'],
    ];

    public function thanks(Request $request, SeoBuilder $seo, string $form): View
    {
        abort_unless(isset(self::MESSAGES[$form]), 404);
        [$title, $text] = self::MESSAGES[$form];

        return view('public.forms.thanks', [
            'seo' => $seo->noindex($title.' | BESYP', $text, '/formulaire/'.$form.'/merci'),
            'title' => $title, 'text' => $text, 'reference' => (string) $request->query('ref'), 'form' => $form, 'days' => FormGate::replyDays(),
        ]);
    }

    public function received(SeoBuilder $seo): View
    {
        return view('public.forms.thanks', [
            'seo' => $seo->noindex('Message reçu | BESYP', 'Votre envoi a bien été reçu.', '/formulaire/recu'),
            'title' => 'Message reçu', 'text' => 'Votre envoi a bien été reçu. Merci.', 'reference' => '', 'form' => 'received', 'days' => FormGate::replyDays(),
        ]);
    }
}
