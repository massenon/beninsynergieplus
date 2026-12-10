<?php

declare(strict_types=1);

namespace Tests\Feature\Phase8;

use App\Enums\LegalVersionStatus;
use App\Livewire\Admin\Legal\Banner;
use App\Livewire\Admin\Legal\Cookies;
use App\Livewire\Admin\Legal\Documents;
use App\Models\CookieDefinition;
use App\Models\LegalDocument;
use App\Models\LegalDocumentVersion;
use App\Models\Setting;
use App\Services\Legal\LegalBody;
use App\Services\Site\ContentReader;
use App\Support\TextDiff;
use Livewire\Livewire;

/** TP-ADM LEG : versions des textes légaux (brouillon, comparaison, publication avec mot de passe), inventaire des cookies, bandeau. */
class LegalTest extends Phase8TestCase
{
    protected bool $withContent = true;

    private function doc(string $key = 'privacy'): LegalDocument
    {
        return LegalDocument::query()->where('key', $key)->firstOrFail();
    }

    private function draft(LegalDocument $doc): LegalDocumentVersion
    {
        return $doc->versions()->where('status', 'draft')->firstOrFail();
    }

    public function test_publishing_requires_the_password_a_proof_of_validation_and_no_placeholder(): void
    {
        $doc = $this->doc();
        $draft = $this->draft($doc);
        $draft->forceFill(['body' => '<h2>Titre</h2><p>Texte [À compléter : adresse]</p>', 'validated_by_label' => null, 'validated_at' => null])->save();
        $admin = $this->admin();

        Livewire::actingAs($admin)->test(Documents::class, ['docId' => $doc->id])->call('publish', $draft->id)->assertDispatched('confirm-password-required');
        $this->assertSame(LegalVersionStatus::Draft, $draft->fresh()->status);

        $this->confirmed();
        $c = Livewire::actingAs($admin)->test(Documents::class, ['docId' => $doc->id]);
        $c->call('publish', $draft->id)->assertDispatched('toast');
        $this->assertSame(LegalVersionStatus::Draft, $draft->fresh()->status, 'Passage « À compléter » : publication bloquée');

        $draft->forceFill(['body' => '<h2>Titre</h2><p>Texte complet.</p>'])->save();
        Livewire::actingAs($admin)->test(Documents::class, ['docId' => $doc->id])->call('publish', $draft->id);
        $this->assertSame(LegalDocumentVersion::class, $draft::class);
        $this->assertSame(LegalVersionStatus::Draft, $draft->fresh()->status, 'Sans preuve de validation : bloqué');

        $draft->forceFill(['validated_by_label' => 'Maître Test', 'validated_at' => now()->toDateString()])->save();
        Livewire::actingAs($admin)->test(Documents::class, ['docId' => $doc->id])->call('publish', $draft->id);
        $this->assertSame(LegalVersionStatus::Published, $draft->fresh()->status);
    }

    public function test_a_new_published_version_never_erases_the_previous_one(): void
    {
        $doc = $this->doc();
        $old = $doc->publishedVersion;
        $draft = $this->draft($doc);
        $draft->forceFill(['body' => '<h2>Nouvelle politique</h2><p>Nouveau texte public.</p>', 'validated_by_label' => 'Relecteur Test', 'validated_at' => now()->toDateString()])->save();
        $this->confirmed();
        Livewire::actingAs($this->admin())->test(Documents::class, ['docId' => $doc->id])->call('publish', $draft->id);
        $this->assertSame(LegalVersionStatus::Superseded, $old->fresh()->status);
        $this->assertNotEmpty($old->fresh()->body, 'LEG-AC-01 : l’ancienne version est conservée');
        $this->assertSame($draft->id, $doc->fresh()->published_version_id);
        $this->get('/'.$doc->slug)->assertOk()->assertSee('Nouveau texte public.', false);
    }

    public function test_publishing_is_forbidden_to_an_editor_who_may_only_edit_the_draft(): void
    {
        $doc = $this->doc();
        $draft = $this->draft($doc);
        $editor = $this->account('editor');
        $this->confirmed();
        Livewire::actingAs($editor)->test(Documents::class, ['docId' => $doc->id])->call('publish', $draft->id)->assertForbidden();
        $this->assertSame(LegalVersionStatus::Draft, $draft->fresh()->status);
        Livewire::actingAs($editor)->test(Documents::class, ['docId' => $doc->id])->call('edit', $draft->id)->set('form.body', '<p>Proposition de l’éditeur</p><script>alert(1)</script>')->call('save');
        $this->assertStringContainsString('Proposition de l’éditeur', $draft->fresh()->body);
        $this->assertStringNotContainsString('<script', $draft->fresh()->body, 'Le HTML est assaini');
        Livewire::actingAs($editor)->test(Documents::class, ['docId' => $doc->id])->call('newDraft')->assertForbidden();
    }

