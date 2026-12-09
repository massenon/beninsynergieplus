<?php

declare(strict_types=1);

namespace Tests\Feature\Phase2;

use App\Models\Article;
use App\Models\Event;
use App\Models\FaqItem;
use App\Models\LegalDocument;
use App\Models\LegalDocumentVersion;
use App\Models\Media;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Program;
use App\Models\Redirect;
use App\Models\Setting;
use App\Models\SocialLink;
use App\Models\Stat;
use App\Models\User;
use App\Services\Import\ContentImporter;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ImportTest extends TestCase
{
    use RefreshDatabase;

    private function runImport(bool $force = false): ContentImporter
    {
        $importer = new ContentImporter;
        $importer->force = $force;
        $this->app->instance(ContentImporter::class, $importer);
        $this->seed(ContentSeeder::class);

        return $importer;
    }

    /** Copie des JSON dans un dossier temporaire et bascule de la configuration. */
    private function tempData(): string
    {
        $dir = sys_get_temp_dir().'/besyp-data-'.uniqid();
        File::copyDirectory((string) config('besyp.content_data_path'), $dir);
        config(['besyp.content_data_path' => $dir]);
        config(['besyp.static_source' => $dir.'/absent']);

        return $dir;
    }

    public function test_un_premier_import_remplit_la_base(): void
    {
        $importer = $this->runImport();

        $this->assertSame(3, Event::query()->count());
        $this->assertSame(7, Page::query()->count());
        $this->assertSame(6, FaqItem::query()->count());
        $this->assertSame(21, Redirect::query()->count());
        $this->assertSame(10, Article::query()->count());
        $this->assertGreaterThan(100, Media::query()->count());
        $this->assertGreaterThan(0, $importer->report->total('created'));
        $this->assertSame(0, $importer->report->total('ignored'));
    }

    public function test_rejouer_l_import_ne_change_rien(): void
    {
        $this->runImport();
        $count = fn () => [Page::count(), PageSection::count(), Event::count(), Media::count(), Article::count(), Stat::count()];
        $before = $count();

        $second = $this->runImport();

        $this->assertSame($before, $count());
        $this->assertSame(0, $second->report->total('created'));
        $this->assertSame(0, $second->report->total('updated'));
        $this->assertSame(0, $second->report->total('ignored'));
        $this->assertGreaterThan(100, $second->report->total('unchanged'));
    }

    public function test_une_fiche_modifiee_par_un_editeur_n_est_jamais_ecrasee(): void
    {
        $dir = $this->tempData();
        $this->runImport();

        $event = Event::query()->where('slug', 'festival-identites-cultures')->firstOrFail();
        $this->assertNull($event->edited_at);
        $event->update(['title' => 'Titre corrigé par un éditeur']);
        $this->assertNotNull($event->fresh()->edited_at);

        $rows = json_decode((string) file_get_contents($dir.'/events.json'), true);
        foreach ($rows as &$row) {
            $row['title'] = 'Titre modifié dans le statique';
        }
        unset($row);
        file_put_contents($dir.'/events.json', json_encode($rows, JSON_UNESCAPED_UNICODE));

        $report = $this->runImport()->report;

        $this->assertSame('Titre corrigé par un éditeur', $event->fresh()->title);
        $this->assertContains('events:event.festival-identites-cultures', $report->ignored);
        $this->assertSame(2, Event::query()->where('title', 'Titre modifié dans le statique')->count(), 'les fiches non éditées sont mises à jour');
    }

    public function test_l_import_ne_marque_jamais_une_fiche_comme_editee_meme_en_la_mettant_a_jour(): void
    {
        $dir = $this->tempData();
        $this->runImport();
        $rows = json_decode((string) file_get_contents($dir.'/events.json'), true);
        $rows[0]['title'] = 'Mise à jour du statique';
        file_put_contents($dir.'/events.json', json_encode($rows, JSON_UNESCAPED_UNICODE));
        $report = $this->runImport()->report;

        $this->assertSame(1, $report->counts['events']['updated']);
        $this->assertSame(0, Event::query()->whereNotNull('edited_at')->count());
        $this->assertSame(0, Page::query()->whereNotNull('edited_at')->count());
        $this->assertSame(0, Article::query()->whereNotNull('edited_at')->count());
    }

    public function test_force_ecrase_une_fiche_editee(): void
    {
        $dir = $this->tempData();
        $this->runImport();
        Event::query()->where('slug', 'festival-identites-cultures')->firstOrFail()->update(['title' => 'Édité']);

        $rows = json_decode((string) file_get_contents($dir.'/events.json'), true);
        $rows[1]['title'] = 'Nouveau titre statique';
        file_put_contents($dir.'/events.json', json_encode($rows, JSON_UNESCAPED_UNICODE));
        $this->runImport(true);

        $event = Event::query()->where('slug', 'festival-identites-cultures')->firstOrFail();
        $this->assertSame('Nouveau titre statique', $event->title);
        $this->assertNull($event->edited_at);
    }

    public function test_une_suppression_dans_le_statique_ne_supprime_rien_et_est_signalee(): void
    {
        $dir = $this->tempData();
        $this->runImport();

        $faq = json_decode((string) file_get_contents($dir.'/faq.json'), true);
        array_pop($faq['items']);
        file_put_contents($dir.'/faq.json', json_encode($faq, JSON_UNESCAPED_UNICODE));
        $report = $this->runImport()->report;

        $this->assertSame(6, FaqItem::query()->count());
        $this->assertContains('faq_items:faq.home.6', $report->orphans);
    }

    public function test_l_import_n_ecrit_aucun_compte_ni_donnee_personnelle(): void
    {
        $users = User::query()->count();
        $this->runImport();

        $this->assertSame($users, User::query()->count());
        foreach (['donations', 'members', 'membership_applications', 'contact_messages', 'newsletter_subscribers', 'consents', 'data_requests'] as $table) {
            $this->assertSame(0, \DB::table($table)->count(), $table);
        }
    }

    public function test_chiffres_officiels_50_associations_creation_2010(): void
    {
        $this->runImport();

        foreach (Stat::query()->where('key', 'associations')->get() as $stat) {
            $this->assertSame(50, $stat->value);
        }
        $years = Stat::query()->where(['key' => 'years', 'scope' => 'home'])->firstOrFail();
        $this->assertSame((int) now()->year - 2010, $years->value);
        $this->assertSame('stats.founded_year', $years->computed_from);
        $this->assertSame(2010, Stat::query()->where('key', 'founded')->firstOrFail()->value);
    }

    public function test_les_articles_sont_tous_en_brouillon_et_gardent_leurs_marqueurs(): void
    {
        $this->runImport();

        $this->assertSame(0, Article::query()->published()->count());
        $this->assertSame(10, Article::query()->where('status', 'draft')->count());

        foreach (['leaders-religieux-et-sante-ensemble-contre-la-stigmatisation', 'droits-humains-et-vih-former-pour-mieux-proteger', 'diner-de-plaidoyer-telethon-2024-un-elan-national'] as $slug) {
            $article = Article::query()->where('slug', $slug)->firstOrFail();
            $this->assertTrue($article->hasPlaceholders(), $slug);
            $this->assertStringContainsString('[À compléter par BESYP', (string) $article->body);
            $this->assertSame('draft', $article->status->value);
            $this->assertNotNull($article->cover_media_id, 'couverture de l\'ancien site');
            $this->assertNotEmpty($article->to_verify);
        }
        $this->assertSame(3, Article::query()->whereNotNull('cover_media_id')->count());
    }

    public function test_le_frontmatter_alimente_le_seo_la_faq_et_les_etiquettes(): void
    {
        $this->runImport();
        $article = Article::query()->where('slug', 'devenir-membre-ou-soutenir-besyp')->firstOrFail();

        $this->assertSame('Devenir membre ou soutenir BESYP : comment agir', $article->meta_title);
        $this->assertLessThanOrEqual(60, mb_strlen((string) $article->meta_title));
        $this->assertLessThanOrEqual(155, mb_strlen((string) $article->meta_description));
        $this->assertCount(3, $article->faq);
        $this->assertSame('Comment devenir membre de BESYP ?', $article->faq[0]['question']);
        $this->assertSame('Vie du réseau', $article->category?->name);
        $this->assertContains('adhésion', $article->tags->pluck('name')->all());
        $this->assertStringNotContainsString('<h1', (string) $article->body, 'le titre vit dans la colonne title');
        $this->assertNull($article->published_at);
    }

    public function test_un_article_edite_n_est_pas_ecrase_par_un_nouvel_import(): void
    {
        $dir = $this->tempData();
        File::copyDirectory((string) config('besyp.articles_path'), $dir.'/articles');
        config(['besyp.articles_path' => $dir.'/articles']);
        $this->runImport();

        $article = Article::query()->where('slug', 'pairs-educateurs-soutien-communautaire')->firstOrFail();
        $article->update(['body' => '<p>Texte final de l\'éditeur</p>']);

        $file = $dir.'/articles/pairs-educateurs-soutien-communautaire.md';
        file_put_contents($file, str_replace('title: "', 'title: "Modifié ', (string) file_get_contents($file)));
        $report = $this->runImport()->report;

        $this->assertSame('<p>Texte final de l\'éditeur</p>', $article->fresh()->body);
        $this->assertContains('articles:article.pairs-educateurs-soutien-communautaire', $report->ignored);
    }

    public function test_les_documents_legaux_ont_une_v1_publiee_et_une_v2_brouillon(): void
    {
        $this->runImport();

        $this->assertSame(3, LegalDocument::query()->count());
        foreach (LegalDocument::query()->with('versions')->get() as $doc) {
            $this->assertCount(2, $doc->versions);
            $this->assertSame('published', $doc->versions[0]->status->value);
            $this->assertSame('draft', $doc->versions[1]->status->value);
            $this->assertSame($doc->versions[0]->id, $doc->published_version_id);
            $this->assertNull($doc->versions[0]->validated_by_label, 'aucune validation inventée');
            $this->assertNotNull($doc->versions[0]->effective_at);
        }
    }

    public function test_les_reseaux_sociaux_generiques_restent_masques(): void
    {
        $this->runImport();

        $this->assertSame(3, SocialLink::query()->count());
        $this->assertSame(0, SocialLink::query()->where('is_visible', true)->count());
    }

    public function test_les_reglages_du_statique_ne_remplacent_pas_un_reglage_modifie(): void
    {
        $this->runImport();
        Setting::put('site.forum_url', 'https://forum.exemple.invalid');

        $this->runImport();

        $this->assertSame('https://forum.exemple.invalid', Setting::get('site.forum_url'));
        $this->assertSame(50, (int) Setting::get('stats.associations_count'));
        $this->assertTrue((bool) Setting::query()->where('key', 'forms.donation_suggested_amounts')->value('is_open_question'));
    }

    public function test_les_textes_importes_portent_les_chiffres_officiels(): void
    {
        $this->runImport();

        $texts = PageSection::query()->get()->map(fn ($s) => json_encode($s->data, JSON_UNESCAPED_UNICODE))
            ->merge(Event::query()->get()->map(fn ($e) => $e->summary.' '.$e->body.' '.$e->seo_description))
            ->merge(FaqItem::query()->pluck('answer'))
            ->merge(Page::query()->pluck('seo_description'))
            ->merge(Program::query()->get()->map(fn ($p) => $p->description.' '.json_encode($p->items, JSON_UNESCAPED_UNICODE)))
            ->implode(' ');

        $this->assertStringNotContainsString('20 associations', $texts);
        // ADR-31 amendé : jetons remplacés au rendu par les réglages modifiables, pas de nombre figé en base
        $this->assertStringContainsString('[[associations]] associations', $texts);
        $this->assertDoesNotMatchRegularExpression('/(?<!\d)14\+/u', $texts);
        $this->assertStringContainsString('[[years]]+', $texts);
        $this->assertStringContainsString('1er Août 2012', $texts, 'les dates historiques ne sont pas touchées');
    }

    public function test_une_fiche_editee_garde_son_texte_et_les_autres_sont_corrigees(): void
    {
        $this->runImport();
        $item = FaqItem::query()->firstOrFail();
        $item->update(['answer' => '<p>Texte de l’éditeur : 20 associations</p>']);
        $before = PageSection::query()->count();

        $report = $this->runImport()->report;

        $this->assertSame('<p>Texte de l’éditeur : 20 associations</p>', $item->fresh()->answer);
        $this->assertSame($before, PageSection::query()->count());
        $this->assertSame(0, $report->total('updated'));
    }

    public function test_une_base_importee_avant_la_correction_est_mise_a_jour_sauf_fiches_editees(): void
    {
        $this->runImport();
        $other = FaqItem::query()->where('answer', 'like', '%[[associations]] associations%')->first();
        $this->assertNotNull($other);
        // simule une ancienne importation (texte et empreinte d'avant la correction)
        $other->forceFill(['answer' => str_replace('[[associations]] associations', '20 associations', $other->answer), 'source_hash' => 'ancien'])->saveQuietly();

        $this->runImport();

        $this->assertStringContainsString('[[associations]] associations', $other->fresh()->answer);
    }

    public function test_aucun_marqueur_a_completer_dans_les_contenus_publies(): void
    {
        $this->runImport();

        $published = collect()
            ->merge(PageSection::query()->get()->map(fn ($s) => json_encode($s->data, JSON_UNESCAPED_UNICODE)))
            ->merge(Event::query()->get()->map(fn ($e) => $e->body))
            ->merge(FaqItem::query()->pluck('answer'))
            ->merge(LegalDocumentVersion::query()->where('status', 'published')->pluck('body'))
            ->merge(Article::query()->whereNotNull('published_at')->pluck('body'))
            ->implode(' ');

        $this->assertStringNotContainsString('À compléter', $published);
    }

    public function test_le_rapport_liste_les_avertissements_d_import(): void
    {
        $report = $this->runImport()->report;

        $this->assertNotEmpty($report->warnings);
    }
}
