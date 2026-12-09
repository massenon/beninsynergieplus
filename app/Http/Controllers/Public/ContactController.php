<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Actions\Forms\StoreContactMessage;
use App\Http\Controllers\Concerns\RunsFormOnce;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\ContactRequest;
use App\Services\Seo\SeoBuilder;
use App\Services\Site\ContentReader;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Page Contact (EC-06) : coordonnées et formulaire enregistré en base (FR-FORM-CONTACT, phase 6). */
class ContactController extends Controller
{
    use RunsFormOnce;

    public function __invoke(ContentReader $reader, SeoBuilder $seo): View
    {
        return view('public.contact', ['shared' => $reader->sharedSections(), 'seo' => $seo->contact()]);
    }

    public function store(Request $request, ContactRequest $form, StoreContactMessage $action): RedirectResponse
    {
        return $this->once($request, function () use ($form, $action, $request): string {
            $message = $action->handle($form->safe()->only(['name', 'email', 'phone', 'subject', 'message']), $request->ip());

            return $this->thanksUrl('contact', $message->reference);
        });
    }
}
