<?php

declare(strict_types=1);

namespace Tests\Feature\Phase5;

use App\Models\Redirect;
use App\Services\Seo\RedirectResolver;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;

/** TP-SEO : normalisation des adresses et redirections (SRS-SEO-12 et -19, plan 5.4). */
class RedirectsTest extends Phase5TestCase
{
    /** Requête sans normalisation de l'URL par le client de test (qui retire les barres finales). */
    private function hit(string $uri): TestResponse
    {
        return TestResponse::fromBaseResponse($this->app->make(Kernel::class)->handle(Request::create('http://localhost'.$uri)));
    }

    public function test_une_seule_adresse_par_contenu(): void
    {
        $this->hit('/contact/')->assertStatus(301)->assertRedirect('/contact');
        $this->hit('/Contact')->assertStatus(301)->assertRedirect('/contact');
        $this->hit('/QUI-sommes-nous/')->assertStatus(301)->assertRedirect('/qui-sommes-nous');
        $this->hit('/evenements/1er-mars-zero-discrimination/')->assertStatus(301)->assertRedirect('/evenements/1er-mars-zero-discrimination');
        $this->hit('/actualites/')->assertStatus(301)->assertRedirect('/actualites');
        $this->hit('/contact.html')->assertStatus(301)->assertRedirect('/contact');
        $this->hit('//contact')->assertStatus(301);
        $this->hit('/')->assertOk();
    }

    public function test_les_parametres_de_requete_sont_conserves_par_la_redirection(): void
    {
        $this->hit('/contact/?utm_source=x')->assertStatus(301)->assertRedirect('/contact?utm_source=x');
    }

    public function test_adresse_inconnue_reste_404_sans_redirection(): void
    {
        $this->hit('/page-inconnue/')->assertNotFound();
        $this->hit('/Page-Inconnue')->assertNotFound();
        $this->hit('/inconnue.html')->assertNotFound();
    }

    public function test_anciennes_adresses_du_statique_et_de_wordpress(): void
    {
        $this->hit('/index.html')->assertStatus(301)->assertRedirect('/');
        $this->hit('/qui-sommes-nous.html')->assertStatus(301)->assertRedirect('/qui-sommes-nous');
        $this->hit('/Qui-Sommes-Nous.HTML')->assertStatus(301)->assertRedirect('/qui-sommes-nous');
        $this->hit('/page-devenir-membre')->assertStatus(301)->assertRedirect('/devenir-membre');
        $this->hit('/event/festival-des-identites-et-cultures-msg')->assertStatus(301)->assertRedirect('/evenements/festival-identites-cultures');
        $this->assertGreaterThanOrEqual(21, Redirect::query()->count());
    }

    public function test_compteur_de_passages(): void
    {
        $this->hit('/qui-sommes-nous.html');
        $this->hit('/qui-sommes-nous.html');
        $rule = Redirect::query()->where('from_path', '/qui-sommes-nous.html')->first();
        $this->assertSame(2, $rule->hits);
        $this->assertNotNull($rule->last_hit_at);
    }

    public function test_les_chaines_sont_suivies_jusqu_a_la_cible_finale(): void
    {
        Redirect::query()->create(['from_path' => '/ancien', 'to_path' => '/intermediaire', 'status_code' => 301]);
        Redirect::query()->create(['from_path' => '/intermediaire', 'to_path' => '/contact', 'status_code' => 301]);
        $this->hit('/ancien')->assertStatus(301)->assertRedirect('/contact');
    }

    public function test_redirection_temporaire_et_adresse_disparue_410(): void
    {
        Redirect::query()->create(['from_path' => '/temporaire', 'to_path' => '/contact', 'status_code' => 302]);
        Redirect::query()->create(['from_path' => '/supprimee', 'to_path' => '/', 'status_code' => 410]);
        $this->hit('/temporaire')->assertStatus(302)->assertRedirect('/contact');
        $this->hit('/supprimee')->assertStatus(410);
    }

    public function test_regle_inactive_ignoree(): void
    {
        Redirect::query()->create(['from_path' => '/inactive', 'to_path' => '/contact', 'status_code' => 301, 'is_active' => false]);
        $this->hit('/inactive')->assertNotFound();
    }

    public function test_departs_normalises_a_l_enregistrement(): void
    {
        $r = Redirect::query()->create(['from_path' => '/Ancienne-Page/', 'to_path' => '/contact', 'status_code' => 301]);
        $this->assertSame('/ancienne-page', $r->from_path);
        $this->hit('/ancienne-page')->assertRedirect('/contact');
    }

    public function test_les_boucles_sont_refusees(): void
    {
        $this->expectException(ValidationException::class);
        Redirect::query()->create(['from_path' => '/a', 'to_path' => '/a', 'status_code' => 301]);
    }

    public function test_les_boucles_indirectes_sont_refusees(): void
    {
        Redirect::query()->create(['from_path' => '/x', 'to_path' => '/y', 'status_code' => 301]);
        $this->expectException(ValidationException::class);
        Redirect::query()->create(['from_path' => '/y', 'to_path' => '/x', 'status_code' => 301]);
    }

    public function test_statut_et_destination_valides(): void
    {
        foreach ([['/s', '/contact', 200], ['/s', 'contact', 301], ['s', '/contact', 301]] as [$from, $to, $status]) {
            try {
                RedirectResolver::assertValid($from, $to, $status);
                $this->fail("règle acceptée à tort : {$from} {$to} {$status}");
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
        RedirectResolver::assertValid('/s', 'https://exemple.org/page', 308);
        RedirectResolver::assertValid('/s', '/', 410);
    }

    public function test_normalisation(): void
    {
        $this->assertSame('/', RedirectResolver::normalize(''));
        $this->assertSame('/', RedirectResolver::normalize('///'));
        $this->assertSame('/a/b', RedirectResolver::normalize('/A//B/'));
        $this->assertSame('/a', RedirectResolver::normalize('/index.php/A'));
        $this->assertSame('/a', RedirectResolver::withoutHtml('/a.html'));
        $this->assertSame('/', RedirectResolver::withoutHtml('/index.html'));
    }

    public function test_le_site_ne_met_pas_de_cookie_sur_une_redirection(): void
    {
        $this->assertSame([], array_keys($this->hit('/contact/')->headers->getCookies()));
    }
}
