<?php

declare(strict_types=1);

namespace App\Services\Forms;

use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\NewsletterController;
use App\Http\Controllers\Public\PageController;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

/** Nouveau rendu de la page d'un formulaire après une erreur (statut 422), sans session ni redirection (ADR-46). */
final class FormRerender
{
    public function response(string $form): Response
    {
        $view = match ($form) {
            'membership' => app()->call([app(PageController::class), 'show'], ['slug' => 'devenir-membre']),
            'donation' => app()->call([app(PageController::class), 'show'], ['slug' => 'faire-un-don']),
            'contact' => app()->call(app(ContactController::class)),
            default => app()->call([app(NewsletterController::class), 'show']),
        };
        assert($view instanceof View);

        return response($view->render(), 422);
    }
}
