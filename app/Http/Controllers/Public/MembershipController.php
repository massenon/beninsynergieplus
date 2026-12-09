<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Actions\Forms\SubmitMembershipApplication;
use App\Http\Controllers\Concerns\RunsFormOnce;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\MembershipRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Envoi de l'assistant d'adhésion (page `/devenir-membre`, FR-FORM-ADH). */
class MembershipController extends Controller
{
    use RunsFormOnce;

    public function store(Request $request, MembershipRequest $form, SubmitMembershipApplication $action): RedirectResponse
    {
        return $this->once($request, function () use ($form, $action, $request): string {
            $application = $action->handle($form->validated(), $request->ip());

            return $this->thanksUrl('membership', $application->reference);
        });
    }
}
