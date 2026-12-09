<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Site\ContentReader;
use Illuminate\Contracts\View\View;

/**
 * Pages de contenu : accueil, pages de sections (`pages`), documents légaux, anciennes adresses (301).
 * L'adresse `/{slug}` est une décision provisoire (ADR-21) : elle ne dépend que de `pages.slug` / `legal_documents.slug`.
 */
class PageController extends Controller
{
    public function home(ContentReader $reader): View
    {
        return $this->render($reader, '');
    }

    public function show(ContentReader $reader, string $slug): View
    {
        return $this->render($reader, $slug);
    }

    private function render(ContentReader $reader, string $slug): View
    {
        if ($page = $reader->page($slug)) {
            return view('public.page', ['page' => $page]);
        }
        if ($slug !== '' && ($doc = $reader->legal($slug))) {
            return view('public.legal', ['doc' => $doc]);
        }
        abort(404);
    }
}
