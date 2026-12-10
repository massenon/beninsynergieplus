<?php

declare(strict_types=1);

namespace App\Services\Site;

use App\Models\Event;
use App\Models\Partner;
use App\Models\Program;
use App\Models\ProgramPillar;
use App\Models\TeamMember;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Sections de page pilotées par les fiches de l'administration (décision de la phase 8).
 *
 * Le HTML importé d'une section reste la base (titres, boutons, enveloppe) ; seul son bloc répétitif (cartes, portraits, logos,
 * citations, piliers) est régénéré depuis les fiches visibles, avec le balisage exact du site de référence. Avec les données
 * importées, le résultat est identique au HTML stocké (test `DynamicSectionsTest`).
 *
 * Règles communes :
 * - aucune fiche n'a jamais été créée (table vide, corbeille comprise) : le HTML stocké est servi tel quel ;
 * - des fiches existent mais aucune n'est visible : la section est retirée de la page (null) ;
 * - sinon : les fiches visibles, dans l'ordre de `position`.
 * Les textes sont échappés ; le balisage généré passe ensuite par HtmlRewriter comme le reste.
 */
final class DynamicSections
{
    private const ICON_ARROW = '<svg class="icon !h-5 !w-5" viewbox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path></svg>';

    private const ICON_EXTERNAL = '<svg class="icon !h-4 !w-4" viewbox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15 3h6v6M10 14 21 3"></path><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path></svg>';

    private const ICON_CHEVRON = '<svg class="" viewbox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m9 6 6 6-6 6"></path></svg>';

    /** Icônes des outils selon le style du bouton (le champ « icône » des fiches n'est pas utilisé par le gabarit). */
    private const TOOL_ICONS = [
        'alert' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path>',
        'sun' => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"></path>',
        'ink' => '<path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path>',
    ];

    /** Fonds du bloc image des axes, en rotation (une photo non carrée n'en reçoit pas). */
    private const AXIS_BACKGROUNDS = ['bg-lilac', 'bg-rose-50', 'bg-mint-50'];

    private const PILLAR_COLORS = ['bg-sun', 'bg-mint', 'bg-rose', 'bg-white'];

    /** Événements de l'accueil : nombre maximal de cartes (mis en avant, par ordre de `position`). */
    public const HOME_EVENTS = 3;

    public function __construct(private readonly ContentReader $reader) {}

    /** Clés de section prises en charge. @return list<string> */
    public static function keys(): array
    {
        return ['about.section.06', 'home.section.09', 'about.section.07', 'home.section.10', 'events.section.02', 'home.section.08', 'programs.section.02', 'programs.section.03', 'programs.section.04', 'home.section.03', 'home.section.06'];
    }

    /** @return string|null HTML avant adaptation (HtmlRewriter), ou null pour retirer la section */
    public function apply(?string $sourceKey, string $html): ?string
    {
        return match ($sourceKey) {
            'about.section.06' => $this->team($html, 'site'),
            'home.section.09' => $this->team($html, 'refonte'),
            'about.section.07' => $this->partners($html),
            'home.section.10' => $this->testimonials($html),
            'events.section.02' => $this->eventCards($html, 'site'),
            'home.section.08' => $this->eventCards($html, 'refonte'),
            'programs.section.02' => $this->axes($html),
            'programs.section.03' => $this->pillars($html),
            'programs.section.04' => $this->tools($html),
            'home.section.03' => $this->domains($html),
            'home.section.06' => $this->missions($html),
            default => $html,
        };
    }

    // ---------------------------------------------------------------- équipe

