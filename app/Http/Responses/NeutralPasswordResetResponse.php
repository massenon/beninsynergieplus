<?php

namespace App\Http\Responses;

use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;

/** Même réponse que la demande ait réussi, échoué (compte inconnu) ou été freinée. */
class NeutralPasswordResetResponse implements FailedPasswordResetLinkRequestResponse
{
    public function toResponse($request)
    {
        return $request->wantsJson()
            ? response()->json(['message' => trans('passwords.sent')], 200)
            : back()->with('status', Password::RESET_LINK_SENT);
    }
}
