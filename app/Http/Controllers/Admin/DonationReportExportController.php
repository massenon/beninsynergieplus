<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Livewire\Admin\Donations\Index;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** DON-3 : export CSV du rapport de dons (`donations.export`), agrégats seulement : aucune coordonnée de donateur. Journalisé. */
class DonationReportExportController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        Gate::authorize('donations.export');
        $report = Index::reportData((string) $request->query('du'), (string) $request->query('au'));
        activity('export')->causedBy($request->user())->event('exported')->withProperties(['liste' => 'rapport_dons', 'lignes' => count($report['by_method']) + count($report['by_month']), 'filtres' => ['du' => $report['from'], 'au' => $report['to']]])->log('Export CSV');

        return response()->streamDownload(function () use ($report): void {
            $out = fopen('php://output', 'w');
            Csv::bom($out);
            Csv::put($out, ['Rapport des dons confirmés', $report['from'], $report['to']]);
            Csv::put($out, ['Total', $report['count'], $report['total']]);
            Csv::put($out, []);
            Csv::put($out, ['Mode', 'Dons', 'Montant (XOF)']);
            foreach ($report['by_method'] as $r) {
                Csv::put($out, [$r['label'], $r['n'], $r['total']]);
            }
            Csv::put($out, []);
            Csv::put($out, ['Mois', 'Dons', 'Montant (XOF)']);
            foreach ($report['by_month'] as $r) {
                Csv::put($out, [$r['month'], $r['n'], $r['total']]);
            }
            fclose($out);
        }, 'rapport-dons-besyp-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }
}