    public function test_a_published_version_cannot_be_edited(): void
    {
        $doc = $this->doc();
        Livewire::actingAs($this->admin())->test(Documents::class, ['docId' => $doc->id])->call('edit', $doc->published_version_id)->assertForbidden();
    }

    public function test_a_new_draft_copies_the_latest_text_and_is_reused(): void
    {
        $doc = $this->doc('legal_notice');
        $doc->versions()->where('status', 'draft')->delete();
        $admin = $this->admin();
        Livewire::actingAs($admin)->test(Documents::class, ['docId' => $doc->id])->call('newDraft');
        $draft = $this->draft($doc);
        $this->assertSame(2, $draft->version);
        $this->assertSame($doc->publishedVersion->body, $draft->body);
        Livewire::actingAs($admin)->test(Documents::class, ['docId' => $doc->id])->call('newDraft');
        $this->assertSame(1, $doc->versions()->where('status', 'draft')->count());
    }

    public function test_the_comparison_marks_added_and_removed_blocks(): void
    {
        $diff = TextDiff::diff('<h2>A</h2><p>Un</p><p>Deux</p>', '<h2>A</h2><p>Un</p><p>Trois</p>');
        $types = array_column($diff, 'type');
        $this->assertSame(['same', 'same', 'del', 'add'], $types);
        $this->assertSame([], array_filter(TextDiff::diff('<p>x</p>', '<p>x</p>'), fn ($l) => $l['type'] !== 'same'));
        $doc = $this->doc();
        $c = Livewire::actingAs($this->admin())->test(Documents::class, ['docId' => $doc->id])->set('compareFrom', $doc->published_version_id)->set('compareTo', $this->draft($doc)->id);
        $c->assertSee('Comparer deux versions');
    }

    public function test_the_cookie_policy_table_comes_from_the_inventory(): void
    {
        $page = $this->get('/politique-de-cookies')->assertOk();
        $page->assertSee('besyp-cookies', false)->assertSee('Stockage local du navigateur (strictement nécessaire)', false);
        $page->assertSee('<th scope="col">Nom</th>', false); // en-tetes de colonne du tableau regenere (WCAG 1.3.1)
        CookieDefinition::query()->create(['name' => 'test-traceur', 'purpose' => 'Mesure de test', 'storage_type' => 'cookie', 'category' => 'optional', 'duration' => '1 mois', 'is_active' => true, 'position' => 5]);
        ContentReader::flush();
        $this->get('/politique-de-cookies')->assertSee('test-traceur', false)->assertSee('Cookie (optionnel, avec votre accord)', false);
        CookieDefinition::query()->where('name', 'test-traceur')->update(['is_active' => false]);
        ContentReader::flush(); // une mise à jour en masse ne déclenche pas les événements de modèle ; l'écran d'administration enregistre par le modèle
        $this->get('/politique-de-cookies')->assertDontSee('test-traceur', false);
    }

    public function test_the_initial_inventory_yields_the_same_markup_as_the_imported_text(): void
    {
        $imported = (string) $this->doc('cookies')->publishedVersion->body;
        $rendered = LegalBody::render($imported, 'cookies');
        $norm = fn (string $h): string => (string) preg_replace('~\s+~', ' ', trim($h));
        $this->assertSame($norm($imported), $norm($rendered));
        $this->assertSame($imported, LegalBody::render($imported, 'privacy'));
    }

    public function test_the_public_site_sets_no_cookie(): void
    {
        foreach (['/', '/contact', '/politique-de-cookies', '/evenements'] as $path) {
            $response = $this->get($path);
            $this->assertSame([], $response->headers->getCookies(), "Aucun cookie attendu sur {$path} (D-09)");
        }
    }

    public function test_the_cookie_inventory_and_banner_follow_their_permissions(): void
    {
        $this->actingAs($this->account('editor'))->get('/administration/conformite/cookies')->assertForbidden();
        Livewire::actingAs($this->admin())->test(Cookies::class)->assertSee('besyp-cookies');
        $admin = $this->admin();
        Livewire::actingAs($admin)->test(Banner::class)->set('values.cookies__banner_title', 'Nos cookies')->set('values.cookies__memory_months', '6')->call('save')->assertHasNoErrors();
        $this->assertSame('Nos cookies', Setting::get('cookies.banner_title'));
        $this->assertNotSame(6, (int) Setting::get('cookies.memory_months'), 'La durée n’est modifiable que par le super-administrateur');
        Livewire::actingAs($this->superAdmin())->test(Banner::class)->set('values.cookies__memory_months', '6')->call('save');
        $this->assertSame(6, (int) Setting::get('cookies.memory_months'));
        $html = (string) $this->get('/contact')->getContent();
        $this->assertStringContainsString('Nos cookies', $html);
        $this->assertStringContainsString('data-months="6"', $html);
    }
}
