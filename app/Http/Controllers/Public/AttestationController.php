<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\DonationCertificate;
use App\Services\Seo\SeoBuilder;
use Illuminate\Contracts\View\View;

/** Vérification publique d'une attestation par son code : valide/annulée, montant et date SEULEMENT (aucune donnée personnelle). */
class AttestationController extends Controller
{
    public function __invoke(SeoBuilder $seo, string $code): View
    {
        $certificate = DonationCertificate::query()->with('donation')->where('verification_code', strtolower($code))->first();

        return view('public.forms.attestation', [
            'seo' => $seo->noindex('Vérification d’attestation | BESYP', '', '/dons/attestation/'.strtolower($code)),
            'certificate' => $certificate,
        ]);
    }
}
