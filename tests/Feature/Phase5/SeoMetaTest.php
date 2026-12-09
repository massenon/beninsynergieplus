<?php

declare(strict_types=1);

namespace Tests\Feature\Phase5;

use App\Models\Event;
use App\Models\Page;
use App\Services\Seo\JsonLd;
use App\Services\Seo\SocialImage;

/** TP-SEO : balises par entité, Open Graph, Twitter, JSON-LD (SRS-SEO-01 à 09, 16, 17). */
class SeoMetaTest extends Phase5TestCase
{
    public function test_chaque_page_a_title_description_canonical_robots_og_et_twitter(): void
    {
        $titles = [];
        $descriptions = [];
        foreach (self::PAGES as $url) {
            $html = (string) $this->get($url)->assertOk()->getContent();
            $this->assertSame(1, preg_match_all('~<title>([^<]+)</title>~', $html, $t), "{$url} : un seul title");
            $title = html_entity_decode($t[1][0]);
            $desc = $this->meta($html, 'name', 'description');
            $this->assertNotEmpty($desc, "{$url} : description");
            $this->assertNotContains($title, $titles, "{$url} : titre unique");
            $this->assertNotContains($desc, $descriptions, "{$url} : description unique");
            $titles[] = $title;
            $descriptions[] = $desc;

            $canonical = $path = $url === '/' ? self::BASE.'/' : self::BASE.$url;
            $this->assertSame(1, preg_match_all('~<link rel="canonical" href="([^"]+)"~', $html, $c), "{$url} : un seul canonical");
            $this->assertSame($canonical, $c[1][0], "{$url} : canonical absolu, sans paramètre ni double barre");
            $this->assertStringNotContainsString('//', substr($c[1][0], 8));
            $this->assertSame('index,follow,max-image-preview:large', $this->meta($html, 'name', 'robots'), "{$url} : robots");

            $this->assertSame('fr_FR', $this->meta($html, 'property', 'og:locale'));
            $this->assertSame('BESYP', $this->meta($html, 'property', 'og:site_name'));
            $this->assertSame($canonical, $this->meta($html, 'property', 'og:url'));
            $this->assertSame($title, $this->meta($html, 'property', 'og:title'));
            $this->assertNotEmpty($this->meta($html, 'property', 'og:description'));
            $image = (string) $this->meta($html, 'property', 'og:image');
            $this->assertTrue(SocialImage::isAbsolute($image), "{$url} : og:image absolue");
            $this->assertSame('1200', $this->meta($html, 'property', 'og:image:width'));
            $this->assertSame('630', $this->meta($html, 'property', 'og:image:height'));
            $this->assertNotEmpty($this->meta($html, 'property', 'og:image:alt'));
            $this->assertSame('summary_large_image', $this->meta($html, 'name', 'twitter:card'));
            $this->assertSame($image, $this->meta($html, 'name', 'twitter:image'));
            $this->assertNotEmpty($this->meta($html, 'name', 'twitter:image:alt'));
            $this->assertNotEmpty($this->meta($html, 'name', 'twitter:title'));
            $this->assertStringContainsString('<link rel="manifest" href="', $html);
            $this->assertStringContainsString('<meta name="viewport" content="width=device-width,initial-scale=1">', $html);
            $this->assertStringContainsString('<html lang="fr">', $html);
        }
    }

    /** TP-SEO-01 : longueurs 30-60 (titre) et 70-160 (description) ; exceptions CONNUES issues du statique, à corriger par BESYP dans l'administration. */
    public function test_longueurs_des_titres_et_descriptions(): void
    {
        $known = ['/mentions-legales' => 'title', '/politique-de-cookies' => 'title'];
        foreach (self::PAGES as $url) {
            $html = (string) $this->get($url)->getContent();
            preg_match('~<title>([^<]+)</title>~', $html, $t);
            $title = mb_strlen(html_entity_decode($t[1]));
            $desc = mb_strlen((string) $this->meta($html, 'name', 'description'));
            if (($known[$url] ?? null) !== 'title') {
                $this->assertGreaterThanOrEqual(30, $title, "{$url} : titre trop court");
                $this->assertLessThanOrEqual(60, $title, "{$url} : titre trop long");
            }
            $this->assertGreaterThanOrEqual(70, $desc, "{$url} : description trop courte");
            $this->assertLessThanOrEqual(160, $desc, "{$url} : description trop longue");
        }
    }

    public function test_les_chiffres_officiels_sont_dans_les_balises(): void
    {
        $this->assertStringContainsString('50 associations', (string) $this->meta((string) $this->get('/')->getContent(), 'name', 'description'));
        $this->assertStringNotContainsString('[[', (string) $this->get('/qui-sommes-nous')->getContent());
    }

    public function test_seo_titre_prioritaire_sinon_titre_suivi_de_besyp(): void
    {
        Page::query()->where('slug', 'evenements')->update(['seo_title' => null]);
        $title = (string) Page::query()->where('slug', 'evenements')->value('title');
        $html = (string) $this->get('/evenements')->getContent();
        $this->assertStringContainsString('<title>'.$title.' | BESYP</title>', $html);
    }

