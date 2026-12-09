<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Seo\SeoBuilder;
use App\Services\Site\ContentReader;
use Illuminate\Http\Response;

/**
 * Aperçu d'une page (brouillon, programmée ou publiée) par lien signé et temporaire généré dans l'administration.
 * Sans session ni cookie (D-09) : la signature est la seule preuve. Jamais indexé, jamais mis en cache.
 */
class PagePreviewController extends Controller
{
    public function __invoke(ContentReader $reader, SeoBuilder $seo, int $page): Response
    {
        $data = $reader->previewPage($page);
        abort_if($data === null, 404);
        $data['robots'] = 'noindex,nofollow,noarchive';

        return response(view('public.page', ['page' => $data, 'seo' => $seo->page($data)])->render())
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->header('Cache-Control', 'no-store, private');
    }
}
