<?php

declare(strict_types=1);

namespace Tests\Feature\Phase6;

use App\Models\LegalDocument;
use App\Models\LegalDocumentVersion;

/** Tâche 0 (EC-11 : entrées de menu) et plan 6.6 (textes légaux v2 en brouillon, jamais publiés par le code). */
class MenuAndLegalTest extends FormsTestCase
{
    public function test_menu_has_actualites_and_contact_on_every_public_page_with_current_page_marker(): void
    {
        foreach (['/', '/qui-sommes-nous', '/contact', '/actualites', '/devenir-membre'] as $uri) {
            $html = $this->get($uri)->assertOk()->getContent();
            $this->assertSame(1, preg_match('~<header.*?</header>~s', $html, $m));
            $this->assertStringContainsString('href="'.url('/actualites').'"', $m[0]);
            $this->assertStringContainsString('href="'.url('/contact').'"', $m[0]);
        }
        $this->assertMatchesRegularExpression('~href="[^"]*/contact"[^>]*aria-current="page"~', $this->get('/contact')->getContent());
        $this->assertMatchesRegularExpression('~href="[^"]*/actualites"[^>]*aria-current="page"~', $this->get('/actualites')->getContent());
    }

    public function test_menu_order_places_news_after_events_and_contact_after_membership(): void
    {
        preg_match('~<header.*?</header>~s', $this->get('/')->getContent(), $m);
        $pos = fn (string $label) => strpos($m[0], '>'.$label.'<');
        $this->assertLessThan($pos('Actualités'), $pos('Événements'));
        $this->assertLessThan($pos('Contact'), $pos('Devenir membre'));
    }

    public function test_v2_legal_texts_are_drafts_with_open_points_and_v1_stays_published(): void
    {
        foreach (['privacy', 'cookies'] as $key) {
            $doc = LegalDocument::query()->where('key', $key)->firstOrFail();
            $v2 = LegalDocumentVersion::query()->where('legal_document_id', $doc->id)->where('version', 2)->firstOrFail();
            $this->assertSame('draft', $v2->status->value);
            $this->assertNull($v2->published_at);
            $this->assertNotSame($doc->published_version_id, $v2->id);
            $this->assertStringContainsString('<mark>', $v2->body, 'les points à valider sont signalés');
        }
        $privacy = LegalDocumentVersion::query()->where('version', 2)->whereHas('document', fn ($q) => $q->where('key', 'privacy'))->first();
        foreach (['enregistré dans notre base de données', 'chiffré', 'Don', 'Lettre d’information', 'consentement'] as $needle) {
            $this->assertStringContainsString($needle, $privacy->body);
        }
    }
}