    private function team(string $html, string $family): ?string
    {
        $rows = $this->rows(TeamMember::class, fn ($q) => $q->orderBy('position')->orderBy('id'));
        if ($rows === false) {
            return $html;
        }
        if ($rows === []) {
            return null;
        }
        $site = $family === 'site';
        $items = [];
        foreach ($rows as $m) {
            $picture = $this->picture($this->reader->image($m->photo_media_id), '270px', $site ? 'w-full' : '');
            $class = $site
                ? 'reveal w-[240px] overflow-hidden rounded-card-lg bg-white shadow-soft sm:w-[270px] lg:w-auto'.($m->is_low ? ' lg:mt-10' : '')
                : 'reveal'.($m->is_low ? ' low' : '');
            $items[] = '<li class="'.$class.'">'.$picture.'</li>';
        }
        $pattern = $site
            ? '~(<ul class="scroller[^>]*aria-label="[^"]*">\s*)(.*?)(<li class="reveal flex w-\[240px\] flex-col justify-between.*)$~s'
            : '~(<ul class="adm-list"[^>]*>)(.*?)(<li class="reveal adm-note.*)$~s';

        return $this->replace($pattern, $html, fn (array $m): string => $m[1].implode($site ? ' ' : '', $items).($site ? ' ' : '').$m[3]);
    }

    // ---------------------------------------------------------------- partenaires

    private function partners(string $html): ?string
    {
        $rows = $this->rows(Partner::class, fn ($q) => $q->orderBy('position')->orderBy('id'));
        if ($rows === false) {
            return $html;
        }
        if ($rows === []) {
            return null;
        }
        $items = [];
        foreach ($rows as $p) {
            $image = $this->reader->image($p->logo_media_id);
            $inner = $image !== null ? $this->picture($image, '160px', 'w-full') : '<span class="block p-4 text-center font-bold">'.$this->t($p->name).'</span>';
            $items[] = '<li class="reveal overflow-hidden rounded-card border-2 border-line bg-white">'.$inner.'</li>';
        }

        return $this->replace('~(<ul class="mt-10 grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-7">\s*)(.*?)(\s*</ul>\s*</div>\s*)$~s', $html, fn (array $m): string => $m[1].implode(' ', $items).$m[3]);
    }

    // ---------------------------------------------------------------- témoignages

    private function testimonials(string $html): ?string
    {
        $rows = $this->rows(Testimonial::class, fn ($q) => $q->orderBy('position')->orderBy('id'));
        if ($rows === false) {
            return $html;
        }
        if ($rows === []) {
            return null;
        }
        $items = '';
        foreach ($rows as $q) {
            $items .= '<figure class="quote reveal" style="margin:0"><blockquote style="margin:0"><p>'.$this->t((string) $q->quote).'</p></blockquote><cite>'.$this->t((string) $q->author_label).'</cite></figure>';
        }

        return $this->replace('~(<div class="quotes">)(.*)(</div></div>)$~s', $html, fn (array $m): string => $m[1].$items.$m[3]);
    }

    // ---------------------------------------------------------------- événements

    private function eventCards(string $html, string $family): ?string
    {
        $site = $family === 'site';
        $rows = $this->rows(Event::class, function ($q) use ($site) {
            $q->published()->orderBy('position')->orderBy('id');
            if (! $site) {
                $q->where('is_featured', true)->limit(self::HOME_EVENTS);
            }
        }, published: true);
        if ($rows === false) {
            return $html;
        }
        if ($rows === []) {
            return null;
        }
        $cards = [];
        foreach ($rows as $e) {
            $image = $this->reader->image($e->card_media_id);
            $href = '/evenements/'.$e->slug;
            $tag = $this->t((string) ($e->tag_label ?: $e->category->label()));
            if ($site) {
                [$bg, $chip, $btn] = match ($e->category->value) {
                    'advocacy' => ['bg-lilac', 'bg-violet', 'btn-violet'],
                    'culture' => ['bg-rose-50', 'bg-night', 'btn-ink'],
                    default => ['bg-mint-50', 'bg-night', 'btn-ink'],
                };
                $short = trim((string) preg_replace('~^.*? : ~u', '', (string) $e->title));
                $cards[] = '<article class="reveal flex flex-col overflow-hidden rounded-card-lg '.$bg.' text-ink"> '
                    .$this->picture($image, '(min-width:1024px) 380px, (min-width:640px) 45vw, 90vw', 'aspect-square w-full object-cover')
                    .' <div class="flex flex-1 flex-col items-start gap-4 p-6 sm:p-8"> <span class="chip '.$chip.' text-white">'.$tag.'</span> <h3>'.$this->t((string) $e->title).'</h3> <p class="text-muted">'.$this->t((string) $e->summary).'</p> '
                    .'<a class="btn '.$btn.' mt-auto" href="'.$href.'">Lire la suite<span class="sr-only"> sur '.$this->t($short !== '' ? $short : (string) $e->title).'</span> '.self::ICON_ARROW.'</a> </div> </article>';
            } else {
                $cards[] = '<article class="event reveal">'.$this->picture($image, '210px', '', false).'<p class="kind">'.$tag.'</p><h3>'.$this->t((string) $e->title).'</h3><a class="btn btn-leaf btn-sm" href="'.$href.'">En savoir plus</a></article>';
            }
        }
        if ($site) {
            return $this->replace('~(<div class="grid grid-cols-\[repeat\(auto-fit,minmax\(min\(100%,300px\),1fr\)\)\] gap-6">\s*)(.*?)(\s*</div>\s*</div>\s*</div>\s*)$~s', $html, fn (array $m): string => $m[1].implode(' ', $cards).$m[3]);
        }

        return $this->replace('~(<div class="events">)(.*)(</div></div>)$~s', $html, fn (array $m): string => $m[1].implode('', $cards).$m[3]);
    }

