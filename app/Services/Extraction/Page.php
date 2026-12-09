<?php

declare(strict_types=1);

namespace App\Services\Extraction;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use RuntimeException;

/** Page HTML chargée en DOM, avec les outils de lecture utilisés par l'extraction. */
final class Page
{
    public readonly DOMDocument $dom;

    public readonly DOMXPath $xp;

    public function __construct(public readonly string $file, string $html)
    {
        $this->dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $this->dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        $this->xp = new DOMXPath($this->dom);
    }

    public static function fromFile(string $path): self
    {
        $html = @file_get_contents($path);
        if ($html === false) {
            throw new RuntimeException("Fichier illisible : {$path}");
        }

        return new self(basename($path), $html);
    }

    /** @return list<DOMElement> */
    public function all(string $xpath, ?DOMNode $context = null): array
    {
        $out = [];
        $list = $this->xp->query($xpath, $context);
        if ($list === false) {
            return [];
        }
        foreach ($list as $node) {
            if ($node instanceof DOMElement) {
                $out[] = $node;
            }
        }

        return $out;
    }

    public function first(string $xpath, ?DOMNode $context = null): ?DOMElement
    {
        return $this->all($xpath, $context)[0] ?? null;
    }

    /** Texte normalisé : espaces et insécables réduits à une espace, bornes retirées. */
    public static function text(?DOMNode $node): string
    {
        if ($node === null) {
            return '';
        }

        return self::normalize($node->textContent);
    }

    public static function normalize(string $text): string
    {
        $text = str_replace(["\u{00A0}", "\u{202F}", "\u{2009}"], ' ', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    public function html(DOMNode $node): string
    {
        return (string) $this->dom->saveHTML($node);
    }

    /** Code HTML intérieur, espaces ordinaires compactés ; les insécables (typographie française) sont conservés. */
    public function innerHtml(DOMNode $node): string
    {
        $out = '';
        foreach ($node->childNodes as $child) {
            $out .= $this->html($child);
        }

        return trim((string) preg_replace('/[ \t\r\n\f]+/', ' ', $out));
    }

    public function attr(?DOMElement $el, string $name): ?string
    {
        return $el !== null && $el->hasAttribute($name) ? $el->getAttribute($name) : null;
    }

    public function hasClass(DOMElement $el, string $class): bool
    {
        return in_array($class, preg_split('/\s+/', $el->getAttribute('class')) ?: [], true);
    }
}
