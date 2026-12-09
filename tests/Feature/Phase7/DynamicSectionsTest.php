<?php

declare(strict_types=1);

namespace Tests\Feature\Phase7;

use App\Models\Event;
use App\Models\PageSection;
use App\Models\Partner;
use App\Models\Program;
use App\Models\ProgramPillar;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Services\Site\ContentReader;
use App\Services\Site\DynamicSections;
use PHPUnit\Framework\Attributes\DataProvider;

/** Décision de la phase 8 : les fiches de l'administration pilotent l'affichage public (programmes, équipe, partenaires, témoignages, événements). */
class DynamicSectionsTest extends Phase7TestCase
{
    private function norm(string $html): string
    {
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5);
        $html = str_replace("\u{00A0}", ' ', $html);
        $html = (string) preg_replace('~ data-ev="[^"]*"~', '', $html);
        $html = (string) preg_replace('~\s+~u', ' ', $html);

        return trim((string) preg_replace('~>\s+<~', '><', $html));
    }

    private function same(string $key): void
    {
        $stored = (string) PageSection::query()->where('source_key', $key)->firstOrFail()->data['html'];
        $rewriter = app(ContentReader::class)->rewriter();
        $generated = app(DynamicSections::class)->apply($key, $stored);
        $this->assertNotNull($generated);
        $this->assertSame($this->norm($rewriter->rewrite($stored)), $this->norm($rewriter->rewrite($generated)), "Le balisage généré diffère du balisage importé ({$key})");
    }

    /** @return array<string, array{string}> */
    public static function identicalSections(): array
    {
        return array_map(fn (string $k): array => [$k], ['home.section.09', 'about.section.07', 'home.section.10', 'programs.section.02', 'programs.section.03', 'programs.section.04', 'home.section.03', 'home.section.06']);
    }

    /** @dataProvider identicalSections */
    #[DataProvider('identicalSections')]
    public function test_generated_markup_equals_imported_markup(string $key): void
    {
        $this->same($key);
    }

    public function test_known_differences_are_limited_to_media_files_and_accessible_text(): void
    {
        $rewriter = app(ContentReader::class)->rewriter();
        // Équipe de « Qui sommes-nous » : même structure, photo de la fiche (adm-N) au lieu du fichier jumeau equipe-N
        $stored = (string) PageSection::query()->where('source_key', 'about.section.06')->firstOrFail()->data['html'];
        $gen = (string) app(DynamicSections::class)->apply('about.section.06', $stored);
        $strip = fn (string $h): string => (string) preg_replace(['~/storage/media/(?:site/)?img/(?:adm|equipe)-\d~', '~ (?:alt|title)="[^"]*"~'], ['P', ''], $this->norm($rewriter->rewrite($h)));
        $this->assertSame($strip($stored), $strip($gen));
        // Cartes de la page Événements : seul le texte lu par les lecteurs d'écran (« sr-only ») est dérivé du titre
        $stored = (string) PageSection::query()->where('source_key', 'events.section.02')->firstOrFail()->data['html'];
        $gen = (string) app(DynamicSections::class)->apply('events.section.02', $stored);
        $sr = fn (string $h): string => (string) preg_replace('~<span class="sr-only">[^<]*</span>~', '', $this->norm($rewriter->rewrite($h)));
        $this->assertSame($sr($stored), $sr($gen));
    }

    public function test_team_member_hidden_reordered_and_added_is_reflected(): void
    {
        $count = fn (): int => substr_count((string) $this->get('/qui-sommes-nous')->getContent(), 'rounded-card-lg bg-white shadow-soft');
        $this->assertSame(7, $count());
        $first = TeamMember::query()->orderBy('position')->firstOrFail();
        $first->update(['is_visible' => false]);
        $this->assertSame(6, $count());
        $first->update(['is_visible' => true]);
        $this->assertSame(7, $count());
        $copy = $first->replicate(['source_key', 'source_hash'])->fill(['position' => 99]);
        $copy->save();
        $this->assertSame(8, $count());
        $copy->delete();
        $this->assertSame(7, $count());
    }

    public function test_partner_logo_order_follows_position(): void
    {
        $order = fn (): array => (function (string $h): array {
            preg_match_all('~/storage/media/site/img/(part-\d)-256~', $h, $m);

            return array_values(array_unique($m[1]));
        })((string) $this->get('/qui-sommes-nous')->getContent());
        $this->assertSame('part-1', $order()[0]);
        Partner::query()->where('source_key', 'partner.part-1')->update(['position' => 50]);
        ContentReader::flush();
        $last = $order();
        $this->assertSame('part-1', end($last));
        Partner::query()->where('source_key', 'partner.part-2')->firstOrFail()->update(['is_visible' => false]);
        $this->assertNotContains('part-2', $order());
    }

    public function test_testimonial_text_and_visibility_reach_the_home_page(): void
    {
        $this->get('/')->assertSee('Anonyme', false);
        Testimonial::query()->create(['quote' => 'Un témoignage tout neuf <b>sans balise</b>', 'author_label' => 'Une personne', 'position' => 9, 'is_visible' => true]);
        $this->get('/')->assertSee('Un témoignage tout neuf &lt;b&gt;sans balise&lt;/b&gt;', false)->assertSee('<cite>Une personne</cite>', false);
        Testimonial::query()->where('author_label', 'Anonyme')->update(['is_visible' => false]);
        ContentReader::flush();
        $this->get('/')->assertDontSee('<cite>Anonyme</cite>', false)->assertSee('Une personne');
    }

    public function test_all_hidden_removes_the_section_and_no_row_ever_keeps_the_stored_html(): void
    {
        $this->get('/')->assertSee('Ils/Elles Témoignent');
        Testimonial::query()->update(['is_visible' => false]);
        ContentReader::flush();
        $this->get('/')->assertOk()->assertDontSee('Ils/Elles Témoignent');
        Testimonial::query()->delete();
        ContentReader::flush();
        $this->get('/')->assertOk()->assertSee('Ils/Elles Témoignent')->assertSee('Anonyme', false);
    }

    public function test_program_edits_reach_axes_tools_pillars_domains_and_missions(): void
    {
        Program::query()->where('anchor', 'sante')->firstOrFail()->update(['title' => 'Santé réécrite', 'items' => ['Premier point neuf', 'Second point']]);
        $page = (string) $this->get('/actions-programmes')->getContent();
        $this->assertStringContainsString('<h3>Santé réécrite</h3>', $page);
        $this->assertStringContainsString('<li>Premier point neuf</li>', $page);
        $this->assertSame(4, substr_count($page, '<article id='));

        Program::query()->where('kind', 'tool')->orderBy('position')->first()?->update(['title' => 'Alerte renommée']);
        ProgramPillar::query()->orderBy('position')->firstOrFail()->update(['title' => 'Pilier modifié']);
        $page = (string) $this->get('/actions-programmes')->getContent();
        $this->assertStringContainsString('<h3>Alerte renommée</h3>', $page);
        $this->assertStringContainsString('Pilier modifié', $page);

        Program::query()->where('kind', 'domain')->orderBy('position')->firstOrFail()->update(['summary' => 'Résumé de domaine neuf']);
        Program::query()->where('kind', 'mission')->orderBy('position')->firstOrFail()->update(['is_visible' => false]);
        $home = (string) $this->get('/')->getContent();
        $this->assertStringContainsString('<p>Résumé de domaine neuf</p>', $home);
        $this->assertSame(5, substr_count($home, '<article class="card reveal">'));
    }

    public function test_event_cards_new_event_on_list_and_featured_on_home_with_limit(): void
    {
        $make = fn (string $slug, bool $featured, int $position): Event => Event::query()->create([
            'slug' => $slug, 'title' => 'Journée '.$slug, 'category' => 'health', 'tag_label' => 'Santé et prévention', 'summary' => 'Résumé '.$slug,
            'status' => 'published', 'is_featured' => $featured, 'position' => $position, 'date_precision' => 'none',
        ]);
        $make('nouvel-evenement', false, 10);
        $list = (string) $this->get('/evenements')->getContent();
        $this->assertStringContainsString('href="/evenements/nouvel-evenement"', $list);
        $this->assertSame(4, substr_count($list, '<article '));
        $this->assertStringNotContainsString('/evenements/nouvel-evenement', (string) $this->get('/')->getContent());

        // Mis en avant : sur l'accueil, trois cartes au maximum (les premières par position)
        $make('autre-mise-en-avant', true, 11);
        $home = (string) $this->get('/')->getContent();
        $this->assertSame(DynamicSections::HOME_EVENTS, substr_count($home, '<article class="event reveal">'));
        $this->assertStringNotContainsString('/evenements/autre-mise-en-avant', $home);
        Event::query()->where('slug', '1er-mars-zero-discrimination')->update(['is_featured' => false]);
        ContentReader::flush();
        $this->assertStringContainsString('/evenements/autre-mise-en-avant', (string) $this->get('/')->getContent());
        // Un brouillon n'a pas de carte
        Event::query()->where('slug', 'nouvel-evenement')->update(['status' => 'draft']);
        $this->assertStringNotContainsString('/evenements/nouvel-evenement', (string) $this->get('/evenements')->getContent());
    }
}
