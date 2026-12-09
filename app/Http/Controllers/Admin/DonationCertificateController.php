<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DonationCertificate;
use App\Models\Setting;
use App\Services\Donations\CertificateService;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/** Attestation de don en PDF (non fiscale, brouillon de PROPOSITION_RECU_DON.md à valider). Droit `donations.confirm`. */
class DonationCertificateController extends Controller
{
    public function __invoke(DonationCertificate $certificate): Response
    {
        Gate::authorize('donations.confirm');
        abort_if($certificate->voided_at !== null, 410);
        $donation = $certificate->donation()->with('fund')->firstOrFail();

        $placeholder = fn (string $key) => (string) (Setting::get($key) ?: '[À COMPLÉTER]');
        $html = view('pdf.donation-certificate', [
            'certificate' => $certificate, 'donation' => $donation,
            'words' => CertificateService::amountInWords((int) $donation->amount),
            'legalForm' => $placeholder('legal.association_registration'), 'representative' => $placeholder('legal.representative'),
            'signatory' => $placeholder('legal.signatory'),
            'verifyUrl' => route('donations.attestation', $certificate->verification_code),
        ])->render();

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();

        return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="'.$certificate->number.'.pdf"', 'Cache-Control' => 'no-store']);
    }
}
