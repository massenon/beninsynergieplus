<?php

declare(strict_types=1);

namespace App\Services\Site;

use RuntimeException;

/**
 * Adapte le balisage conservé du statique (`page_sections.data.html`, corps légaux) au site Laravel :
 * adresses propres (EC-01), médias servis par le disque public, attribut `title` des images (EC-03),
 * `style=""` remplacés par des classes (EC-08, CSP), liens internes en `wire:navigate`.
 * Le reste du balisage n'est jamais modifié (parité visuelle).
 */
final class HtmlRewriter
{
    /**
     * Déclarations `style` du statique => classe de resources/css/site.css.
     * Toute autre déclaration est une erreur : un contenu ne doit jamais embarquer de style inline.
     */
    public const STYLE_CLASSES = [
        'margin-top:18px' => 'gn-mt-18',
        'margin-top:20px' => 'gn-mt-20',
        'margin-top:24px' => 'gn-mt-24',
        'margin-top:50px' => 'gn-mt-50',
        'margin:0' => 'gn-m-0',
        'font-weight:700' => 'gn-fw-700',
        'font-size:1.1rem' => 'gn-fs-110',
        'aspect-ratio:4/5' => 'gn-ar-4-5',
        'aspect-ratio:1/1' => 'gn-ar-1-1',
    ];

    /**
     * @param  array<string, array{alt: ?string, title: ?string}>  $media  clé « directory/base_name » (ex. media/img/slide-1)
     * @param  array<string, string>  $eventSlugs  slug => slug (événements publiés)
     * @param  string  $mediaBase  préfixe d'URL des fichiers du disque public (ex. /storage)
     */
    public function __construct(
        private readonly array $media = [],
        private readonly array $eventSlugs = [],
        private readonly string $mediaBase = '/storage',
    ) {}

    public function rewrite(string $html): string
    {
        $html = (string) preg_replace_callback('/<a\b[^>]*>/i', fn (array $m): string => $this->anchor($m[0]), $html);
        $html = (string) preg_replace_callback('/<(?:img|source)\b[^>]*>/i', fn (array $m): string => $this->image($m[0]), $html);

        $html = $this->describeGenericLinks($html);

        return self::validMarkup($this->styles($html));
    }

    /**
     * HTML5 valide : `<source>` est un élément vide (la maquette importée écrit encore `</source>`), et les cellules d'en-tête
     * d'un `<thead>` portent `scope="col"` (WCAG 1.3.1).
     */
    public static function validMarkup(string $html): string
    {
        $html = (string) preg_replace('~</source\s*>~i', '', $html);

        return (string) preg_replace_callback('~<thead\b.*?</thead>~is', fn (array $m): string => (string) preg_replace('~<th(?![^>]*\bscope=)(?=[\s>])~i', '<th scope="col"', $m[0]), $html);
    }

