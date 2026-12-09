<?php

declare(strict_types=1);

namespace App\Support\Html;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Assainisseur HTML par liste blanche (DOM, sans dépendance).
 * Deux profils : « rich » (éditeur de texte riche limité : titres, listes, liens, mise en forme) et
 * « section » (HTML des sections de page : ajoute la structure, les classes, les images et le SVG de base).
 * Jamais conservés : script, style, iframe, formulaires, gestionnaires `on*`, attribut `style`, schémas `javascript:` / `data:`.
 */
final class HtmlSanitizer
{
    private const RICH = [
        'p' => [], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [],
        'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [], 'h2' => [], 'h3' => [], 'h4' => [],
        'a' => ['href', 'title', 'target', 'rel'],
    ];

    private const SECTION_EXTRA = [
        'div' => [], 'span' => [], 'section' => [], 'article' => [], 'figure' => [], 'figcaption' => [], 'cite' => [],
        'h1' => [], 'h5' => [], 'h6' => [], 'dl' => [], 'dt' => [], 'dd' => [], 'hr' => [], 'small' => [], 'mark' => [],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => ['scope', 'colspan', 'rowspan'], 'td' => ['colspan', 'rowspan'],
        'picture' => [], 'source' => ['type', 'srcset', 'sizes', 'media'],
        'img' => ['src', 'srcset', 'sizes', 'alt', 'title', 'width', 'height', 'loading', 'decoding'],
        'button' => ['type', 'disabled'],
        'svg' => ['viewbox', 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'xmlns', 'width', 'height'],
        'path' => ['d', 'fill', 'stroke', 'stroke-width'], 'circle' => ['cx', 'cy', 'r'], 'rect' => ['x', 'y', 'width', 'height', 'rx'],
        'line' => ['x1', 'y1', 'x2', 'y2'], 'polyline' => ['points'], 'polygon' => ['points'], 'g' => ['fill', 'stroke'],
    ];

    private const GLOBAL_ATTRS = ['id', 'class', 'role', 'lang', 'dir'];

    private const DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'select', 'textarea', 'link', 'meta', 'base', 'noscript', 'template', 'math', 'frame', 'frameset', 'applet', 'video', 'audio', 'canvas'];

    public static function rich(string $html): string
    {
        return (new self(self::RICH, false))->clean($html);
    }

    public static function section(string $html): string
    {
        return (new self(self::RICH + self::SECTION_EXTRA, true))->clean($html);
    }

    /** Texte brut (sans balise ni entité) pour compter les caractères ou vérifier qu'un champ n'est pas vide. */
    public static function text(string $html): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    /** @param array<string, list<string>> $allowed */
    private function __construct(private readonly array $allowed, private readonly bool $global) {}

    private function clean(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }
        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><body><div id="__root">'.$html.'</div></body>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->getElementById('__root');
        if (! $root instanceof DOMElement) {
            return trim(htmlspecialchars(self::text($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
        $this->walk($root);
        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        return trim($out);
    }

    private function walk(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                $this->element($child);
            } elseif ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE || $child->nodeType === XML_CDATA_SECTION_NODE) {
                $node->removeChild($child);
            }
        }
    }

    private function element(DOMElement $el): void
    {
        $name = strtolower($el->tagName);
        if (in_array($name, self::DROP_WITH_CONTENT, true)) {
            $el->parentNode?->removeChild($el);

            return;
        }
        if (! array_key_exists($name, $this->allowed)) {
            // Élément inconnu : on garde le texte et les enfants autorisés, pas la balise
            $this->walk($el);
            $parent = $el->parentNode;
            while ($el->firstChild !== null) {
                $parent?->insertBefore($el->firstChild, $el);
            }
            $parent?->removeChild($el);

            return;
        }
        $this->attributes($el, $name);
        $this->walk($el);
    }

    private function attributes(DOMElement $el, string $name): void
    {
        $allowed = $this->allowed[$name];
        if ($this->global) {
            $allowed = array_merge($allowed, self::GLOBAL_ATTRS);
        }
        foreach (iterator_to_array($el->attributes) as $attr) {
            $attrName = strtolower($attr->name);
            $ok = in_array($attrName, $allowed, true)
                || ($this->global && (str_starts_with($attrName, 'aria-') || ($attrName === 'data-reveal')));
            if (! $ok || str_starts_with($attrName, 'on') || $attrName === 'style') {
                $el->removeAttribute($attr->name);

                continue;
            }
            if (in_array($attrName, ['href', 'src'], true) && ! $this->safeUrl($attr->value)) {
                $el->removeAttribute($attr->name);
            }
            if ($attrName === 'srcset' && preg_match('/(javascript|data):/i', $attr->value)) {
                $el->removeAttribute($attr->name);
            }
        }
        if ($name === 'a') {
            $target = $el->getAttribute('target');
            if ($target !== '' && $target !== '_blank') {
                $el->removeAttribute('target');
            }
            if ($el->getAttribute('target') === '_blank') {
                $el->setAttribute('rel', 'noopener noreferrer');
            }
        }
    }

    private function safeUrl(string $url): bool
    {
        $url = trim(preg_replace('/[\x00-\x20]+/', '', $url) ?? '');
        if ($url === '' || $url[0] === '#' || $url[0] === '/' || $url[0] === '?') {
            return ! str_starts_with($url, '//') || false;
        }
        if (preg_match('/^([a-z][a-z0-9+.-]*):/i', $url, $m)) {
            return in_array(strtolower($m[1]), ['http', 'https', 'mailto', 'tel'], true);
        }

        return true; // adresse relative (assets/…)
    }
}
