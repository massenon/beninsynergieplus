<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;
use Tests\TestCase;

/** Contre-mesures de l'audit besypo applicables en phase 0 (SECURITE_LOGIN §1). */
class SecurityBaselineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        RateLimiter::clear('x');
    }

    private function admin(string $role = 'admin', bool $twoFactor = true): User
    {
        $u = User::create(['name' => 'Test Admin', 'email' => "$role@example.invalid", 'password' => 'Zx9!kQ7mPw2Lr']);
        $u->forceFill(['email_verified_at' => now()])->save();
        $u->assignRole($role);
        if ($twoFactor) {
            $u->forceFill(['two_factor_secret' => encrypt('SECRET'), 'two_factor_recovery_codes' => encrypt('[]'), 'two_factor_confirmed_at' => now()])->save();
        }

        return $u;
    }

    public function test_pas_de_suppression_ou_ecriture_par_get(): void
    {
        foreach (Route::getRoutes() as $route) {
            if (! in_array('GET', $route->methods(), true)) {
                continue;
            }
            $uri = $route->uri();
            $this->assertDoesNotMatchRegularExpression('#(delete|supprimer|destroy|remove|change)#i', $uri, "Route GET suspecte : $uri");
        }
    }

    public function test_aucune_route_d_inscription_publique(): void
    {
        $this->assertFalse(Features::enabled(Features::registration()));
        $this->assertFalse(Route::has('register'));
        foreach (['register', 'inscription', 'administration/inscription'] as $uri) {
            $this->assertContains($this->post("/$uri")->status(), [404, 405]);
        }
    }

    public function test_toutes_les_routes_admin_exigent_une_session(): void
    {
        $prefix = config('besyp.admin_prefix');
        $checked = 0;
        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), $prefix)) {
                continue;
            }
            $method = $route->methods()[0];
            $uri = '/'.preg_replace('#\{[^}]+\}#', '1', $route->uri());
            $status = $this->call($method, $uri)->status();
            $this->assertContains($status, [302, 401, 419], "$method $uri accessible sans session ($status)");
            $checked++;
        }
        $this->assertGreaterThan(0, $checked);
    }

    public function test_2fa_obligatoire_pour_l_administration(): void
    {
        $u = $this->admin('admin', twoFactor: false);

        $this->actingAs($u)->get('/administration')->assertRedirect(route('admin.two-factor.setup'));
        // L'écran de configuration lui-même reste atteignable (après confirmation du mot de passe)
        $this->actingAs($u)->withSession(['auth.password_confirmed_at' => time()])->get('/administration/securite/2fa')->assertOk();
    }

    public function test_administrateur_avec_2fa_accede_au_tableau_de_bord(): void
    {
        $this->actingAs($this->admin())->get('/administration')->assertOk()->assertSee('Tableau de bord');
    }

    public function test_le_role_membre_n_ouvre_pas_l_administration(): void
    {
        $u = User::create(['name' => 'Membre', 'email' => 'm@example.invalid', 'password' => 'Zx9!kQ7mPw2Lr']);
        $u->assignRole('membre');
        $this->actingAs($u)->get('/administration')->assertForbidden();
    }

    public function test_compte_inactif_ne_se_connecte_pas_et_message_neutre(): void
    {
        $u = $this->admin();
        $u->forceFill(['is_active' => false])->save();

        $inactive = $this->from('/connexion')->post('/connexion', ['email' => $u->email, 'password' => 'Zx9!kQ7mPw2Lr']);
        $unknown = $this->from('/connexion')->post('/connexion', ['email' => 'inconnu@example.invalid', 'password' => 'Zx9!kQ7mPw2Lr']);

        // Même message neutre, même statut : on ne révèle ni l'existence ni l'état du compte
        $inactive->assertSessionHasErrors(['email' => trans('auth.failed')]);
        $unknown->assertSessionHasErrors(['email' => trans('auth.failed')]);
        $this->assertGuest();
        $this->assertSame($inactive->getStatusCode(), $unknown->getStatusCode());
    }

    public function test_limitation_des_tentatives_de_connexion(): void
    {
        $last = null;
        for ($i = 0; $i < 6; $i++) {
            $last = $this->post('/connexion', ['email' => 'a@example.invalid', 'password' => 'mauvais']);
        }
        $last->assertStatus(429);
    }

    public function test_reponse_neutre_au_mot_de_passe_oublie(): void
    {
        $this->admin();
        $known = $this->post('/mot-de-passe/oublie', ['email' => 'admin@example.invalid']);
        $unknown = $this->post('/mot-de-passe/oublie', ['email' => 'rien@example.invalid']);

        $this->assertSame($known->getStatusCode(), $unknown->getStatusCode());
        $this->assertSame($known->headers->get('Location'), $unknown->headers->get('Location'));
    }

    public function test_jeton_de_reinitialisation_a_usage_unique(): void
    {
        $u = $this->admin();
        $token = app('auth.password.broker')->createToken($u);
        $payload = ['token' => $token, 'email' => $u->email, 'password' => 'Nouveau-Mdp-2026x', 'password_confirmation' => 'Nouveau-Mdp-2026x'];

        $this->post('/mot-de-passe/reinitialiser', $payload)->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('Nouveau-Mdp-2026x', $u->fresh()->password));

        // Second usage du même jeton : refusé
        $this->post('/mot-de-passe/reinitialiser', ['password' => 'Autre-Mdp-2026yz', 'password_confirmation' => 'Autre-Mdp-2026yz'] + $payload)
            ->assertSessionHasErrors('email');
        $this->assertFalse(Hash::check('Autre-Mdp-2026yz', $u->fresh()->password));
    }

    public function test_politique_de_mot_de_passe(): void
    {
        $u = $this->admin();
        foreach (['court1A', 'toutenminuscules12', 'admin-Zx9-secret1A' /* contient « admin » */] as $bad) {
            $token = app('auth.password.broker')->createToken($u);
            $this->post('/mot-de-passe/reinitialiser', ['token' => $token, 'email' => $u->email, 'password' => $bad, 'password_confirmation' => $bad])
                ->assertSessionHasErrors('password');
        }
    }

    public function test_verrouillage_apres_inactivite(): void
    {
        $u = $this->admin();
        $idle = (config('besyp.session.admin.lock_after') + 1) * 60;

        $this->actingAs($u)->withSession(['last_activity_at' => now()->getTimestamp() - $idle])
            ->get('/administration')->assertRedirect(route('screen.unlock'));
        // Requête Livewire / JSON : 423
        $this->actingAs($u)->withSession(['locked' => true, 'last_activity_at' => now()->getTimestamp()])
            ->getJson('/administration')->assertStatus(423);
    }

    public function test_deverrouillage_par_mot_de_passe(): void
    {
        $u = $this->admin();
        $this->actingAs($u)->withSession(['locked' => true, 'last_activity_at' => now()->getTimestamp()])
            ->post('/verrouille', ['password' => 'mauvais'])->assertSessionHasErrors('password');
        $this->actingAs($u)->withSession(['locked' => true, 'last_activity_at' => now()->getTimestamp()])
            ->post('/verrouille', ['password' => 'Zx9!kQ7mPw2Lr'])->assertRedirect();
    }

    public function test_expiration_de_session(): void
    {
        $u = $this->admin();
        $idle = (config('besyp.session.admin.expire_after') + 1) * 60;

        $this->actingAs($u)->withSession(['last_activity_at' => now()->getTimestamp() - $idle])
            ->get('/administration')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_politique_de_session_configuree(): void
    {
        $this->assertSame(15, config('besyp.session.admin.lock_after'));
        $this->assertSame(30, config('besyp.session.admin.expire_after'));
        $this->assertSame(15, config('besyp.session.member.lock_after'));
        $this->assertSame(60, config('besyp.session.member.expire_after'));
    }

    public function test_noindex_et_no_store_sur_l_admin_et_l_authentification(): void
    {
        foreach (['/connexion', '/mot-de-passe/oublie'] as $uri) {
            $r = $this->get($uri)->assertOk();
            $this->assertStringContainsString('noindex', $r->headers->get('X-Robots-Tag'));
            $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
            $this->assertStringContainsString('noindex', $r->getContent());
        }
        $r = $this->actingAs($this->admin())->get('/administration')->assertOk();
        $this->assertStringContainsString('noindex', $r->headers->get('X-Robots-Tag'));
        $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
        $this->assertStringContainsString('<meta name="robots" content="noindex', $r->getContent());
    }

    public function test_en_tetes_de_securite_et_csp_a_nonce(): void
    {
        $r = $this->get('/contact')->assertOk();
        $this->assertSame('nosniff', $r->headers->get('X-Content-Type-Options'));
        $this->assertSame('DENY', $r->headers->get('X-Frame-Options'));
        $this->assertSame('strict-origin-when-cross-origin', $r->headers->get('Referrer-Policy'));
        $this->assertStringContainsString('camera=()', $r->headers->get('Permissions-Policy'));
        $csp = $r->headers->get('Content-Security-Policy');
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-[A-Za-z0-9+\\/=]+'/", $csp);
        $this->assertStringNotContainsString('unsafe-inline', $csp);
        $this->assertStringNotContainsString('unsafe-eval', $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        // le nonce de l'en-tête est celui des balises <script>
        preg_match('/nonce-([A-Za-z0-9+\\/=]+)/', $csp, $m);
        $this->assertStringContainsString('nonce="'.$m[1].'"', $r->getContent());
    }

    public function test_le_site_public_ne_cree_aucune_session(): void
    {
        $r = $this->get('/contact')->assertOk();
        $names = collect($r->headers->getCookies())->map->getName()->all();
        $this->assertSame([], $names, 'Le visiteur public ne doit recevoir aucun cookie.');
    }

    public function test_html_public_lang_main_et_lien_d_evitement(): void
    {
        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('<html lang="fr">', $html);
        $this->assertSame(1, substr_count($html, '<main'));
        $this->assertStringContainsString('href="#contenu"', $html);
        $this->assertStringNotContainsString('user-scalable', $html);
        $this->assertStringNotContainsString('maximum-scale', $html);
    }

    public function test_fichiers_sensibles_non_servis(): void
    {
        foreach (['/.env', '/.env.example', '/composer.json', '/composer.lock', '/artisan', '/storage/logs/laravel.log', '/vendor/autoload.php', '/.git/config', '/phpunit.xml'] as $uri) {
            $this->assertContains($this->get($uri)->status(), [404, 403], "$uri est servi");
        }
        // Le répertoire web ne contient aucun fichier sensible
        // robots.txt et sitemap.xml sont dynamiques : aucun fichier statique ne doit les masquer
        foreach (['robots.txt', 'sitemap.xml'] as $f) {
            $this->assertFileDoesNotExist(public_path($f));
        }
        foreach (['.env', 'composer.json', 'artisan', 'phpunit.xml'] as $f) {
            $this->assertFileDoesNotExist(public_path($f));
        }
    }

    public function test_robots_et_sitemap_dynamiques(): void
    {
        // Hors production, robots.txt interdit tout (SRS-SEO-11) ; le contenu de production est testé dans Phase5
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /', false);
        $this->app['env'] = 'production';
        $robots = $this->get('/robots.txt')->assertOk();
        $this->assertStringContainsString('Disallow: /administration', $robots->getContent());
        $this->assertStringContainsString('Sitemap:', $robots->getContent());
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function test_pages_d_erreur_au_design(): void
    {
        $this->get('/page-qui-n-existe-pas')->assertNotFound()->assertSee('Page introuvable');
        $this->get('/administration')->assertRedirect(route('login'));
        $u = User::create(['name' => 'Membre', 'email' => 'm2@example.invalid', 'password' => 'Zx9!kQ7mPw2Lr']);
        $u->assignRole('membre');
        $this->actingAs($u)->get('/administration')->assertForbidden()->assertSee('Accès refusé');
        foreach ([403, 404, 419, 429, 500, 503] as $code) {
            $this->assertFileExists(resource_path("views/errors/$code.blade.php"));
        }
    }

    public function test_cookie_de_session_httponly_samesite(): void
    {
        $this->assertTrue(config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
        $this->assertSame('database', env('SESSION_DRIVER_EXPECTED', 'database'));
    }

    public function test_conservation_illimitee_par_defaut(): void
    {
        foreach (config('besyp.retention') as $key => $value) {
            $this->assertNull($value, "retention.$key doit rester illimitée (null) par défaut");
        }
    }

    public function test_se_souvenir_de_moi_court(): void
    {
        $this->assertSame(config('besyp.remember_days') * 1440, config('auth.guards.web.remember'));
        $this->assertLessThanOrEqual(30, config('besyp.remember_days'));
    }

    public function test_aucune_ecriture_par_get_dans_les_controleurs_admin(): void
    {
        $this->assertFalse(collect(Route::getRoutes())->contains(fn ($r) => in_array('GET', $r->methods()) && str_contains($r->uri(), 'administration') && preg_match('#delete|destroy|supprimer#i', $r->uri())));
    }
}
