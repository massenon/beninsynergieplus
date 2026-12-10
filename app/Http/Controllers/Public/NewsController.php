<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Services\Seo\SeoBuilder;
use App\Services\Site\ContentReader;
use App\Support\Figures;
use App\Support\Html\HtmlSanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;

/** Actualités (EC-06) : articles publiés (D-11) et affiches. */
class NewsController extends Controller
{
    public function index(ContentReader $reader, SeoBuilder $seo): View
    {
        return view('public.news', ['articles' => $reader->articles(), 'posters' => $reader->posters(), 'seo' => $seo->news()]);
    }

    public function show(ContentReader $reader, SeoBuilder $seo, string $slug): View
    {
        $article = Article::query()->published()->with(['cover', 'category'])->where('slug', $slug)->first();
        abort_if($article === null, 404);

        [$data, $trail] = $seo->article($article);

        return view('public.article', [
            'article' => $article,
            'seo' => $data,
            'trail' => $trail,
            'cover' => $reader->image($article->cover_media_id),
            // Rendu du corps (Markdown, assainissement, réécriture) mis en cache : la clé porte la date de modification de l'article
            'body' => $reader->cached('article.body.'.$article->id.'.'.$article->updated_at?->getTimestamp(), fn (): string => $reader->rewriter()->rewrite(self::bodyHtml((string) Figures::inject((string) $article->body)))),
            'shared' => $reader->sharedSections(),
        ]);
    }

    /**
     * Corps d'article : les articles importés sont en Markdown ; ceux enregistrés par l'éditeur de texte riche sont en HTML
     * (assaini à l'enregistrement ET ici, à la lecture). Le format est reconnu à la présence d'une balise de bloc.
     */
    public static function bodyHtml(string $body): string
    {
        if (preg_match('~<(p|h[2-4]|ul|ol|blockquote)\b~i', $body) === 1) {
            return HtmlSanitizer::rich($body);
        }

        return Str::markdown($body, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }
}
