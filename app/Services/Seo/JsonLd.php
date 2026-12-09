<?php

declare(strict_types=1);

namespace App\Services\Seo;

/**
 * Nœuds JSON-LD schema.org (SRS-SEO-08/17). Aucun champ vide n'est émis : `clean()` retire null, '' et [] récursivement.
 */
final class JsonLd
{
    /** Retire récursivement les valeurs vides (SRS-SEO-17 : pas de champ vide). */
    public static function clean(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }
        $out = [];
        foreach ($value as $key => $item) {
            $item = self::clean($item);
            if ($item === null || $item === '' || $item === []) {
                continue;
            }
            $out[$key] = $item;
        }

        return array_is_list($value) ? array_values($out) : $out;
    }

    /**
     * @param  array{name: string, alternate: string, url: string, logo: string, email: ?string, phone: ?string, address: ?string, same_as: list<string>}  $org
     * @return array<string, mixed>
     */
    public static function organization(array $org): array
    {
        $street = (string) $org['address'];

        return self::clean([
            '@type' => ['NGO', 'Organization'],
            '@id' => $org['url'].'/#organisation',
            'name' => $org['name'],
            'alternateName' => $org['alternate'],
            'url' => $org['url'].'/',
            'logo' => ['@type' => 'ImageObject', 'url' => $org['logo'], 'width' => 512, 'height' => 512],
            'email' => $org['email'],
            'telephone' => $org['phone'],
            'address' => $street === '' ? null : ['@type' => 'PostalAddress', 'streetAddress' => $street, 'addressLocality' => 'Abomey-Calavi', 'addressCountry' => 'BJ'],
            'sameAs' => $org['same_as'],
        ]);
    }

    /** @return array<string, mixed> */
    public static function website(string $base, string $name): array
    {
        return ['@type' => 'WebSite', '@id' => $base.'/#site', 'url' => $base.'/', 'name' => $name, 'inLanguage' => 'fr-FR', 'publisher' => ['@id' => $base.'/#organisation']];
    }

    /**
     * @param  list<array{label: string, path: string}>  $trail  fil d'Ariane sans l'accueil
     * @return array<string, mixed>
     */
    public static function breadcrumbs(string $base, array $trail): array
    {
        $items = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => $base.'/']];
        foreach ($trail as $i => $crumb) {
            $items[] = ['@type' => 'ListItem', 'position' => $i + 2, 'name' => $crumb['label'], 'item' => $base.$crumb['path']];
        }

        return ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }

    /**
     * @param  list<array{question: string, answer: string}>  $items
     * @return array<string, mixed>|null
     */
    public static function faq(array $items): ?array
    {
        $entities = [];
        foreach ($items as $item) {
            $q = trim($item['question']);
            $a = trim(html_entity_decode(strip_tags($item['answer']), ENT_QUOTES | ENT_HTML5));
            if ($q !== '' && $a !== '') {
                $entities[] = ['@type' => 'Question', 'name' => $q, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a]];
            }
        }

        return $entities === [] ? null : ['@type' => 'FAQPage', 'mainEntity' => $entities];
    }

    /**
     * Événement : émis UNIQUEMENT si une date de début est renseignée (SRS-SEO-08).
     *
     * @param  array{url: string, name: string, description: string, start: ?string, end: ?string, location: ?string, image: string}  $e
     * @return array<string, mixed>|null
     */
    public static function event(string $base, array $e): ?array
    {
        if (blank($e['start'])) {
            return null;
        }

        return self::clean([
            '@type' => 'Event',
            '@id' => $e['url'].'#evenement',
            'name' => $e['name'],
            'description' => $e['description'],
            'startDate' => $e['start'],
            'endDate' => $e['end'],
            'eventStatus' => 'https://schema.org/EventScheduled',
            'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
            'location' => $e['location'] ? ['@type' => 'Place', 'name' => $e['location'], 'address' => ['@type' => 'PostalAddress', 'addressLocality' => $e['location'], 'addressCountry' => 'BJ']] : null,
            'image' => [$e['image']],
            'organizer' => ['@id' => $base.'/#organisation'],
            'url' => $e['url'],
        ]);
    }

    /**
     * @param  array{url: string, headline: string, description: string, image: string, published: ?string, modified: ?string, author: ?string, section: ?string, keywords: ?string}  $a
     * @return array<string, mixed>
     */
    public static function article(string $base, array $a): array
    {
        return self::clean([
            '@type' => 'Article',
            '@id' => $a['url'].'#article',
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $a['url']],
            'headline' => mb_substr($a['headline'], 0, 110),
            'description' => $a['description'],
            'image' => [$a['image']],
            'datePublished' => $a['published'],
            'dateModified' => $a['modified'] ?? $a['published'],
            'author' => $a['author'] ? ['@type' => 'Person', 'name' => $a['author']] : ['@id' => $base.'/#organisation'],
            'publisher' => ['@id' => $base.'/#organisation'],
            'articleSection' => $a['section'],
            'keywords' => $a['keywords'],
            'inLanguage' => 'fr-FR',
        ]);
    }

    /** @return array<string, mixed> */
    public static function contactPage(string $base, string $url, string $name): array
    {
        return ['@type' => 'ContactPage', '@id' => $url.'#page', 'url' => $url, 'name' => $name, 'inLanguage' => 'fr-FR', 'isPartOf' => ['@id' => $base.'/#site'], 'about' => ['@id' => $base.'/#organisation'], 'mainEntity' => ['@id' => $base.'/#organisation']];
    }

    /** @return array<string, mixed> */
    public static function webPage(string $base, string $url, string $name, string $description): array
    {
        return self::clean(['@type' => 'WebPage', '@id' => $url.'#page', 'url' => $url, 'name' => $name, 'description' => $description, 'inLanguage' => 'fr-FR', 'isPartOf' => ['@id' => $base.'/#site']]);
    }
}
