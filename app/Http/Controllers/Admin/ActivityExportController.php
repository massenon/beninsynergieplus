<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Content\ActivityQuery;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Export CSV du journal (permission `activity.export`, journalisé). Cellules neutralisées contre l'injection de formules ; sans valeurs de champs. */
class ActivityExportController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        $filters = $request->only(['log', 'event', 'from', 'to', 'q']);
        activity('security')->causedBy($request->user())->event('exported')->withProperties(['filtres' => array_keys(array_filter($filters))])->log('Journal d’activité exporté');

        return response()->streamDownload(function () use ($filters): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Date', 'Journal', 'Événement', 'Action', 'Élément', 'Utilisateur', 'Champs modifiés'], ';');
            ActivityQuery::build($filters)->limit(20000)->chunk(500, function ($rows) use ($out): void {
                foreach ($rows as $a) {
                    fputcsv($out, array_map([self::class, 'safe'], [
                        $a->created_at?->timezone(config('app.timezone'))->format('Y-m-d H:i:s'), (string) $a->log_name, (string) $a->event, (string) $a->description,
                        ActivityQuery::subject($a), $a->causer?->name ?? 'système', implode(', ', ActivityQuery::fields($a)),
                    ]), ';');
                }
            });
            fclose($out);
        }, 'journal-activite-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public static function safe(?string $v): string
    {
        $v = (string) $v;

        return $v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$v : $v;
    }
}
