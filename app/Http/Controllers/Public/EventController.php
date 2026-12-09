<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Seo\SeoBuilder;
use App\Services\Site\ContentReader;
use App\Support\Typography;
use Illuminate\Contracts\View\View;

class EventController extends Controller
{
    public function show(ContentReader $reader, SeoBuilder $seo, string $slug): View
    {
        $event = $reader->event($slug);
        abort_if($event === null, 404);

        $event['title_html'] = Typography::fr($event['title']);
        // Fil d'Ariane court : « 1er mars : Journée… » devient « 1er mars ».
        $event['breadcrumb'] = trim(explode(' : ', $event['title'])[0]);

        [$data, $trail] = $seo->event($event);

        return view('public.event', [
            'event' => $event,
            'seo' => $data,
            'trail' => $trail,
            'events' => $reader->events(),
            'shared' => $reader->sharedSections(),
        ]);
    }
}
