<?php

declare(strict_types=1);

namespace App\Services\Seo;

/**
 * Données SEO d'une page (SRS-SEO, §8.1) : produites par SeoBuilder, émises par <x-seo> et JAMAIS écrites à la main dans une vue.
 * Toutes les URL sont absolues. `breadcrumbs` est le fil d'Ariane qui alimente aussi le JSON-LD (SRS-SEO-09).
 */
final readonly class SeoData
{
    /**
     * @param  list<array{label: string, path: string}>  $breadcrumbs  chemins relatifs, du premier niveau (Accueil exclu) au courant
     * @param  list<array<string, mixed>>  $graph  nœuds JSON-LD (@graph)
     */
    public function __construct(
        public string $title,
        public string $description,
        public string $canonical,
        public string $robots,
        public string $ogType,
        public string $ogTitle,
        public string $ogDescription,
        public string $image,
        public int $imageWidth,
        public int $imageHeight,
        public string $imageAlt,
        public array $breadcrumbs = [],
        public array $graph = [],
        public ?string $publishedTime = null,
        public ?string $modifiedTime = null,
    ) {}

    public function jsonLd(): string
    {
        if ($this->graph === []) {
            return '';
        }

        return (string) json_encode(['@context' => 'https://schema.org', '@graph' => $this->graph], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
    }

    public function isIndexable(): bool
    {
        return str_starts_with($this->robots, 'index');
    }
}
