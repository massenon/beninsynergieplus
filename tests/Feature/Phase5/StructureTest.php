<?php

declare(strict_types=1);

namespace Tests\Feature\Phase5;

use App\Models\Media;

/** TP-SEO : hiérarchie des titres, images, maillage interne (SRS-SEO-13, 14, 15 ; écart EC-02). */
class StructureTest extends Phase5TestCase
{
    /** @return list<string> pages rendues, avec un article publié */
    private function pages(): array
    {
        $this->publishedArticle(['body' => "## Intertitre\n\nTexte.\n\n### Sous-intertitre\n\nSuite."]);

        return [...self::PAGES, '/actualites/article-seo'];
    }

    public function test_exactement_un_h1_et_aucun_saut_de_niveau(): void
    {
        foreach ($this->pages() as $url) {
            $html = (string) $this->get($url)->assertOk()->getContent();
            $this->assertSame(1, preg_match_all('~<h1[\s>]~', $html), "{$url} : un seul h1");
            preg_match_all('~<h([1-6])[\s>]~', $html, $m);
            $previous = 0;
            foreach ($m[1] as $i => $level) {
                $level = (int) $level;
                $this->assertLessThanOrEqual($previous + 1, $level, "{$url} : saut de niveau (h{$previous} puis h{$level}, titre n°".($i + 1).')');
                $previous = $level;
            }
            $this->assertSame(1, (int) $m[1][0], "{$url} : le premier titre est le h1");
        }
    }

    public function test_les_titres_du_pied_de_page_sont_des_h2(): void
    {
        $html = (string) $this->get('/contact')->getContent();
        $footer = substr($html, (int) strpos($html, '<footer'));
        foreach (['Nos Actions', 'Nos contacts', 'Rejoignez-nous', 'Galleries'] as $title) {
            $this->assertMatchesRegularExpression('~<h2[^>]*>(?:<a[^>]*>)?'.$title.'(?:</a>)?</h2>~', $footer, $title);
        }
        $this->assertStringNotContainsString('<h3', substr($footer, 0, (int) strpos($footer, '</footer>')));
    }

    public function test_toute_image_a_un_alt_et_un_title_ou_est_decorative(): void
    {
        $decorative = 0;
        foreach ($this->pages() as $url) {
            $html = (string) $this->get($url)->getContent();
            preg_match_all('~<img\b[^>]*>~', $html, $imgs);
            foreach ($imgs[0] as $img) {
                $this->assertMatchesRegularExpression('~\salt="~', $img, "{$url} : alt manquant : {$img}");
                if (preg_match('~\salt="([^"]+)"~', $img) === 1) {
                    $this->assertMatchesRegularExpression('~\stitle="[^"]+"~', $img, "{$url} : title manquant : ".substr($img, 0, 160));
                } else {
                    $decorative++;
                    $this->assertStringContainsString('role="presentation"', $img, "{$url} : image sans alt non déclarée décorative : ".substr($img, 0, 160));
                }
            }
        }
        $this->assertGreaterThan(0, $decorative, 'les médias sans alt validé sont décoratifs en attendant la revue');
    }

    public function test_un_alt_propose_n_est_jamais_publie(): void
    {
        $proposals = json_decode((string) file_get_contents(database_path('seeders/data/alt_proposals.json')), true)['items'];
        $this->assertCount(50, $proposals);
        $this->assertSame(50, Media::query()->where(fn ($q) => $q->whereNull('alt')->orWhere('alt', ''))->count(), 'les 50 médias sont toujours sans alt en base');
        $all = '';
        foreach (self::PAGES as $url) {
            $all .= (string) $this->get($url)->getContent();
        }
        foreach ($proposals as $p) {
            // Les images de ce média ne portent jamais le texte proposé (un autre média peut avoir, légitimement, le même alt)
            $base = preg_quote($p['source_key'], '~');
            preg_match_all('~<img\b[^>]*/media/'.$base.'[-.][^>]*>~', $all, $imgs);
            foreach ($imgs[0] as $img) {
                $this->assertStringNotContainsString('alt="'.htmlspecialchars($p['alt'], ENT_QUOTES).'"', $img, "alt proposé publié : {$p['source_key']}");
            }
        }
    }

    public function test_maillage_interne_aucune_page_orpheline_et_3_liens_entrants(): void
    {
        $pages = $this->pages();
        $inbound = array_fill_keys($pages, []);
        $internal = (string) parse_url((string) config('app.url'), PHP_URL_HOST);
        foreach ($pages as $from) {
            $html = (string) $this->get($from)->getContent();
            preg_match_all('~<a\b[^>]*\shref="([^"]+)"[^>]*>(.*?)</a>~s', $html, $m, PREG_SET_ORDER);
            foreach ($m as $link) {
                $href = html_entity_decode($link[1]);
                $path = (string) parse_url($href, PHP_URL_PATH);
                $host = parse_url($href, PHP_URL_HOST);
                if (($host !== null && ! in_array($host, [$internal, 'localhost', parse_url(self::BASE, PHP_URL_HOST)], true)) || $path === '' || ! isset($inbound[$path === '' ? '/' : $path]) || $path === $from) {
                    continue;
                }
                $inbound[$path][$from] = true;
                $anchor = preg_match('~\saria-label="([^"]+)"~', $link[0], $aria) === 1 ? html_entity_decode($aria[1]) : trim(strip_tags($link[2]));
                $this->assertDoesNotMatchRegularExpression('~^(cliquez ici|ici|en savoir plus|lire la suite)$~iu', $anchor, "{$from} : ancre non descriptive vers {$path}");
            }
        }
        foreach (self::PAGES as $page) {
            $this->assertGreaterThanOrEqual(3, count($inbound[$page]), "{$page} : au moins 3 liens entrants (".implode(', ', array_keys($inbound[$page])).')');
        }
        $this->assertGreaterThanOrEqual(1, count($inbound['/actualites/article-seo']), 'un article publié est lié depuis la liste des actualités');
    }

    public function test_pas_de_style_inline_dans_les_nouvelles_balises(): void
    {
        $html = (string) $this->get('/')->getContent();
        $head = substr($html, 0, (int) strpos($html, '</head>'));
        $this->assertDoesNotMatchRegularExpression('~<(meta|link)\b[^>]*\sstyle=~', $head);
    }
}