    // ---------------------------------------------------------------- programmes

    /** Quatre axes d'intervention (page « Actions et programmes »). */
    private function axes(string $html): ?string
    {
        $rows = $this->rows(Program::class, fn ($q) => $q->where('kind', 'axis')->orderBy('position')->orderBy('id'), kind: 'axis');
        if ($rows === false) {
            return $html;
        }
        if ($rows === []) {
            return null;
        }
        $articles = [];
        foreach ($rows as $i => $p) {
            $odd = $i % 2 === 1;
            $image = $this->reader->image($p->media_id);
            $square = $image !== null && $image['width'] !== null && $image['width'] === $image['height'];
            $bg = $square ? ' '.self::AXIS_BACKGROUNDS[intdiv($i, 1) % count(self::AXIS_BACKGROUNDS)] : '';
            $li = '';
            foreach ((array) $p->items as $item) {
                $li .= '<li>'.$this->t((string) $item).'</li> ';
            }
            $articles[] = '<article'.($p->anchor ? ' id="'.$this->a($p->anchor).'"' : '').' class="reveal grid items-center gap-8 '.($odd ? 'lg:grid-cols-[1.2fr_.8fr]' : 'lg:grid-cols-[.8fr_1.2fr]').'"> '
                .'<div class="'.($odd ? 'lg:order-2 ' : '').'mx-auto w-full max-w-[360px] overflow-hidden rounded-card-lg'.$bg.'">'.$this->picture($image, '360px', 'w-full').'</div> '
                .'<div'.($odd ? ' class="lg:order-1"' : '').'> <h3>'.$this->t((string) $p->title).'</h3> '
                .($p->subtitle ? '<p class="mt-2 font-bold text-violet">'.$this->t((string) $p->subtitle).'</p> ' : '')
                .'<ul class="tick mt-5 grid gap-3 text-lg text-muted"> '.$li.'</ul> </div> </article>';
        }

        return $this->replace('~(<div class="mt-14 grid gap-16 lg:gap-24">\s*)(.*?)(\s*</div>\s*</div>\s*)$~s', $html, fn (array $m): string => $m[1].implode(' ', $articles).$m[3]);
    }

    /** Piliers du programme phare. */
    private function pillars(string $html): ?string
    {
        $flagship = Program::query()->where('kind', 'flagship')->visible()->orderBy('position')->first();
        if ($flagship === null) {
            return Program::query()->withTrashed()->where('kind', 'flagship')->exists() ? null : $html;
        }
        $li = '';
        foreach (ProgramPillar::query()->where('program_id', $flagship->id)->orderBy('position')->orderBy('id')->get() as $i => $pillar) {
            $li .= '<li class="flex items-start gap-4 rounded-card bg-night-2 p-5"><span class="flex h-10 w-10 flex-none items-center justify-center rounded-full '.self::PILLAR_COLORS[$i % 4].' font-extrabold text-night">'.($i + 1).'</span><span class="text-lg">'.$this->t((string) $pillar->title).'</span></li> ';
        }

        return $this->replace('~(<ol class="mt-5 grid gap-3">\s*)(.*?)(</ol>)~s', $html, fn (array $m): string => $m[1].$li.$m[3]);
    }

