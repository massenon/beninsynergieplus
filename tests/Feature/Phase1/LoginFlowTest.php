<?php

namespace Tests\Feature\Phase1;

use App\Http\Middleware\EnsureAdministrator;
use App\Http\Middleware\EnsureTwoFactor;
use App\Http\Middleware\SessionPolicy;
use App\Notifications\Security\NewLoginNotification;
use App\Support\Device;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/** Parcours connexion -> 2FA -> tableau de bord -> déconnexion, et ses garde-fous (THREESTEP B, C, D). */
class LoginFlowTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    private const UA_CHROME_WIN = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36';

    private const UA_FIREFOX_LINUX = 'Mozilla/5.0 (X11; Linux x86_64; rv:121.0) Gecko/20100101 Firefox/121.0';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        RateLimiter::clear('x');
    }

    private function withRealTwoFactor(string $role = 'admin'): array
    {
        $u = $this->account($role, false);
        $secret = app(TwoFactorAuthenticationProvider::class)->generateSecretKey();
        $u->forceFill([
            'two_factor_secret' => encrypt($secret),
            'two_factor_recovery_codes' => encrypt(json_encode(['rec-code-1', 'rec-code-2'])),
            'two_factor_confirmed_at' => now(),
        ])->save();

        return [$u, $secret];
    }

    private function totp(string $secret): string
    {
        return (new Google2FA)->getCurrentOtp($secret);
    }

    public function test_parcours_en_trois_etapes_identifiants_puis_code_puis_tableau_de_bord(): void
    {
        [$u, $secret] = $this->withRealTwoFactor();

        // Étape 1 : identifiants
        $this->post('/connexion', ['email' => $u->email, 'password' => self::PASSWORD])->assertRedirect('/verification-2fa');
        $this->assertGuest();

        // Étape 2 : code TOTP
        $this->post('/verification-2fa', ['code' => $this->totp($secret)])->assertRedirect();
        $this->assertAuthenticatedAs($u);

        // Étape 3 : tableau de bord
        $this->get('/administration')->assertOk()->assertSee('Tableau de bord');
    }

    public function test_un_mauvais_code_ne_connecte_pas(): void
    {
        [$u] = $this->withRealTwoFactor();
        $this->post('/connexion', ['email' => $u->email, 'password' => self::PASSWORD]);
        $this->post('/verification-2fa', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_un_code_de_recuperation_fonctionne_une_seule_fois(): void
    {
        [$u] = $this->withRealTwoFactor();
        $this->post('/connexion', ['email' => $u->email, 'password' => self::PASSWORD]);
        $this->post('/verification-2fa', ['recovery_code' => 'rec-code-1'])->assertRedirect();
        $this->assertAuthenticatedAs($u);
        $this->assertStringNotContainsString('rec-code-1', decrypt($u->fresh()->two_factor_recovery_codes));
    }

    public function test_un_compte_sans_2fa_est_conduit_a_la_configuration(): void
    {
        $u = $this->account('admin', false);
        $this->post('/connexion', ['email' => $u->email, 'password' => self::PASSWORD])->assertRedirect();
        $this->get('/administration')->assertRedirect(route('admin.two-factor.setup'));
    }

    public function test_la_page_de_connexion_ne_revele_rien_et_pas_d_inscription(): void
    {
        $this->get('/connexion')->assertOk()->assertSee('Connexion à l’administration')->assertDontSee('Créer un compte')->assertDontSee('S’inscrire');
    }

    // ---------- déconnexion ----------

    public function test_la_deconnexion_est_en_post_avec_message_et_session_purgee(): void
    {
        $u = $this->account('admin');
        $this->actingAs($u)->get('/deconnexion')->assertStatus(405);
        $this->actingAs($u)->post('/deconnexion')->assertRedirect(route('login'))->assertSessionHas('toast.title', 'Vous êtes déconnecté·e.');
        $this->assertGuest();
    }

    public function test_le_retour_arriere_ne_reaffiche_pas_l_admin_apres_deconnexion(): void
    {
        $u = $this->account('admin');
        $this->assertStringContainsString('no-store', $this->actingAs($u)->get('/administration')->headers->get('Cache-Control'));
        $this->post('/deconnexion');
        $this->app['auth']->forgetGuards();
        $this->get('/administration')->assertRedirect('/connexion');
    }

    // ---------- 2FA ----------

    public function test_on_ne_peut_pas_desactiver_sa_propre_2fa(): void
    {
        $u = $this->account('super-admin');
        $this->actingAs($u)->withSession(['auth.password_confirmed_at' => time()])->delete('/compte/2fa')->assertForbidden();
        $this->assertTrue($u->fresh()->hasTwoFactorEnabled());
    }

    // ---------- nouvelle connexion ----------

    public function test_premiere_connexion_ne_notifie_pas_mais_un_nouvel_appareil_oui(): void
    {
        Notification::fake();
        $u = $this->account('admin', false);

        $this->withHeader('User-Agent', self::UA_CHROME_WIN)->post('/connexion', ['email' => $u->email, 'password' => self::PASSWORD]);
        Notification::assertNothingSent();
        $this->assertSame(1, $u->knownDevices()->count());

        $this->post('/deconnexion');
        $this->app['auth']->forgetGuards();

        // Même appareil : rien
        $this->withHeader('User-Agent', self::UA_CHROME_WIN)->post('/connexion', ['email' => $u->email, 'password' => self::PASSWORD]);
        Notification::assertNothingSent();
        $this->post('/deconnexion');
        $this->app['auth']->forgetGuards();

        // Autre navigateur/système : alerte
        $this->withHeader('User-Agent', self::UA_FIREFOX_LINUX)->withServerVariables(['REMOTE_ADDR' => '203.0.113.50'])
            ->post('/connexion', ['email' => $u->email, 'password' => self::PASSWORD]);
        Notification::assertSentTo($u, NewLoginNotification::class, function ($n) {
            return $n->deviceLabel === 'Firefox sur Linux' && $n->ipMasked === '203.0.•.•';
        });
        $this->assertSame(2, $u->knownDevices()->count());
    }

    public function test_le_courriel_de_nouvelle_connexion_ne_contient_pas_de_donnees_personnelles_dans_le_sujet(): void
    {
        $u = $this->account('admin', name: 'Marie Secrète');
        $mail = (new NewLoginNotification('Firefox sur Linux', '203.0.•.•', '08/12/2026 à 10h00'))->toMail($u);
        $this->assertStringNotContainsString('Marie', $mail->subject);
        $this->assertStringNotContainsString($u->email, $mail->subject);
        $this->assertStringContainsString('Firefox sur Linux', implode(' ', $mail->introLines));
        $this->assertStringNotContainsString('203.0.113', implode(' ', $mail->introLines));
    }

    public function test_device_helpers(): void
    {
        $this->assertSame('Chrome sur Windows', Device::label(self::UA_CHROME_WIN));
        $this->assertSame('Firefox sur Linux', Device::label(self::UA_FIREFOX_LINUX));
        $this->assertSame('Navigateur inconnu sur système inconnu', Device::label(null));
        $this->assertSame('203.0.•.•', Device::maskIp('203.0.113.9'));
        $this->assertStringEndsWith(':•:•:•', Device::maskIp('2001:db8:85a3:8d3:1319:8a2e:370:7348'));
        $this->assertNotSame(Device::fingerprint(1, self::UA_CHROME_WIN), Device::fingerprint(2, self::UA_CHROME_WIN));
    }

    // ---------- se souvenir de moi ----------

    public function test_session_restauree_par_cookie_demarre_verrouillee_et_exige_la_2fa(): void
    {
        $u = $this->account('admin', false);
        $login = $this->post('/connexion', ['email' => $u->email, 'password' => self::PASSWORD, 'remember' => '1']);
        $recaller = collect($login->headers->getCookies())->first(fn ($c) => str_starts_with($c->getName(), 'remember_web_'));
        $this->assertNotNull($recaller, 'cookie « se souvenir de moi » émis');
        $days = ($recaller->getExpiresTime() - time()) / 86400;
        $this->assertEqualsWithDelta(config('besyp.remember_days'), $days, 0.1);

        // Nouveau navigateur : seul le cookie recaller est présent
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $u->forceFill(['two_factor_secret' => encrypt('S'), 'two_factor_recovery_codes' => encrypt('[]'), 'two_factor_confirmed_at' => now()])->save();
        $r = $this->withUnencryptedCookie($recaller->getName(), $recaller->getValue())->get('/administration');
        $r->assertRedirect(route('screen.unlock'));
        $this->assertTrue(session('locked'));
        $this->assertTrue(session('needs_2fa_unlock'));
    }

    public function test_deverrouillage_apres_restauration_demande_le_code_2fa(): void
    {
        [$u, $secret] = $this->withRealTwoFactor();
        $state = ['locked' => true, 'needs_2fa_unlock' => true, 'last_activity_at' => now()->getTimestamp()];

        $this->actingAs($u)->withSession($state)->post('/verrouille', ['password' => self::PASSWORD])->assertSessionHasErrors('code');
        $this->actingAs($u)->withSession($state)->post('/verrouille', ['password' => self::PASSWORD, 'code' => '000000'])->assertSessionHasErrors('code');
        $this->actingAs($u)->withSession($state)->post('/verrouille', ['password' => self::PASSWORD, 'code' => $this->totp($secret)])->assertSessionDoesntHaveErrors();
        $this->assertFalse(session('locked', false));
    }

    // ---------- verrouillage 15 minutes ----------

    public function test_verrouillage_a_quinze_minutes_pas_avant(): void
    {
        $u = $this->account('admin');
        $this->assertSame(15, config('besyp.session.admin.lock_after'));

        $this->actingAs($u)->withSession(['last_activity_at' => now()->getTimestamp() - 14 * 60])->get('/administration')->assertOk();
        $this->actingAs($u)->withSession(['last_activity_at' => now()->getTimestamp() - 16 * 60])->get('/administration')->assertRedirect(route('screen.unlock'));
    }

    public function test_page_de_verrouillage_ne_rend_pas_le_contenu_precedent(): void
    {
        $u = $this->account('admin');
        $r = $this->actingAs($u)->withSession(['locked' => true, 'last_activity_at' => now()->getTimestamp()])->get('/verrouille')->assertOk();
        $r->assertSee('Session verrouillée')->assertDontSee('Tableau de bord')->assertDontSee('Chiffres affichés');
    }

    public function test_le_ping_est_protege_et_sans_get(): void
    {
        $this->post('/administration/ping')->assertRedirect('/connexion');
        $this->actingAs($this->account('viewer'))->get('/administration/ping')->assertStatus(405);
    }

    public function test_requete_livewire_sur_session_verrouillee_recoit_423(): void
    {
        $u = $this->account('admin');
        $this->actingAs($u)->withSession(['locked' => true, 'last_activity_at' => now()->getTimestamp()])
            ->get('/administration/utilisateurs', ['X-Livewire' => '1'])->assertStatus(423);
    }

    public function test_les_middlewares_de_securite_sont_rejoues_sur_les_requetes_livewire(): void
    {
        $persistent = Livewire::getPersistentMiddleware();
        foreach ([SessionPolicy::class, EnsureAdministrator::class, EnsureTwoFactor::class] as $class) {
            $this->assertContains($class, $persistent);
        }
        $this->assertTrue(config('livewire.csp_safe'), 'Livewire doit fonctionner sans unsafe-eval');
    }

    public function test_un_compte_desactive_en_cours_de_session_est_refuse(): void
    {
        $u = $this->account('admin');
        $u->forceFill(['is_active' => false])->save();
        $this->actingAs($u)->get('/administration')->assertForbidden();
    }
}
