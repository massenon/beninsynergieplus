<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Site\HtmlRewriter;
use App\Support\Typography;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class HtmlRewriterTest extends TestCase
{
    private function rewriter(): HtmlRewriter
    {
        return new HtmlRewriter(
            ['media/img/slide-1' => ['alt' => 'Alt validé', 'title' => 'Titre validé'], 'media/site/img/x' => ['alt' => null, 'title' => 'Titre seul']],
            ['1er-mars-zero-discrimination' => '1er-mars-zero-discrimination'],
            '/storage',
        );
    }

    public function test_liens_du_statique_vers_adresses_propres(): void
    {
        $r = $this->rewriter();
        $this->assertSame('/', $r->href('index.html'));
        $this->assertSame('/qui-sommes-nous', $r->href('qui-sommes-nous.html'));
        $this->assertSame('/actions-programmes#droits', $r->href('actions-programmes.html#droits'));
        $this->assertSame('/evenements/1er-mars-zero-discrimination', $r->href('1er-mars-zero-discrimination.html'));
        $this->assertSame('/contact', $r->href('index.html#contact'));
        $this->assertNull($r->href('https://ganho.app'));
        $this->assertNull($r->href('mailto:contact@beninsynergieplus.org'));
    }

    public function test_navigation_interne_seulement(): void
    {
        $out = $this->rewriter()->rewrite('<a class="btn" href="faire-un-don.html">Don</a><a href="https://ganho.app" rel="noopener">GANHO</a><a href="tel:+22901">Tel</a>');
        $this->assertStringContainsString('href="/faire-un-don" wire:navigate.hover>', $out);
        $this->assertStringNotContainsString('wire:navigate', substr($out, strpos($out, 'ganho.app')));
    }

    public function test_medias_alt_et_title(): void
    {
        $out = $this->rewriter()->rewrite('<picture><source type="image/webp" srcset="assets/img/slide-1-800.webp 800w, assets/img/slide-1-1080.webp 1080w"><img src="assets/img/slide-1-1080.webp" srcset="assets/img/slide-1-800.webp 800w" alt="" width="1080"></picture><img src="assets/site/img/x-640.webp" alt="Alt du statique">');
        $this->assertStringContainsString('srcset="/storage/media/img/slide-1-800.webp 800w, /storage/media/img/slide-1-1080.webp 1080w"', $out);
        $this->assertStringContainsString('alt="Alt validé" title="Titre validé"', $out);
        // alt vide en base : l'alt du statique est conservé ; le title est ajouté (EC-03)
        $this->assertStringContainsString('src="/storage/media/site/img/x-640.webp" alt="Alt du statique" title="Titre seul"', $out);
    }

    public function test_style_inline_remplace_par_classe(): void
    {
        $r = $this->rewriter();
        $this->assertSame('<p class="gn-mt-18">x</p>', $r->rewrite('<p style="margin-top:18px">x</p>'));
        $this->assertSame('<p class="a gn-m-0">x</p>', $r->rewrite('<p class="a" style="margin:0;">x</p>'));
        $this->expectException(RuntimeException::class);
        $r->rewrite('<p style="color:red">x</p>');
    }

    public function test_html5_valide_source_vide_et_entetes_de_colonne(): void
    {
        $r = $this->rewriter();
        $this->assertSame('<picture><source srcset="a.webp"></picture>', $r->rewrite('<picture><source srcset="a.webp"></source></picture>'));
        $this->assertSame(
            '<table><thead><tr><th scope="col">A</th><th scope="row">B</th></tr></thead><tbody><tr><th>C</th></tr></tbody></table>',
            $r->rewrite('<table><thead><tr><th>A</th><th scope="row">B</th></tr></thead><tbody><tr><th>C</th></tr></tbody></table>'),
        );
    }

    public function test_typographie_francaise(): void
    {
        $this->assertSame('1er mars&nbsp;: Journée &laquo;&nbsp;x&nbsp;&raquo;'.'', str_replace(['«', '»'], ['&laquo;', '&raquo;'], Typography::fr('1er mars : Journée « x »')));
        $this->assertSame('Quoi&nbsp;? Oui&nbsp;!', Typography::fr('Quoi ? Oui !'));
        $this->assertSame('&lt;b&gt;', Typography::fr('<b>'));
    }
}
