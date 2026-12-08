<?php

namespace Tests\Feature\Phase1;

use App\Livewire\Admin\Account\Profile;
use App\Livewire\Admin\Account\Sessions;
use App\Livewire\Admin\Notifications\Index as NotificationsIndex;
use App\Notifications\Security\PasswordChangedNotification;
use App\Notifications\Security\RepeatedLoginFailuresNotification;
use Illuminate\Auth\Events\Failed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class AccountPagesTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    private function dbSession(string $id, int $userId, string $ua = 'Mozilla/5.0 (Windows NT 10.0) Chrome/120 Safari/537', string $ip = '203.0.113.9'): void
    {
        DB::table('sessions')->insert(['id' => $id, 'user_id' => $userId, 'ip_address' => $ip, 'user_agent' => $ua, 'payload' => '', 'last_activity' => time()]);
    }

    public function test_les_pages_du_compte_sont_accessibles_a_tous_les_roles_d_administration(): void
    {
        foreach (['super-admin', 'admin', 'editor', 'member-manager', 'viewer'] as $role) {
            $u = $this->account($role);
            foreach (['/administration/compte', '/administration/compte/sessions', '/administration/notifications'] as $uri) {
                $this->actingAs($u)->get($uri)->assertOk();
            }
        }
    }

    public function test_changer_le_mot_de_passe_exige_l_actuel_et_la_politique(): void
    {
        Notification::fake();
        $u = $this->account('editor', name: 'Éric Éditeur');
        Livewire::actingAs($u)->test(Profile::class)
            ->set('current_password', 'faux')->set('password', 'Nouveau-Mdp-2026-Zq')->set('password_confirmation', 'Nouveau-Mdp-2026-Zq')
            ->call('changePassword')->assertHasErrors('current_password');
        Livewire::actingAs($u)->test(Profile::class)
            ->set('current_password', self::PASSWORD)->set('password', 'court')->set('password_confirmation', 'court')
            ->call('changePassword')->assertHasErrors('password');
        Livewire::actingAs($u)->test(Profile::class)
            ->set('current_password', self::PASSWORD)->set('password', self::PASSWORD)->set('password_confirmation', self::PASSWORD)
            ->call('changePassword')->assertHasErrors('password'); // historique
        $this->assertTrue(Hash::check(self::PASSWORD, $u->fresh()->password));
    }

    public function test_changement_reussi_ferme_les_autres_sessions_et_notifie(): void
    {
        Notification::fake();
        $u = $this->account('editor');
        $this->dbSession('autre-1', $u->id);
        $this->dbSession('autre-2', $u->id);
        Livewire::actingAs($u)->test(Profile::class)
            ->set('current_password', self::PASSWORD)->set('password', 'Nouveau-Mdp-2026-Zq')->set('password_confirmation', 'Nouveau-Mdp-2026-Zq')
            ->call('changePassword')->assertHasNoErrors()->assertDispatched('toast')->assertSet('password', '');
        $this->assertSame(0, DB::table('sessions')->where('user_id', $u->id)->count());
        $this->assertTrue(Hash::check('Nouveau-Mdp-2026-Zq', $u->fresh()->password));
        Notification::assertSentTo($u, PasswordChangedNotification::class);
    }

    public function test_le_changement_de_mot_de_passe_est_limite_en_debit(): void
    {
        $u = $this->account('editor');
        $c = Livewire::actingAs($u)->test(Profile::class)->set('password', 'Nouveau-Mdp-2026-Zq')->set('password_confirmation', 'Nouveau-Mdp-2026-Zq');
        foreach (range(1, 5) as $i) {
            $c->set('current_password', 'faux'.$i)->call('changePassword');
        }
        $c->set('current_password', self::PASSWORD)->call('changePassword')->assertHasErrors('current_password');
        $this->assertTrue(Hash::check(self::PASSWORD, $u->fresh()->password));
    }

    public function test_renommer_son_profil(): void
    {
        $u = $this->account('viewer');
        Livewire::actingAs($u)->test(Profile::class)->set('name', 'Nouveau Nom')->call('saveName')->assertHasNoErrors();
        $this->assertSame('Nouveau Nom', $u->fresh()->name);
        Livewire::actingAs($u)->test(Profile::class)->set('name', '')->call('saveName')->assertHasErrors('name');
    }

    // ---------- sessions ----------

    public function test_la_liste_ne_montre_que_mes_sessions_avec_ip_tronquee(): void
    {
        $u = $this->account('editor');
        $other = $this->account('admin');
        $this->dbSession('mine-1', $u->id);
        $this->dbSession('theirs-1', $other->id, ip: '198.51.100.77');
        $r = Livewire::actingAs($u)->test(Sessions::class)->assertSee('Chrome sur Windows')->assertSee('203.0.•.•')->assertDontSee('203.0.113.9');
        $r->assertDontSee('198.51');
        $this->assertCount(1, $r->viewData('sessions'));
    }

    public function test_je_ne_peux_pas_fermer_la_session_d_un_autre_compte(): void
    {
        $u = $this->account('editor');
        $other = $this->account('admin');
        $this->dbSession('theirs-1', $other->id);
        Livewire::actingAs($u)->test(Sessions::class)->call('revoke', 'theirs-1');
        $this->assertDatabaseHas('sessions', ['id' => 'theirs-1']);
    }

    public function test_fermer_une_de_mes_sessions(): void
    {
        $u = $this->account('editor');
        $this->dbSession('mine-2', $u->id);
        Livewire::actingAs($u)->test(Sessions::class)->call('revoke', 'mine-2')->assertDispatched('toast');
        $this->assertDatabaseMissing('sessions', ['id' => 'mine-2']);
    }

    public function test_fermer_toutes_les_autres_exige_le_mot_de_passe_et_garde_la_courante(): void
    {
        $u = $this->account('editor');
        $other = $this->account('admin');
        $this->dbSession('mine-a', $u->id);
        $this->dbSession('mine-b', $u->id);
        $this->dbSession('theirs', $other->id);

        $c = Livewire::actingAs($u)->test(Sessions::class)->call('revokeOthers')->assertDispatched('confirm-password-required');
        $this->assertDatabaseHas('sessions', ['id' => 'mine-a']);

        $this->confirmed();
        $c->call('revokeOthers');
        $this->assertSame(0, DB::table('sessions')->where('user_id', $u->id)->count());
        $this->assertDatabaseHas('sessions', ['id' => 'theirs']);
    }

    // ---------- notifications ----------

    private function notify($user, string $title = 'Titre', bool $read = false): DatabaseNotification
    {
        return $user->notifications()->create([
            'id' => (string) \Str::uuid(), 'type' => 'test', 'data' => ['title' => $title, 'body' => 'Corps', 'url' => url('/administration')],
            'read_at' => $read ? now() : null,
        ]);
    }

    public function test_compteur_de_la_cloche_json(): void
    {
        $u = $this->account('editor');
        $this->notify($u);
        $this->notify($u, read: true);
        $this->actingAs($u)->getJson('/administration/notifications/compteur')->assertOk()->assertExactJson(['unread' => 1]);
    }

    public function test_l_interrogation_de_la_cloche_ne_prolonge_pas_la_session(): void
    {
        $u = $this->account('editor');
        $past = now()->getTimestamp() - 120;
        $this->actingAs($u)->withSession(['last_activity_at' => $past])
            ->getJson('/administration/notifications/compteur', ['X-Poll' => '1'])->assertOk();
        $this->assertSame($past, session('last_activity_at'));

        $this->actingAs($u)->withSession(['last_activity_at' => $past])->post('/administration/ping')->assertNoContent();
        $this->assertGreaterThan($past, session('last_activity_at'));
    }

    public function test_marquer_lu_et_tout_marquer_lu_limites_a_mon_compte(): void
    {
        $u = $this->account('editor');
        $other = $this->account('admin');
        $mine = $this->notify($u);
        $theirs = $this->notify($other);
        Livewire::actingAs($u)->test(NotificationsIndex::class)->call('markRead', $theirs->id);
        $this->assertNull($theirs->fresh()->read_at);
        Livewire::actingAs($u)->test(NotificationsIndex::class)->call('markRead', $mine->id);
        $this->assertNotNull($mine->fresh()->read_at);

        $this->notify($u);
        $this->actingAs($u)->post('/administration/notifications/tout-lire')->assertRedirect();
        $this->assertSame(0, $u->unreadNotifications()->count());
        $this->assertSame(1, $other->unreadNotifications()->count());
    }

    public function test_ouvrir_la_notification_d_un_autre_est_refuse(): void
    {
        $other = $this->account('admin');
        $n = $this->notify($other);
        $this->actingAs($this->account('editor'))->post("/administration/notifications/{$n->id}/ouvrir")->assertNotFound();
    }

    public function test_ouvrir_ne_redirige_que_vers_une_adresse_interne(): void
    {
        $u = $this->account('editor');
        $n = $u->notifications()->create(['id' => (string) \Str::uuid(), 'type' => 't', 'data' => ['title' => 'x', 'url' => 'https://evil.example/phish']]);
        $this->actingAs($u)->post("/administration/notifications/{$n->id}/ouvrir")->assertRedirect(route('admin.notifications.index'));
        $this->assertNotNull($n->fresh()->read_at);
    }

    public function test_filtre_non_lues_et_etat_vide(): void
    {
        $u = $this->account('editor');
        Livewire::actingAs($u)->test(NotificationsIndex::class)->assertSee('Vous êtes à jour.');
        $this->notify($u, 'Lue', true);
        $this->notify($u, 'Nouvelle');
        Livewire::actingAs($u)->test(NotificationsIndex::class)->set('filter', 'unread')->assertSee('Nouvelle')->assertDontSee('Lue')->assertSee('Non lu');
    }

    public function test_alerte_apres_dix_echecs_de_connexion(): void
    {
        Notification::fake();
        $sa = $this->account('super-admin');
        $viewer = $this->account('viewer');
        foreach (range(1, 10) as $i) {
            RateLimiter::clear('x');
            event(new Failed('web', $viewer, ['email' => $viewer->email, 'password' => 'x']));
        }
        Notification::assertSentToTimes($sa, RepeatedLoginFailuresNotification::class, 1);
        Notification::assertNotSentTo($viewer, RepeatedLoginFailuresNotification::class);
    }
}
