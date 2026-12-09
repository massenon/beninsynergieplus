<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Seo\SeoBuilder;
use App\Services\Site\ContentReader;
use Illuminate\Contracts\View\View;

/** Page Contact (squelette, EC-06) : coordonnées et repli par e-mail ; le formulaire enregistré arrive en phase 6. */
class ContactController extends Controller
{
    public function __invoke(ContentReader $reader, SeoBuilder $seo): View
    {
        return view('public.contact', ['shared' => $reader->sharedSections(), 'seo' => $seo->contact()]);
    }
}