    /** Trois outils (Alerte VBG, forum, observatoire). */
    private function tools(string $html): ?string
    {
        $rows = $this->rows(Program::class, fn ($q) => $q->where('kind', 'tool')->orderBy('position')->orderBy('id'), kind: 'tool');
        if ($rows === false) {
            return $html;
        }
        if ($rows === []) {
            return null;
        }
        $articles = [];
        foreach ($rows as $p) {
            $style = in_array($p->cta_style, ['alert', 'sun'], true) ? $p->cta_style : 'ink';
            [$card, $badge, $h3, $para, $btn] = match ($style) {
                'alert' => ['bg-white p-7 shadow-soft sm:p-9', 'bg-alert text-white', '<h3>', 'mt-3 text-muted', 'btn btn-alert mt-auto self-start'],
                'sun' => ['bg-violet p-7 text-white sm:p-9', 'bg-white text-violet', '<h3 class="text-white">', 'mt-3', 'btn btn-sun mt-6 self-start'],
                default => ['bg-sun p-7 text-night sm:p-9', 'bg-night text-white', '<h3>', 'mt-3', 'btn btn-ink mt-6 self-start'],
            };
            $url = (string) $p->cta_url;
            $external = (bool) preg_match('~^https?://~i', $url);
            $link = $url !== '' && $p->cta_label
                ? '<a class="'.$btn.'" href="'.$this->a($url).'"'.($external ? ' rel="noopener"' : '').'>'.$this->t((string) $p->cta_label).($style === 'ink' ? ' '.self::ICON_EXTERNAL : '').'</a>'
                : '';
            $articles[] = '<article class="reveal flex flex-col rounded-card-lg '.$card.'"> <span class="mb-3 inline-flex h-12 w-12 items-center justify-center rounded-full '.$badge.'">'
                .'<svg class="icon" viewbox="0 0 24 24" aria-hidden="true" focusable="false">'.self::TOOL_ICONS[$style].'</svg></span> '
                .$h3.$this->t((string) $p->title).'</h3> <p class="'.$para.'">'.$this->t((string) $p->summary).'</p> '.$link.' </article>';
        }

        return $this->replace('~(<div class="mt-10 grid gap-5 lg:grid-cols-3">\s*)(.*?)(\s*</div>\s*</div>\s*)$~s', $html, fn (array $m): string => $m[1].implode(' ', $articles).$m[3]);
    }

    /** Trois domaines d'intervention (accueil). */
    private function domains(string $html): ?string
    {
        $rows = $this->rows(Program::class, fn ($q) => $q->where('kind', 'domain')->orderBy('position')->orderBy('id'), kind: 'domain');
        if ($rows === false) {
            return $html;
        }
        if ($rows === []) {
            return null;
        }
        $items = '';
        foreach ($rows as $p) {
            $link = $p->cta_url ? '<a class="btn btn-line btn-sm" href="'.$this->a((string) $p->cta_url).'">'.$this->t((string) ($p->cta_label ?: 'En savoir plus')).' '.self::ICON_CHEVRON.'</a>' : '';
            $items .= '<div class="domain reveal">'.$this->picture($this->reader->image($p->media_id), '150px', '', false).'<h3>'.$this->t((string) $p->title).'</h3><p>'.$this->t((string) $p->summary).'</p>'.$link.'</div>';
        }

        return $this->replace('~(<div class="cols3"[^>]*>)(.*)(</div></div>)$~s', $html, fn (array $m): string => $m[1].$items.$m[3]);
    }

    /** Six missions (accueil). */
    private function missions(string $html): ?string
    {
        $rows = $this->rows(Program::class, fn ($q) => $q->where('kind', 'mission')->orderBy('position')->orderBy('id'), kind: 'mission');
        if ($rows === false) {
            return $html;
        }
        if ($rows === []) {
            return null;
        }
        $items = '';
        foreach ($rows as $p) {
            $li = '';
            foreach ((array) $p->items as $item) {
                $li .= '<li>'.$this->t((string) $item).'</li>';
            }
            $items .= '<article class="card reveal"><div class="im">'.$this->picture($this->reader->image($p->media_id), '(min-width:1040px) 33vw, (min-width:760px) 50vw, 100vw', '', false).'</div><div class="bd"><h3>'.$this->t((string) $p->title).'</h3><ul>'.$li.'</ul></div></article>';
        }

        return $this->replace('~(<div class="cards3">)(.*)(</div></div>)$~s', $html, fn (array $m): string => $m[1].$items.$m[3]);
    }

