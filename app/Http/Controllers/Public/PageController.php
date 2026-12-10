<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Legal\LegalBody;
use App\Services\Seo\SeoBuilder;
use App\Services\Site\ContentReader;
use App\Services\Site\HtmlRewriter;
use Illuminate\Contracts\View\View;

/**
 * Pages de contenu : accueil, pages de sections (`pages`), documents légaux, anciennes adresses (301).
 * L'adresse `/{slug}` est une décision provisoire (ADR-21) : elle ne dépend que de `pages.slug` / `legal_documents.slug`.
 */
class PageController extends Controller
{
    public function home(ContentReader $reader, SeoBuilder $seo): View
    {
        return $this->render($reader, $seo, '');
    }

    public function show(ContentReader $reader, SeoBuilder $seo, string $slug): View
    {
        return $this->render($reader, $seo, $slug);
    }

    private function render(ContentReader $reader, SeoBuilder $seo, string $slug): View
    {
        if ($page = $reader->page($slug)) {
            return view('public.page', ['page' => $page, 'seo' => $seo->page($page)]);
        }
        if ($slug !== '' && ($doc = $reader->legal($slug))) {
            [$data, $trail] = $seo->legal($doc, $slug);
            // Le tableau de cookies est régénéré après l'adaptation du HTML : mêmes corrections de validité (en-têtes de colonne)
            $doc['body'] = HtmlRewriter::validMarkup(LegalBody::render($doc['body'], $doc['key']));

            return view('public.legal', ['doc' => $doc, 'seo' => $data, 'trail' => $trail]);
        }
        abort(404);
    }
}
