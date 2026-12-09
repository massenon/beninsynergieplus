<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Seo\SeoAuditRunner;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Export CSV de l'audit SEO (`content.view`) : relance l'audit, sans aucune donnée personnelle. Journalisé. */
class SeoAuditExportController extends Controller
{
    public function __invoke(Request $request, SeoAuditRunner $runner): StreamedResponse
    {
        Gate::authorize('content.view');
        $issues = $runner->run();
        activity('export')->causedBy($request->user())->event('exported')->withProperties(['liste' => 'audit_seo', 'lignes' => count($issues)])->log('Export CSV');

        return response()->streamDownload(function () use ($issues): void {
            $out = fopen('php://output', 'w');
            Csv::bom($out);
            Csv::put($out, ['Gravité', 'Contrôle', 'Contenu', 'Détail']);
            foreach ($issues as $i) {
                Csv::put($out, [$i['severity'], $i['check'], $i['target'], $i['detail']]);
            }
            fclose($out);
        }, 'audit-seo-besyp-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }
}
