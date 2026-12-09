<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Concerns\RunsFormOnce;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\DonationRequest;
use App\Services\Donations\DonationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Envoi du formulaire de don en XOF (page `/faire-un-don`, FR-FORM-DON). */
class DonationController extends Controller
{
    use RunsFormOnce;

    public function store(Request $request, DonationRequest $form, DonationService $service): RedirectResponse
    {
        return $this->once($request, function () use ($form, $service, $request): string {
            $data = $form->safe()->only(['first_name', 'last_name', 'email', 'payment_method', 'how_heard']) + ['amount' => (int) $form->amount()];
            [$donation, $redirect] = $service->record($data, $form->fund(), $request->ip());

            return $redirect ?? $this->thanksUrl('donation', $donation->reference);
        });
    }
}
