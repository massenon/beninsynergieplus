<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Seo\AltReview;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Export CSV de relecture des textes alternatifs proposés (droit `media.view`). Aucune donnée personnelle. */
class MediaAltExportController extends Controller
{
    public function __invoke(AltReview $review): StreamedResponse
    {
        Gate::authorize('media.view');
        $rows = $review->csvRows();

        return response()->streamDownload(function () use ($rows): void {
            $h = fopen('php://output', 'w');
            fwrite($h, "\xEF\xBB\xBF");
            foreach ($rows as $row) {
                // Neutralise l'injection de formule dans un tableur (cellule commençant par = + - @)
                fputcsv($h, array_map(fn (string $c): string => preg_match('~^[=+\-@\t\r]~', $c) === 1 ? "'".$c : $c, $row), ';');
            }
            fclose($h);
        }, 'besyp-textes-alternatifs.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
