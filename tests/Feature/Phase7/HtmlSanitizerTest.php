<?php

declare(strict_types=1);

namespace Tests\Feature\Phase7;

use App\Support\Html\HtmlSanitizer;
use PHPUnit\Framework\TestCase;

/** Assainisseur HTML (plan 7.1) : liste blanche stricte. */
class HtmlSanitizerTest extends TestCase
{
    public function test_scripts_handlers_and_styles_are_removed(): void
    {
        $out = HtmlSanitizer::rich('<p onclick="x()" style="color:red">Bonjour<script>alert(1)</script> <b>toi</b></p><iframe src="https://evil.invalid"></iframe>');
        $this->assertSame('<p>Bonjour <b>toi</b></p>', $out);
    }

    public function test_dangerous_schemes_are_removed_from_links(): void
    {
        $out = HtmlSanitizer::rich('<a href="javascript:alert(1)">a</a><a href=" JaVaScRiPt:alert(1)">b</a><a href="data:text/html;base64,AAAA">c</a><a href="//evil.invalid">d</a><a href="https://ok.invalid/x">e</a><a href="mailto:a@b.invalid">f</a><a href="/contact">g</a>');
        $this->assertStringNotContainsString('javascript', strtolower($out));
        $this->assertStringNotContainsString('data:', $out);
        $this->assertStringNotContainsString('//evil', $out);
        $this->assertStringContainsString('href="https://ok.invalid/x"', $out);
        $this->assertStringContainsString('href="mailto:a@b.invalid"', $out);
        $this->assertStringContainsString('href="/contact"', $out);
    }

    public function test_target_blank_gets_noopener(): void
    {
        $this->assertStringContainsString('rel="noopener noreferrer"', HtmlSanitizer::rich('<a href="https://x.invalid" target="_blank">x</a>'));
        $this->assertStringNotContainsString('target=', HtmlSanitizer::rich('<a href="https://x.invalid" target="_top">x</a>'));
    }

    public function test_unknown_tags_keep_their_text_and_lists_survive(): void
    {
        $this->assertSame('<ul><li>un</li><li>deux</li></ul>', HtmlSanitizer::rich('<ul><li>un</li><li><marquee>deux</marquee></li></ul>'));
        $this->assertSame('<h2>Titre</h2>', HtmlSanitizer::rich('<h2 class="x" id="y">Titre</h2>'));
    }

    public function test_section_profile_keeps_classes_images_and_svg_but_not_scripts(): void
    {
        $html = '<div class="container" id="a" onmouseover="x()"><img src="assets/img/a.webp" alt="A" width="10" height="10"><svg viewBox="0 0 24 24"><path d="M0 0h1"/><script>1</script></svg><form action="/x"><input></form></div>';
        $out = HtmlSanitizer::section($html);
        $this->assertStringContainsString('class="container"', $out);
        $this->assertStringContainsString('<img src="assets/img/a.webp"', $out);
        $this->assertStringContainsString('<path d="M0 0h1">', $out);
        $this->assertStringNotContainsString('onmouseover', $out);
        $this->assertStringNotContainsString('<script', $out);
        $this->assertStringNotContainsString('<form', $out);
    }

    public function test_text_helper_and_empty_input(): void
    {
        $this->assertSame('', HtmlSanitizer::rich('   '));
        $this->assertSame('a b', HtmlSanitizer::text('<p>a</p>  <p>b</p>'));
    }
}
