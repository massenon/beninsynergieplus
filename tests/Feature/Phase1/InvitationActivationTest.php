<?php

namespace Tests\Feature\Phase1;

use App\Livewire\Auth\ActivateAccount;
use App\Models\User;
use App\Models\UserInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class InvitationActivationTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    private const GOOD = 'Vraiment-Solide-2026-Xy';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    /** @return array{0: UserInvitation, 1: string} */
    private function invitation(string $role = 'editor'): array
    {
        return UserInvitation::issue('Jeanne Invitée', 'jeanne@example.invalid', $role, null);
    }

    public function test_le_lien_signe_ouvre_l_assistant_en_trois_etapes(): void
    {
        [, $link] = $this->invitation();
        $r = $this->get($link)->assertOk()->assertSee('Étape 1 sur 3')->assertSee('Éditeur de contenu');
        $this->assertStringContainsString('noindex', $r->headers->get('X-Robots-Tag'));
        $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
    }

    public function test_lien_non_signe_ou_modifie_refuse(): void
    {
        [$inv, $link] = $this->invitation();
        $this->get("/invitation/{$inv->id}?token=abc")->assertForbidden();
        $this->get($link.'x')->assertForbidden();
    }

    public function test_mauvais_jeton_et_invitation_expiree_ou_revoquee_ou_utilisee(): void
    {
        [$inv, $link] = $this->invitation();
        parse_str((string) parse_url($link, PHP_URL_QUERY), $q);

        // Jeton falsifié mais lien re-signé par l'attaquant impossible : on teste via l'URL signée avec un autre jeton
        $forged = \URL::temporarySignedRoute('invitation.show', now()->addHour(), ['invitation' => $inv->id, 'token' => 'faux']);
        $this->get($forged)->assertStatus(410);

        $inv->forceFill(['revoked_at' => now()])->save();
        $this->get($link)->assertStatus(410);

        [$inv2, $link2] = UserInvitation::issue('Autre Personne', 'autre@example.invalid', 'viewer', null);
        $this->travel(config('besyp.security.invitation_hours') + 1)->hours();
        $this->get(\URL::temporarySignedRoute('invitation.show', now()->addHour(), ['invitation' => $inv2->id, 'token' => $this->tokenOf($link2)]))->assertStatus(410);
    }

    private function tokenOf(string $link): string
    {
        parse_str((string) parse_url($link, PHP_URL_QUERY), $q);

        return $q['token'];
    }

    public function test_parcours_complet_cree_le_compte_avec_le_bon_role(): void
    {
        [$inv, $link] = $this->invitation('member-manager');

        Livewire::withQueryParams(['token' => $this->tokenOf($link)])->test(ActivateAccount::class, ['invitation' => $inv])
            ->assertSet('step', 1)
            ->call('next')->assertSet('step', 2)
            ->set('password', self::GOOD)->set('password_confirmation', self::GOOD)
            ->call('next')->assertSet('step', 3)->assertSee('Défini')
            ->call('activate')->assertRedirect(route('login'));

        $u = User::where('email', 'jeanne@example.invalid')->firstOrFail();
        $this->assertTrue($u->hasRole('member-manager'));
        $this->assertTrue(Hash::check(self::GOOD, $u->password));
        $this->assertNotNull($u->email_verified_at);
        $this->assertFalse($u->hasTwoFactorEnabled(), 'la 2FA reste à configurer à la première connexion');
        $this->assertNotNull($inv->fresh()->accepted_at);
        $this->assertSame(1, $u->passwordHistories()->count());

        // usage unique
        $this->get($link)->assertStatus(410);
    }

    public function test_les_etapes_valident_et_precedent_conserve_la_saisie(): void
    {
        [$inv, $link] = $this->invitation();
        Livewire::withQueryParams(['token' => $this->tokenOf($link)])->test(ActivateAccount::class, ['invitation' => $inv])
            ->set('name', '')->call('next')->assertHasErrors('name')->assertSet('step', 1)
            ->set('name', 'Jeanne Dupont')->call('next')->assertSet('step', 2)
            ->set('password', 'court')->set('password_confirmation', 'court')->call('next')->assertHasErrors('password')->assertSet('step', 2)
            ->call('previous')->assertSet('step', 1)->assertSet('name', 'Jeanne Dupont');
    }

    public function test_politique_de_mot_de_passe_a_l_activation(): void
    {
        [$inv, $link] = $this->invitation();
        $c = Livewire::withQueryParams(['token' => $this->tokenOf($link)])->test(ActivateAccount::class, ['invitation' => $inv])->call('next');
        foreach (['jeanne-invitee-2026-A', 'toutenminuscule2026', 'SansChiffreAucunNe'] as $bad) {
            $c->set('password', $bad)->set('password_confirmation', $bad)->call('next')->assertHasErrors('password')->assertSet('step', 2);
        }
        $c->set('password', self::GOOD)->set('password_confirmation', 'different')->call('next')->assertHasErrors('password');
    }

    public function test_composant_sans_jeton_valide_refuse(): void
    {
        [$inv] = $this->invitation();
        Livewire::test(ActivateAccount::class, ['invitation' => $inv])->assertStatus(410);
    }

    public function test_jeton_revoque_entre_deux_etapes_bloque_l_activation(): void
    {
        [$inv, $link] = $this->invitation();
        $c = Livewire::withQueryParams(['token' => $this->tokenOf($link)])->test(ActivateAccount::class, ['invitation' => $inv])
            ->call('next')->set('password', self::GOOD)->set('password_confirmation', self::GOOD)->call('next');
        $inv->forceFill(['revoked_at' => now()])->save();
        $c->call('activate')->assertStatus(410);
        $this->assertSame(0, User::where('email', 'jeanne@example.invalid')->count());
    }

    public function test_adresse_prise_entre_temps(): void
    {
        [$inv, $link] = $this->invitation();
        $c = Livewire::withQueryParams(['token' => $this->tokenOf($link)])->test(ActivateAccount::class, ['invitation' => $inv])
            ->call('next')->set('password', self::GOOD)->set('password_confirmation', self::GOOD)->call('next');
        $this->account('viewer', email: 'jeanne@example.invalid');
        $c->call('activate')->assertHasErrors('password');
    }

    public function test_un_utilisateur_connecte_ne_peut_pas_utiliser_le_lien(): void
    {
        [, $link] = $this->invitation();
        $this->actingAs($this->account('admin'))->get($link)->assertRedirect();
    }
}
