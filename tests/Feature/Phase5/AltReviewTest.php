<?php

declare(strict_types=1);

namespace Tests\Feature\Phase5;

use App\Enums\AltReviewStatus;
use App\Livewire\Admin\Media\AltReview;
use App\Models\Media;
use App\Models\MediaAltReview;
use App\Services\Seo\AltReview as Service;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\CreatesAccounts;

/** Revue des textes alternatifs proposés : jamais publiés sans validation explicite (ADR-39). */
class AltReviewTest extends Phase5TestCase
{
    use CreatesAccounts;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function load(): array
    {
        return app(Service::class)->load();
    }

    public function test_charger_les_propositions_ne_publie_rien(): void
    {
        $count = $this->load();
        $this->assertSame(50, $count['created']);
        $this->assertSame(50, MediaAltReview::query()->where('status', 'proposed')->count());
        $this->assertSame(50, Media::query()->where(fn ($q) => $q->whereNull('alt')->orWhere('alt', ''))->count(), 'media.alt reste vide');
        $again = $this->load();
        $this->assertSame(['created' => 0, 'existing' => 50, 'ignored' => 0], $again, 'idempotent');
    }

    public function test_la_validation_publie_alt_et_title(): void
    {
        $this->load();
        $review = MediaAltReview::query()->where('source_key', 'img/slide-1')->firstOrFail();
        $editor = $this->account('editor');
        app(Service::class)->validate($review, 'Participantes et participants réunis lors d’un atelier du réseau BESYP à Cotonou', 'Atelier du réseau BESYP', $editor);

        $media = $review->media->fresh();
        $this->assertSame('Atelier du réseau BESYP', $media->title);
        $this->assertSame(AltReviewStatus::Validated, $review->fresh()->status);
        $this->assertSame($editor->id, $review->fresh()->reviewed_by);
        $html = (string) $this->get('/')->getContent();
        $this->assertStringContainsString('alt="Participantes et participants réunis lors d’un atelier du réseau BESYP à Cotonou"', $html);
        $this->assertStringContainsString('title="Atelier du réseau BESYP"', $html);
        $this->assertSame(49, Media::query()->where(fn ($q) => $q->whereNull('alt')->orWhere('alt', ''))->count());
    }

    public function test_validation_refusee_si_texte_invalide_ou_media_deja_decrit(): void
    {
        $this->load();
        $review = MediaAltReview::query()->first();
        $editor = $this->account('editor');
        foreach ([['', 'Titre'], ['Photo de groupe lors d’un atelier du réseau', 'Titre'], ['Un texte correct pour décrire l’image', '']] as [$alt, $title]) {
            try {
                app(Service::class)->validate($review, $alt, $title, $editor);
                $this->fail('validation acceptée à tort');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
        $review->media->forceFill(['alt' => 'Déjà décrit', 'title' => 'Déjà'])->save();
        $this->expectException(ValidationException::class);
        app(Service::class)->validate($review->fresh(), 'Un texte correct pour décrire l’image', 'Titre', $editor);
    }

    public function test_rejeter_et_remettre_a_valider(): void
    {
        $this->load();
        $review = MediaAltReview::query()->first();
        $editor = $this->account('editor');
        app(Service::class)->reject($review, $editor);
        $this->assertSame(AltReviewStatus::Rejected, $review->fresh()->status);
        $this->assertSame('', (string) $review->media->fresh()->alt);
        app(Service::class)->reopen($review->fresh());
        $this->assertSame(AltReviewStatus::Proposed, $review->fresh()->status);
    }

    public function test_ecran_de_revue_droits_et_actions(): void
    {
        $editor = $this->account('editor');
        $component = Livewire::actingAs($editor)->test(AltReview::class)->assertSee('Aucune proposition chargée')->call('loadProposals')->assertSee('img/actu-1');
        $review = MediaAltReview::query()->where('source_key', 'img/actu-1')->firstOrFail();
        $component->call('edit', $review->id)->assertSet('alt', $review->proposed_alt)
            ->set('alt', '')->call('validateReview')->assertHasErrors('alt')
            ->set('alt', 'Groupe de participantes devant une banderole lors d’une activité du réseau')->call('validateReview')->assertHasNoErrors();
        $this->assertSame(AltReviewStatus::Validated, $review->fresh()->status);
        $this->assertSame('Groupe de participantes devant une banderole lors d’une activité du réseau', $review->media->fresh()->alt);

        $other = MediaAltReview::query()->where('status', 'proposed')->first();
        $component->call('reject', $other->id);
        $this->assertSame(AltReviewStatus::Rejected, $other->fresh()->status);
    }

    public function test_un_rapporteur_en_lecture_seule_ne_peut_pas_decider(): void
    {
        $this->load();
        $review = MediaAltReview::query()->first();
        $manager = $this->account('member-manager');
        $this->assertTrue($manager->can('media.view'));
        $this->assertFalse($manager->can('media.upload'));
        Livewire::actingAs($manager)->test(AltReview::class)->assertDontSee('Charger les propositions')->assertDontSee('Relire et valider')
            ->call('edit', $review->id)->assertForbidden();
        Livewire::actingAs($manager)->test(AltReview::class)->call('reject', $review->id)->assertForbidden();
        $this->assertSame(AltReviewStatus::Proposed, $review->fresh()->status);
    }

    public function test_acces_a_l_ecran_selon_le_role(): void
    {
        $this->actingAs($this->account('viewer'))->get(route('admin.media.alt'))->assertOk();
        auth()->logout();
        $this->get(route('admin.media.alt'))->assertRedirect();
    }

    public function test_export_csv(): void
    {
        $this->load();
        $response = $this->actingAs($this->account('editor'))->get(route('admin.media.alt.export'))->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBFsource_key;image;statut", $csv);
        $this->assertSame(51, substr_count(rtrim($csv), "\n") + 1, 'en-tête + 50 lignes');
        $this->assertStringContainsString('img/actu-1', $csv);
        $this->assertStringContainsString('À valider', $csv);
    }

    public function test_commande_load_remplit_seulement_la_file(): void
    {
        $this->artisan('besyp:alt-proposals --load')->assertSuccessful();
        $this->assertSame(50, MediaAltReview::query()->count());
        $this->assertSame(50, Media::query()->where(fn ($q) => $q->whereNull('alt')->orWhere('alt', ''))->count());
    }
}