    // ---------------------------------------------------------------- outils

    /**
     * Fiches visibles d'un modèle, ou `false` si la table n'a jamais eu de fiche (HTML stocké conservé).
     *
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $model
     * @param  callable(Builder<TModel>): mixed  $scope
     * @return list<TModel>|false
     */
    private function rows(string $model, callable $scope, bool $published = false, ?string $kind = null): array|false
    {
        $query = $model::query();
        if ($kind !== null) {
            $query->where('kind', $kind);
        }
        if (! $published && method_exists($model, 'scopeVisible')) {
            $query->where('is_visible', true);
        }
        $scope($query);
        $rows = array_values($query->get()->all());
        if ($rows !== []) {
            return $rows;
        }
        // Aucune fiche visible : « jamais de fiche » (HTML stocké servi tel quel) ne doit pas se confondre avec « toutes masquées ou
        // supprimées » (section retirée). La question n'est posée que dans ce cas rare : une requête de moins par section (phase 9).
        $ever = $model::query()->withoutGlobalScopes();
        if ($kind !== null) {
            $ever->where('kind', $kind);
        }

        return $ever->exists() ? [] : false;
    }

    /** @param  callable(array<int, string>): string  $with */
    private function replace(string $pattern, string $html, callable $with): string
    {
        $out = preg_replace_callback($pattern, $with, $html, 1);

        // Gabarit importé modifié à la main (repère introuvable) : on garde le HTML stocké plutôt que de casser la page
        return is_string($out) ? $out : $html;
    }

    /**
     * Balisage d'une image, identique à celui du site de référence : <picture><source>…</source></picture> avec srcset,
     * ou <img> seul. L'alt et le titre viennent de la médiathèque (alt vide = image décorative).
     *
     * @param  array{base: string, ext: string, widths: list<int>, width: ?int, height: ?int, alt: string, title: string}|null  $image
     */
    private function picture(?array $image, string $sizes, string $class = '', bool $picture = true): string
    {
        if ($image === null) {
            return '';
        }
        $widths = $image['widths'];
        $srcset = $widths === [] ? null : implode(', ', array_map(fn (int $w): string => $image['base'].'-'.$w.'.'.$image['ext'].' '.$w.'w', $widths));
        $src = $widths === [] ? $image['base'].'.'.$image['ext'] : $image['base'].'-'.max($widths).'.'.$image['ext'];
        $img = '<img src="'.$this->a($src).'"'.($srcset ? ' srcset="'.$this->a($srcset).'" sizes="'.$this->a($sizes).'"' : '')
            .($image['width'] ? ' width="'.$image['width'].'" height="'.$image['height'].'"' : '')
            .' alt="'.$this->a($image['alt']).'"'
            .($image['alt'] === '' ? ' role="presentation"' : ($image['title'] !== '' ? ' title="'.$this->a($image['title']).'"' : ''))
            .' decoding="async" loading="lazy"'.($class !== '' ? ' class="'.$this->a($class).'"' : '').'>';
        if (! $picture) {
            return $img;
        }

        return '<picture>'.($srcset ? '<source type="image/webp" srcset="'.$this->a($srcset).'" sizes="'.$this->a($sizes).'">' : '').$img.($srcset ? '</source>' : '').'</picture>';
    }

    private function t(string $text): string
    {
        $text = htmlspecialchars($text, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');

        // Typographie française : espace insécable avant « : ; ? ! » et dans les guillemets français (comme le balisage de référence)
        return (string) preg_replace(['/ ([:;?!»])/u', '/(«) /u'], [' $1', '$1 '], $text);
    }

    private function a(string $text): string
    {
        return htmlspecialchars($text, ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8');
    }
}