    public function test_og_personnalises_et_canonique_de_page(): void
    {
        Page::query()->where('slug', 'faire-un-don')->first()->update(['og_title' => 'Titre de partage', 'og_description' => 'Description de partage', 'canonical_path' => '/faire-un-don']);
        $html = (string) $this->get('/faire-un-don')->getContent();
        $this->assertSame('Titre de partage', $this->meta($html, 'property', 'og:title'));
        $this->assertSame('Description de partage', $this->meta($html, 'name', 'twitter:description'));
        $this->assertStringContainsString('<title>', $html);
        $this->assertNotSame('Titre de partage', html_entity_decode((string) preg_replace('~.*<title>([^<]+)</title>.*~s', '$1', $html)));
    }

    public function test_page_404_non_indexable(): void
    {
        $response = $this->get('/page-qui-n-existe-pas')->assertNotFound();
        $this->assertStringContainsString('<meta name="robots" content="noindex,follow">', (string) $response->getContent());
    }

    public function test_json_ld_valide_urls_absolues_sans_champ_vide(): void
    {
        foreach (self::PAGES as $url) {
            $html = (string) $this->get($url)->getContent();
            $graph = $this->jsonLd($html);
            $this->assertSame('https://schema.org', $graph['@context']);
            $types = $this->types($html);
            $this->assertContains('NGO', $types, "{$url} : Organisation");
            $this->assertContains('WebSite', $types, "{$url} : WebSite");
            $this->assertSame($url === '/' ? 0 : 1, count(array_keys($types, 'BreadcrumbList')), "{$url} : BreadcrumbList hors accueil");
            $this->assertNoEmptyValues($graph, $url);
            $this->assertAbsoluteUrls($graph, $url);
        }
        $website = collect($this->jsonLd((string) $this->get('/')->getContent())['@graph'])->firstWhere('@type', 'WebSite');
        $this->assertSame('fr-FR', $website['inLanguage']);
    }

    public function test_json_ld_organisation_complete_et_sans_reseau_fictif(): void
    {
        $org = collect($this->jsonLd((string) $this->get('/')->getContent())['@graph'])->first(fn ($n) => in_array('NGO', (array) $n['@type'], true));
        $this->assertSame('Bénin Synergies PLUS', $org['name']);
        $this->assertSame(self::BASE.'/icons/icon-512.png', $org['logo']['url']);
        $this->assertSame('BJ', $org['address']['addressCountry']);
        $this->assertNotEmpty($org['email']);
        // « https://www.facebook.com/ » (sans profil) n'est pas une identité : jamais dans sameAs
        foreach ($org['sameAs'] as $url) {
            $this->assertStringNotContainsString('facebook.com', $url);
            $this->assertStringNotContainsString('linkedin.com', $url);
            $this->assertStringNotContainsString('x.com', $url);
        }
        $this->assertContains('https://forum.ganho.app', $org['sameAs']);
    }

    public function test_fil_ariane_visible_et_json_ld_identiques(): void
    {
        foreach (['/evenements/1er-mars-zero-discrimination', '/contact', '/actualites', '/mentions-legales'] as $url) {
            $html = (string) $this->get($url)->getContent();
            $crumb = collect($this->jsonLd($html)['@graph'])->firstWhere('@type', 'BreadcrumbList');
            $jsonNames = collect($crumb['itemListElement'])->pluck('name')->map(fn ($n) => html_entity_decode($n))->all();
            $this->assertSame('Accueil', $jsonNames[0]);

            preg_match('~<nav[^>]*aria-label="Fil d(?:’|\')Ariane"[^>]*>(.*?)</nav>~s', $html, $nav);
            $this->assertNotEmpty($nav, "{$url} : fil d'Ariane visible");
            preg_match_all('~<(?:a|li|span)\b[^>]*>([^<]+)</(?:a|li|span)>~', (string) $nav[1], $texts);
            $visible = collect($texts[1])->map(fn ($t) => trim(html_entity_decode($t)))->reject(fn ($t) => in_array($t, ['/', '›', ''], true))->values()->all();
            $this->assertSame($jsonNames, $visible, "{$url} : même fil d'Ariane");
        }
    }

    public function test_faq_page_seulement_avec_faq_visible(): void
    {
        $home = (string) $this->get('/')->getContent();
        $this->assertContains('FAQPage', $this->types($home));
        $faq = collect($this->jsonLd($home)['@graph'])->firstWhere('@type', 'FAQPage');
        $this->assertGreaterThanOrEqual(3, count($faq['mainEntity']));
        foreach ($faq['mainEntity'] as $q) {
            $this->assertStringContainsString(htmlspecialchars($q['name'], ENT_QUOTES | ENT_HTML5), str_replace('&#039;', '&#039;', (string) preg_replace('~&#0*39;|&apos;~', '&#039;', $home)), 'la question est visible dans la page');
            $this->assertNotEmpty($q['acceptedAnswer']['text']);
        }
        $this->assertNotContains('FAQPage', $this->types((string) $this->get('/contact')->getContent()));
    }

