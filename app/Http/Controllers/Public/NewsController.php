<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Services\Site\ContentReader;
use App\Support\Figures;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;

/** Actualités (EC-06) : articles publiés (D-11) et affiches. */
class NewsController extends Controller
{
    public function index(ContentReader $reader): View
    {
        return view('public.news', ['articles' => $reader->articles(), 'posters' => $reader->posters()]);
    }

    public function show(ContentReader $reader, string $slug): View
    {
        $article = Article::query()->published()->with(['cover', 'category'])->where('slug', $slug)->first();
        abort_if($article === null, 404);

        return view('public.article', [
            'article' => $article,
            'cover' => $reader->image($article->cover_media_id),
            'body' => $reader->rewriter()->rewrite(Str::markdown((string) Figures::inject((string) $article->body), ['html_input' => 'strip', 'allow_unsafe_links' => false])),
            'shared' => $reader->sharedSections(),
        ]);
    }
}
