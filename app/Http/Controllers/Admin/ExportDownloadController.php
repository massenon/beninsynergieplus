<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Livewire\Admin\Inbox\Messages;
use App\Livewire\Admin\Legal\DataRequests;
use App\Livewire\Admin\Members\Applications;
use App\Livewire\Admin\Members\Index as MembersIndex;
use App\Livewire\Admin\Newsletter\Index as NewsletterIndex;
use App\Livewire\Admin\RelationList;
use App\Services\Admin\ExportTokens;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Téléchargement d'un export CSV (plan 8.9) : adresse signée de 10 minutes (middleware `signed`), jeton à usage unique, réservé à
 * l'utilisateur qui l'a demandé, permission revérifiée. Le journal garde qui, quand, combien de lignes et les FILTRES (jamais le texte
 * de recherche, qui peut être un e-mail). Noms et e-mails en clair seulement avec `members.view_pii`. Cellules neutralisées (Csv::cell).
 */
class ExportDownloadController extends Controller
{
    /** @var array<string, array{0: class-string<RelationList>, 1: string, 2: string}> clé => [liste, permission, préfixe de fichier] */
    public const KINDS = [
        'applications' => [Applications::class, 'applications.export', 'adhesions'],
        'members' => [MembersIndex::class, 'members.export', 'membres'],
        'messages' => [Messages::class, 'messages.reply', 'messages'],
        'subscribers' => [NewsletterIndex::class, 'newsletter.export', 'abonnes-confirmes'],
        'data_requests' => [DataRequests::class, 'privacy.manage', 'droits-des-personnes'],
    ];

    public function __invoke(Request $request, ExportTokens $tokens, string $token): StreamedResponse
    {
        $payload = preg_match('/^[A-Za-z0-9]{40}$/', $token) === 1 ? $tokens->consume($token) : null;
        abort_if($payload === null || $payload['user'] !== $request->user()->id || ! isset(self::KINDS[$payload['kind']]), 410, 'Ce lien d’export a expiré ou a déjà été utilisé.');
        [$list, $permission, $prefix] = self::KINDS[$payload['kind']];
        Gate::authorize($permission);
        $pii = Gate::allows('members.view_pii');
        $filters = array_map('strval', (array) ($payload['context']['filters'] ?? []));
        $query = $list::exportQuery($filters, (string) ($payload['context']['search'] ?? ''));
        $count = (clone $query)->count();

        activity('export')->causedBy($request->user())->event('exported')->withProperties(['liste' => $payload['kind'], 'lignes' => $count, 'filtres' => $filters, 'avec_donnees_personnelles' => $pii])->log('Export CSV');

        return response()->streamDownload(function () use ($query, $list, $pii): void {
            $out = fopen('php://output', 'w');
            Csv::bom($out);
            Csv::put($out, $list::exportHeaders());
            $query->chunkById(200, function ($rows) use ($out, $list, $pii): void {
                foreach ($rows as $row) {
                    Csv::put($out, $list::exportRow($row, $pii));
                }
            });
            fclose($out);
        }, $prefix.'-besyp-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }
}
