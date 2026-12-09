<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\DonationStatus;
use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Support\Mask;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Export CSV des dons (`donations.export`) : noms et e-mails en clair seulement avec `members.view_pii` ; cellules neutralisées contre l'injection de formules. */
class DonationExportController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        Gate::authorize('donations.export');
        $pii = Gate::allows('members.view_pii');
        $status = DonationStatus::tryFrom((string) $request->query('statut'));

        $query = Donation::query()->with('fund')
            ->when($status, fn ($q) => $q->where('status', $status->value))
            ->when($request->filled('fonds'), fn ($q) => $q->where('donation_fund_id', (int) $request->query('fonds')))
            ->orderBy('id');

        activity('donations')->causedBy($request->user())->event('exported')->withProperties(['statut' => $status?->value, 'avec_donnees_personnelles' => $pii])->log('Export des dons');

        return response()->streamDownload(function () use ($query, $pii): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Référence', 'Date', 'Prénom', 'Nom', 'E-mail', 'Montant (XOF)', 'Mode', 'Fonds', 'Statut', 'Passerelle', 'Confirmé le', 'Rapproché le'], ';');
            $query->chunkById(200, function ($rows) use ($out, $pii): void {
                foreach ($rows as $d) {
                    fputcsv($out, array_map([self::class, 'cell'], [
                        $d->reference, $d->created_at->format('Y-m-d H:i'),
                        $pii ? $d->first_name : mb_substr((string) $d->first_name, 0, 1).'•••', $pii ? $d->last_name : mb_substr((string) $d->last_name, 0, 1).'•••',
                        $pii ? $d->email : Mask::email($d->email),
                        (string) $d->amount, $d->payment_method ? $d->payment_method->label() : '', $d->fund ? $d->fund->name : '', $d->status->label(), $d->gateway->label(),
                        $d->confirmed_at?->format('Y-m-d H:i') ?? '', $d->reconciled_at?->format('Y-m-d H:i') ?? '',
                    ]), ';');
                }
            });
            fclose($out);
        }, 'dons-besyp-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    /** Neutralise une cellule qui commencerait par un caractère de formule. */
    public static function cell(?string $value): string
    {
        $value = (string) $value;

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }
}