    public function test_event_json_ld_seulement_avec_date_de_debut(): void
    {
        $url = '/evenements/1er-mars-zero-discrimination';
        $this->assertNotContains('Event', $this->types((string) $this->get($url)->getContent()), 'pas de date : pas de JSON-LD Event');

        Event::query()->where('slug', '1er-mars-zero-discrimination')->first()->update(['starts_at' => '2027-03-01 09:00:00', 'ends_at' => '2027-03-01 17:00:00', 'location' => 'Cotonou']);
        $html = (string) $this->get($url)->getContent();
        $event = collect($this->jsonLd($html)['@graph'])->firstWhere('@type', 'Event');
        $this->assertNotNull($event);
        $this->assertSame('Cotonou', $event['location']['name']);
        $this->assertStringStartsWith('2027-03-01T09:00:00', $event['startDate']);
        $this->assertSame('https://schema.org/EventScheduled', $event['eventStatus']);
        $this->assertSame(self::BASE.'/#organisation', $event['organizer']['@id']);
        $this->assertNoEmptyValues($this->jsonLd($html), $url);
    }

    public function test_article_json_ld_et_open_graph_article(): void
    {
        $article = $this->publishedArticle(['meta_title' => 'Un titre SEO d’article suffisamment long', 'meta_description' => 'Une description SEO d’article qui fait bien plus de soixante-dix caractères pour être correcte.', 'author_name' => 'Équipe BESYP', 'faq' => [['question' => 'Pourquoi ?', 'answer' => '<p>Parce que.</p>']]]);
        $html = (string) $this->get('/actualites/'.$article->slug)->assertOk()->getContent();
        $this->assertStringContainsString('<title>Un titre SEO d’article suffisamment long</title>', $html);
        $this->assertSame('article', $this->meta($html, 'property', 'og:type'));
        $this->assertNotEmpty($this->meta($html, 'property', 'article:published_time'));
        $graph = collect($this->jsonLd($html)['@graph']);
        $node = $graph->firstWhere('@type', 'Article');
        $this->assertSame(self::BASE.'/actualites/article-seo', $node['mainEntityOfPage']['@id']);
        $this->assertSame('Équipe BESYP', $node['author']['name']);
        $this->assertNotEmpty($node['datePublished']);
        $this->assertNotNull($graph->firstWhere('@type', 'FAQPage'), 'FAQ de l’article');
        $this->assertSame(['Accueil', 'Actualités', 'Un article pour le référencement'], collect($graph->firstWhere('@type', 'BreadcrumbList')['itemListElement'])->pluck('name')->all());
    }

    public function test_json_ld_echappe_les_balises(): void
    {
        $article = $this->publishedArticle(['title' => 'Piège </script><script>alert(1)</script>', 'meta_title' => null, 'meta_description' => 'Description avec </script> et "guillemets" suffisamment longue pour passer les contrôles.']);
        $html = (string) $this->get('/actualites/'.$article->slug)->getContent();
        $this->assertStringNotContainsString('</script><script>alert(1)', $html);
        $this->assertSame(1, preg_match_all('~<script type="application/ld\+json"~', $html));
        $this->assertNotEmpty($this->jsonLd($html)['@graph'], 'JSON toujours valide après échappement');
    }

    public function test_contact_page_et_donnees_structurees(): void
    {
        $this->assertContains('ContactPage', $this->types((string) $this->get('/contact')->getContent()));
    }

    public function test_nettoyage_des_champs_vides_json_ld(): void
    {
        $this->assertSame(['a' => 1, 'c' => ['x' => 'y']], JsonLd::clean(['a' => 1, 'b' => '', 'c' => ['x' => 'y', 'z' => null, 'w' => []], 'd' => null]));
    }

    private function assertNoEmptyValues(mixed $value, string $where, string $path = ''): void
    {
        if (is_array($value)) {
            foreach ($value as $k => $v) {
                $this->assertNoEmptyValues($v, $where, $path.'/'.$k);
            }

            return;
        }
        $this->assertNotNull($value, "{$where} : valeur nulle en {$path}");
        $this->assertNotSame('', $value, "{$where} : valeur vide en {$path}");
    }

    private function assertAbsoluteUrls(mixed $value, string $where, string $key = ''): void
    {
        if (is_array($value)) {
            foreach ($value as $k => $v) {
                $this->assertAbsoluteUrls($v, $where, (string) $k);
            }

            return;
        }
        if (in_array($key, ['url', 'item', '@id', 'sameAs', 'image', '0'], true) && is_string($value) && ! str_starts_with($value, 'https://schema.org') && $value !== '') {
            $this->assertTrue(SocialImage::isAbsolute($value) || ! str_contains($value, '/'), "{$where} : URL absolue attendue pour {$key} = {$value}");
        }
    }
}