    /**
     * Un lien « En savoir plus » seul ne dit pas où il mène (SRS-SEO-15, WCAG 2.4.4) : il reçoit un nom accessible
     * « En savoir plus sur <titre de la carte> » (le libellé visible reste inchangé et ouvre le nom accessible).
     */
    private function describeGenericLinks(string $html): string
    {
        if (preg_match_all('~<a\b([^>]*)>\s*(En savoir plus|Lire la suite|Voir plus)\s*(?:<svg\b.*?</svg>\s*)?</a>~isu', $html, $links, PREG_OFFSET_CAPTURE | PREG_SET_ORDER) < 1) {
            return $html;
        }
        foreach (array_reverse($links) as $link) {
            [$whole, $offset] = $link[0];
            if (str_contains($link[1][0], 'aria-label=')) {
                continue;
            }
            preg_match_all('~<h[2-4]\b[^>]*>(.*?)</h[2-4]>~s', substr($html, 0, $offset), $headings);
            $title = trim((string) preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags((string) (end($headings[1]) ?: '')), ENT_QUOTES | ENT_HTML5)));
            if ($title === '') {
                continue;
            }
            $label = htmlspecialchars(trim($link[2][0]).' sur '.$title, ENT_QUOTES);
            $html = substr_replace($html, '<a'.$link[1][0].' aria-label="'.$label.'">'.substr($whole, strlen('<a'.$link[1][0].'>')), $offset, strlen($whole));
        }

        return $html;
    }

    /** Adresse propre d'un lien du statique (null = inchangée). */
    public function href(string $href): ?string
    {
        if (preg_match('~^(?<slug>[a-z0-9-]+)\.html(?<hash>#.*)?$~i', $href, $m) !== 1) {
            return null;
        }
        $slug = strtolower($m['slug']);
        $hash = $m['hash'] ?? '';
        $path = match (true) {
            $slug === 'index' => '/',
            isset($this->eventSlugs[$slug]) => '/evenements/'.$slug,
            default => '/'.$slug,
        };
        // « index.html#contact » visait une ancre absente de l'accueil : la page Contact (EC-06) la remplace.
        if ($slug === 'index' && $hash === '#contact') {
            return '/contact';
        }

        return $path.$hash;
    }

    private function anchor(string $tag): string
    {
        if (preg_match('/\shref="([^"]*)"/i', $tag, $m, PREG_OFFSET_CAPTURE) !== 1) {
            return $tag;
        }
        $new = $this->href(html_entity_decode($m[1][0]));
        $href = $new ?? $m[1][0];
        if ($new !== null) {
            $tag = substr_replace($tag, htmlspecialchars($new, ENT_QUOTES), $m[1][1], strlen($m[1][0]));
        }
        $internal = str_starts_with($href, '/') && ! str_starts_with($href, '//');
        if ($internal && ! str_contains($tag, 'wire:navigate') && ! preg_match('/\starget=/i', $tag)) {
            $tag = rtrim(substr($tag, 0, -1)).' wire:navigate.hover>';
        }

        return $tag;
    }

    private function image(string $tag): string
    {
        $tag = (string) preg_replace_callback('/\b(src|srcset)="([^"]*)"/i', function (array $m): string {
            $value = (string) preg_replace_callback('~(?<![\w/.-])assets/(site/)?img/~', fn (array $p): string => $this->mediaBase.'/media/'.($p[1] ?? '' ? 'site/' : '').'img/', $m[2]);

            return $m[1].'="'.$value.'"';
        }, $tag);

        if (! str_starts_with(strtolower($tag), '<img')) {
            return $tag;
        }
        if (preg_match('/\ssrc="[^"]*\/media\/((?:site\/)?img)\/([^"\/?]+)"/', $tag, $m) !== 1) {
            return $this->decorativeIfNoAlt($tag);
        }
        $base = (string) preg_replace('/(-\d+)?\.[a-z0-9]+$/i', '', $m[2]);
        $row = $this->media['media/'.$m[1].'/'.$base] ?? null;
        if ($row === null) {
            return $this->decorativeIfNoAlt($tag);
        }
        if (filled($row['alt']) && preg_match('/\salt="([^"]*)"/i', $tag, $a, PREG_OFFSET_CAPTURE) === 1) {
            $tag = substr_replace($tag, htmlspecialchars((string) $row['alt'], ENT_QUOTES), $a[1][1], strlen($a[1][0]));
        }
        if (filled($row['title']) && ! preg_match('/\stitle="/i', $tag)) {
            // alt puis title, comme dans le statique
            $title = ' title="'.htmlspecialchars((string) $row['title'], ENT_QUOTES).'"';
            $tag = preg_match('/\salt="[^"]*"/i', $tag) === 1
                ? (string) preg_replace_callback('/\salt="[^"]*"/i', fn (array $a): string => $a[0].$title, $tag, 1)
                : rtrim(substr($tag, 0, -1)).$title.'>';
        }

        return $this->decorativeIfNoAlt($tag);
    }

    /**
     * Une image sans texte alternatif VALIDÉ n'est jamais décrite par une proposition : elle est déclarée décorative
     * (`alt=""` + `role="presentation"`, SRS-SEO-14) jusqu'à la validation de son alt dans l'administration.
     */
    private function decorativeIfNoAlt(string $tag): string
    {
        if (preg_match('/\salt="[^"]+"/i', $tag) === 1) {
            return $tag;
        }
        if (preg_match('/\salt=""/i', $tag) !== 1) {
            $tag = rtrim(substr($tag, 0, -1)).' alt="">';
        }

        return str_contains($tag, 'role=') ? $tag : rtrim(substr($tag, 0, -1)).' role="presentation">';
    }

    private function styles(string $html): string
    {
        return (string) preg_replace_callback('/(<[a-z][^>]*?)\sstyle="([^"]*)"([^>]*>)/i', function (array $m): string {
            $declaration = strtolower((string) preg_replace('/\s+|;$/', '', $m[2]));
            $class = self::STYLE_CLASSES[$declaration] ?? throw new RuntimeException("Style inline non pris en charge : « {$m[2]} » (voir HtmlRewriter::STYLE_CLASSES).");
            $open = $m[1].$m[3];
            if (preg_match('/\sclass="([^"]*)"/i', $open) === 1) {
                return (string) preg_replace('/\sclass="([^"]*)"/i', ' class="$1 '.$class.'"', $open, 1);
            }

            return $m[1].' class="'.$class.'"'.$m[3];
        }, $html);
    }
}
