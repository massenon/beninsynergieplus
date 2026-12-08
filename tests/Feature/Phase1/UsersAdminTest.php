<?php

namespace Tests\Feature\Phase1;

use App\Livewire\Admin\ConfirmPassword;
use App\Livewire\Admin\Users\Index;
use App\Models\User;
use App\Models\UserInvitation;
use App\Notifications\Security\AccountInvitationNotification;
use App\Notifications\Security\RoleChangedNotification;
use App\Notifications\Security\TwoFactorResetNotification;
use App\Services\UserAdministration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class UsersAdminTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Notification::fake();
    }

    // ---------- accès par rôle (RP-07 : 403, pas 404 ni redirection silencieuse) ----------

    public function test_matrice_role_route_pour_utilisateurs_et_roles(): void
    {
        $expect = ['super-admin' => 200, 'admin' => 200, 'editor' => 403, 'member-manager' => 403, 'viewer' => 403];
        foreach ($expect as $role => $status) {
            $u = $this->account($role);
            $this->actingAs($u)->get('/administration/utilisateurs')->assertStatus($status);
            $this->actingAs($u)->get('/administration/roles')->assertStatus($status);
        }
    }

    public function test_un_membre_n_atteint_pas_la_page(): void
    {
        $this->actingAs($this->account('membre', false))->get('/administration/utilisateurs')->assertForbidden();
    }

    public function test_un_non_connecte_est_redirige(): void
    {
        $this->get('/administration/utilisateurs')->assertRedirect('/connexion');
    }

    public function test_un_lecteur_ne_peut_pas_monter_le_composant(): void
    {
        Livewire::actingAs($this->account('viewer'))->test(Index::class)->assertForbidden();
    }

    // ---------- invitations ----------

    public function test_inviter_cree_l_invitation_et_envoie_le_lien(): void
    {
        $admin = $this->account('super-admin');
        Livewire::actingAs($admin)->test(Index::class)
            ->set('invite.name', 'Nouvelle Personne')->set('invite.email', 'Nouvelle@Example.invalid')->set('invite.role', 'editor')
            ->call('sendInvitation')->assertHasNoErrors()->assertDispatched('close-modal')->assertDispatched('toast');

        $inv = UserInvitation::firstOrFail();
        $this->assertSame('nouvelle@example.invalid', $inv->email);
        $this->assertSame('editor', $inv->role);
        $this->assertSame(64, strlen($inv->token_hash));
        Notification::assertSentOnDemand(AccountInvitationNotification::class);
        $this->assertSame(0, User::where('email', 'nouvelle@example.invalid')->count());
    }

    public function test_le_jeton_n_est_jamais_stocke_en_clair(): void
    {
        [$inv, $link] = UserInvitation::issue('A B', 'ab@example.invalid', 'viewer', null);
        parse_str((string) parse_url($link, PHP_URL_QUERY), $q);
        $this->assertNotSame($q['token'], $inv->token_hash);
        $this->assertTrue($inv->matches($q['token']));
        $this->assertDatabaseMissing('user_invitations', ['token_hash' => $q['token']]);
    }

    public function test_un_administrateur_ne_peut_pas_inviter_un_role_prive(): void
    {
        $admin = $this->account('admin');
        $c = Livewire::actingAs($admin)->test(Index::class)
            ->set('invite.name', 'Pirate Test')->set('invite.email', 'p@example.invalid')->set('invite.role', 'super-admin')
            ->call('sendInvitation');
        // Le rôle privilégié passe d'abord par la confirmation du mot de passe, puis le service refuse
        $this->confirmed();
        $c->call('sendInvitation')->assertHasErrors('invite.email');
        $this->assertSame(0, UserInvitation::count());
    }

    public function test_un_administrateur_peut_inviter_un_editeur_sans_mot_de_passe(): void
    {
        Livewire::actingAs($this->account('admin'))->test(Index::class)
            ->set('invite.name', 'Éditrice Test')->set('invite.email', 'ed@example.invalid')->set('invite.role', 'editor')
            ->call('sendInvitation')->assertHasNoErrors()->assertNotDispatched('confirm-password-required');
        $this->assertSame(1, UserInvitation::count());
    }

    public function test_role_privilegie_exige_la_confirmation_du_mot_de_passe(): void
    {
        $c = Livewire::actingAs($this->account('super-admin'))->test(Index::class)
            ->set('invite.name', 'Nouvel Admin')->set('invite.email', 'na@example.invalid')->set('invite.role', 'admin')
            ->call('sendInvitation')->assertDispatched('confirm-password-required');
        $this->assertSame(0, UserInvitation::count());

        $this->confirmed();
        $c->call('sendInvitation')->assertHasNoErrors();
        $this->assertSame(1, UserInvitation::count());
    }

    public function test_adresse_deja_utilisee_refusee(): void
    {
        $existing = $this->account('viewer');
        Livewire::actingAs($this->account('super-admin'))->test(Index::class)
            ->set('invite.name', 'Doublon Test')->set('invite.email', $existing->email)->set('invite.role', 'viewer')
            ->call('sendInvitation')->assertHasErrors('invite.email');
    }

    public function test_validation_du_formulaire_d_invitation(): void
    {
        Livewire::actingAs($this->account('super-admin'))->test(Index::class)
            ->set('invite.name', '')->set('invite.email', 'pas-un-email')->call('sendInvitation')
            ->assertHasErrors(['invite.name', 'invite.email']);
    }

    public function test_renvoyer_revoque_l_ancienne_invitation(): void
    {
        $admin = $this->account('super-admin');
        [$inv] = UserInvitation::issue('R S', 'rs@example.invalid', 'viewer', $admin);
        Livewire::actingAs($admin)->test(Index::class)->call('resendInvitation', $inv->id);
        $this->assertNotNull($inv->fresh()->revoked_at);
        $this->assertSame(2, UserInvitation::count());
    }

    public function test_revoquer_une_invitation(): void
    {
        $admin = $this->account('admin');
        [$inv] = UserInvitation::issue('R S', 'rs@example.invalid', 'viewer', $admin);
        Livewire::actingAs($admin)->test(Index::class)->call('revokeInvitation', $inv->id);
        $this->assertFalse($inv->fresh()->isUsable());
    }

    // ---------- modification, rôle ----------

    public function test_renommer_un_utilisateur(): void
    {
        $admin = $this->account('super-admin');
        $t = $this->account('viewer', name: 'Ancien Nom');
        Livewire::actingAs($admin)->test(Index::class)->call('openEdit', $t->id)
            ->assertSet('edit.name', 'Ancien Nom')->set('edit.name', 'Nouveau Nom')->call('saveEdit')->assertHasNoErrors();
        $this->assertSame('Nouveau Nom', $t->fresh()->name);
    }

    public function test_changer_de_role_exige_mot_de_passe_journalise_et_previent_les_super_admins(): void
    {
        $sa = $this->account('super-admin');
        $other = $this->account('super-admin');
        $t = $this->account('viewer');
        $c = Livewire::actingAs($sa)->test(Index::class)->call('openEdit', $t->id)->set('edit.role', 'editor')->call('saveEdit')
            ->assertDispatched('confirm-password-required');
        $this->assertTrue($t->fresh()->hasRole('viewer'));

        $this->confirmed();
        $c->call('saveEdit')->assertHasNoErrors();
        $this->assertTrue($t->fresh()->hasRole('editor'));
        $this->assertFalse($t->fresh()->hasRole('viewer'));
        Notification::assertSentTo($other, RoleChangedNotification::class);
        $this->assertDatabaseHas('activity_log', ['log_name' => 'security', 'event' => 'role_changed']);
    }

    public function test_un_administrateur_ne_peut_pas_changer_un_role_ni_toucher_un_super_admin(): void
    {
        $admin = $this->account('admin');
        $sa = $this->account('super-admin');
        Livewire::actingAs($admin)->test(Index::class)->call('openEdit', $sa->id)->assertForbidden();
        $this->assertTrue($sa->fresh()->hasRole('super-admin'));

        $viewer = $this->account('viewer');
        $this->confirmed();
        Livewire::actingAs($admin)->test(Index::class)->call('openEdit', $viewer->id)->set('edit.role', 'admin')->call('saveEdit')->assertForbidden();
        $this->assertTrue($viewer->fresh()->hasRole('viewer'));
    }

    public function test_on_ne_change_pas_son_propre_role_et_le_dernier_super_admin_est_protege(): void
    {
        $sa = $this->account('super-admin');
        $this->confirmed();
        Livewire::actingAs($sa)->test(Index::class)->call('openEdit', $sa->id)->set('edit.role', 'viewer')->call('saveEdit')->assertHasErrors('edit.role');
        $this->assertTrue($sa->fresh()->hasRole('super-admin'));

        $sa2 = $this->account('super-admin');
        $this->confirmed();
        Livewire::actingAs($sa2)->test(Index::class)->call('openEdit', $sa->id)->set('edit.role', 'viewer')->call('saveEdit')->assertHasNoErrors();
        // Il reste alors un seul super-admin : il ne peut plus être rétrogradé
        $sa3 = $this->account('admin');
        $this->assertFalse(app(UserAdministration::class)->isLastSuperAdmin($sa3));
        $this->assertTrue(app(UserAdministration::class)->isLastSuperAdmin($sa2));
    }

    // ---------- activation / désactivation / suppression ----------

    public function test_desactiver_ferme_les_sessions_et_empeche_la_connexion(): void
    {
        $admin = $this->account('super-admin');
        $t = $this->account('viewer');
        DB::table('sessions')->insert(['id' => 'sess-t', 'user_id' => $t->id, 'payload' => '', 'last_activity' => time()]);
        Livewire::actingAs($admin)->test(Index::class)->call('toggleActive', $t->id)->assertDispatched('toast');
        $this->assertFalse($t->fresh()->is_active);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $t->id)->count());

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->post('/connexion', ['email' => $t->email, 'password' => self::PASSWORD])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_on_ne_se_desactive_pas_soi_meme(): void
    {
        $sa = $this->account('super-admin');
        $this->account('super-admin');
        Livewire::actingAs($sa)->test(Index::class)->call('toggleActive', $sa->id)->assertDispatched('toast');
        $this->assertTrue($sa->fresh()->is_active);
    }

    public function test_le_dernier_super_admin_ne_peut_etre_ni_desactive_ni_supprime(): void
    {
        $sa = $this->account('super-admin');
        $admin = $this->account('admin');
        $this->assertTrue(app(UserAdministration::class)->isLastSuperAdmin($sa));
        $this->expectException(\DomainException::class);
        app(UserAdministration::class)->setActive($sa, $sa, false);
    }

    public function test_un_administrateur_ne_peut_pas_desactiver_un_super_admin(): void
    {
        $sa = $this->account('super-admin');
        $admin = $this->account('admin');
        Livewire::actingAs($admin)->test(Index::class)->call('toggleActive', $sa->id)->assertForbidden();
        $this->assertTrue($sa->fresh()->is_active);
    }

    public function test_supprimer_exige_le_mot_de_passe_et_est_reservee_au_super_admin(): void
    {
        $sa = $this->account('super-admin');
        $t = $this->account('viewer');
        $c = Livewire::actingAs($sa)->test(Index::class)->call('deleteUser', $t->id)->assertDispatched('confirm-password-required');
        $this->assertNull($t->fresh()->deleted_at);

        $this->confirmed();
        $c->call('deleteUser', $t->id);
        $this->assertSoftDeleted($t);
        $this->assertFalse($t->fresh()?->is_active ?? false);

        // restauration
        Livewire::actingAs($sa)->test(Index::class)->call('restoreUser', $t->id);
        $this->assertNull(User::find($t->id)->deleted_at);
        $this->assertFalse(User::find($t->id)->is_active, 'un compte restauré reste désactivé');
    }

    public function test_un_administrateur_ne_peut_pas_supprimer(): void
    {
        $admin = $this->account('admin');
        $t = $this->account('viewer');
        $this->confirmed();
        Livewire::actingAs($admin)->test(Index::class)->call('deleteUser', $t->id)->assertForbidden();
        $this->assertNull($t->fresh()->deleted_at);
    }

    public function test_on_ne_se_supprime_pas_soi_meme(): void
    {
        $sa = $this->account('super-admin');
        $this->account('super-admin');
        $this->confirmed();
        Livewire::actingAs($sa)->test(Index::class)->call('deleteUser', $sa->id)->assertDispatched('toast', type: 'error', title: 'Vous ne pouvez pas supprimer votre propre compte.', message: '');
        $this->assertNull($sa->fresh()->deleted_at);
    }

    // ---------- 2FA ----------

    public function test_reinitialiser_la_2fa_reservee_au_super_admin_avec_mot_de_passe(): void
    {
        $sa = $this->account('super-admin');
        $t = $this->account('editor');
        DB::table('sessions')->insert(['id' => 'sess-x', 'user_id' => $t->id, 'payload' => '', 'last_activity' => time()]);

        $c = Livewire::actingAs($sa)->test(Index::class)->call('resetTwoFactor', $t->id)->assertDispatched('confirm-password-required');
        $this->assertTrue($t->fresh()->hasTwoFactorEnabled());

        $this->confirmed();
        $c->call('resetTwoFactor', $t->id);
        $this->assertFalse($t->fresh()->hasTwoFactorEnabled());
        $this->assertNull($t->fresh()->two_factor_secret);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $t->id)->count());
        Notification::assertSentTo($t, TwoFactorResetNotification::class);
        $this->assertDatabaseHas('activity_log', ['event' => 'two_factor_reset']);
    }

    public function test_un_administrateur_ne_reinitialise_pas_la_2fa(): void
    {
        $admin = $this->account('admin');
        $t = $this->account('editor');
        $this->confirmed();
        Livewire::actingAs($admin)->test(Index::class)->call('resetTwoFactor', $t->id)->assertForbidden();
        $this->assertTrue($t->fresh()->hasTwoFactorEnabled());
    }

    // ---------- confirmation du mot de passe ----------

    public function test_l_evenement_navigateur_ne_peut_pas_lancer_une_action_hors_liste_blanche(): void
    {
        $sa = $this->account('super-admin');
        $t = $this->account('viewer');
        $this->confirmed();
        // « toggleActive » n'est pas relançable par l'événement password-confirmed
        Livewire::actingAs($sa)->test(Index::class)->call('resumeAfterPassword', 'toggleActive', [$t->id]);
        $this->assertTrue($t->fresh()->is_active);
        // sans confirmation récente, même une action autorisée ne repart pas
        session()->forget('auth.password_confirmed_at');
        Livewire::actingAs($sa)->test(Index::class)->call('resumeAfterPassword', 'deleteUser', [$t->id]);
        $this->assertNull($t->fresh()->deleted_at);
    }

    public function test_apres_confirmation_l_action_sensible_est_relancee_avec_ses_services(): void
    {
        $sa = $this->account('super-admin');
        $t = $this->account('viewer');
        $this->confirmed();
        Livewire::actingAs($sa)->test(Index::class)->call('resumeAfterPassword', 'deleteUser', [$t->id])->assertHasNoErrors();
        $this->assertSoftDeleted($t);

        $t2 = $this->account('editor');
        Livewire::actingAs($sa)->test(Index::class)->call('resumeAfterPassword', 'resetTwoFactor', [$t2->id]);
        $this->assertFalse($t2->fresh()->hasTwoFactorEnabled());
    }

    public function test_la_modale_de_confirmation_verifie_le_mot_de_passe(): void
    {
        $u = $this->account('admin');
        $c = Livewire::actingAs($u)->test(ConfirmPassword::class)
            ->call('open', 'deleteUser', [3])->assertDispatched('open-modal')
            ->set('password', 'mauvais')->call('confirm')->assertHasErrors('password');
        $this->assertNull(session('auth.password_confirmed_at'));

        $c->set('password', self::PASSWORD)->call('confirm')->assertHasNoErrors()
            ->assertDispatched('password-confirmed', action: 'deleteUser', params: [3]);
        $this->assertNotNull(session('auth.password_confirmed_at'));
    }

    public function test_la_confirmation_expire(): void
    {
        session(['auth.password_confirmed_at' => time() - (config('auth.password_timeout') + 5)]);
        $sa = $this->account('super-admin');
        $t = $this->account('viewer');
        Livewire::actingAs($sa)->test(Index::class)->call('deleteUser', $t->id)->assertDispatched('confirm-password-required');
    }

    public function test_la_confirmation_est_limitee_en_debit(): void
    {
        $u = $this->account('admin');
        $c = Livewire::actingAs($u)->test(ConfirmPassword::class)->call('open', 'x');
        foreach (range(1, 5) as $i) {
            $c->set('password', 'faux-'.$i)->call('confirm');
        }
        $c->set('password', self::PASSWORD)->call('confirm')->assertHasErrors('password');
        $this->assertNull(session('auth.password_confirmed_at'));
    }

    // ---------- liste ----------

    public function test_filtres_et_recherche_et_exclusion_des_membres(): void
    {
        $sa = $this->account('super-admin', name: 'Alice Chef');
        $this->account('viewer', name: 'Bob Lecteur', email: 'bob@example.invalid');
        $this->account('membre', false, name: 'Mia Membre');

        Livewire::actingAs($sa)->test(Index::class)->assertSee('Alice Chef')->assertSee('Bob Lecteur')->assertDontSee('Mia Membre')
            ->set('search', 'bob@')->assertSee('Bob Lecteur')->assertDontSee('Alice Chef')
            ->set('search', '')->set('roleFilter', 'super-admin')->assertSee('Alice Chef')->assertDontSee('Bob Lecteur');
    }

    public function test_la_recherche_ne_permet_pas_d_injecter_des_jokers(): void
    {
        $sa = $this->account('super-admin', name: 'Alice Chef');
        Livewire::actingAs($sa)->test(Index::class)->set('search', '%')->assertDontSee('Alice Chef');
    }

    public function test_la_corbeille_n_est_visible_qu_avec_la_permission_et_liste_les_supprimes(): void
    {
        $sa = $this->account('super-admin');
        $t = $this->account('viewer', name: 'Supprimé Test');
        $t->delete();
        Livewire::actingAs($sa)->test(Index::class)->set('status', 'trashed')->assertSee('Supprimé Test')->assertSee('Restaurer');
    }
}
