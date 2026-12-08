<?php

namespace Tests\Feature\Phase1;

use App\Actions\Security\ChangePassword;
use App\Models\User;
use App\Notifications\Security\PasswordChangedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class PasswordHistoryTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    private function sixPasswords(): array
    {
        return array_map(fn ($i) => "Motdepasse-Valide-$i-Zz", range(1, 6));
    }

    public function test_le_mot_de_passe_initial_entre_dans_l_historique(): void
    {
        $u = $this->account();
        $this->assertSame(1, $u->passwordHistories()->count());
        $this->assertTrue(Hash::check(self::PASSWORD, $u->passwordHistories()->first()->password));
    }

    public function test_l_historique_est_borne_aux_cinq_derniers(): void
    {
        Notification::fake();
        $u = $this->account();
        foreach ($this->sixPasswords() as $p) {
            app(ChangePassword::class)->handle($u->fresh(), $p);
        }
        $this->assertSame(5, $u->passwordHistories()->count());
    }

    public function test_un_mot_de_passe_recent_est_refuse_a_la_reinitialisation(): void
    {
        Notification::fake();
        $u = $this->account();
        $token = Password::broker()->createToken($u);
        $this->post('/mot-de-passe/reinitialiser', [
            'token' => $token, 'email' => $u->email, 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD,
        ])->assertSessionHasErrors('password');
    }

    public function test_un_mot_de_passe_ancien_au_dela_de_cinq_est_de_nouveau_accepte(): void
    {
        Notification::fake();
        $u = $this->account();
        foreach ($this->sixPasswords() as $p) {
            app(ChangePassword::class)->handle($u->fresh(), $p);
        }
        $token = Password::broker()->createToken($u);
        $this->post('/mot-de-passe/reinitialiser', [
            'token' => $token, 'email' => $u->email, 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD,
        ])->assertSessionDoesntHaveErrors('password');
    }

    public function test_un_simple_rehachage_ne_cree_pas_d_entree(): void
    {
        $u = $this->account();
        $before = $u->passwordHistories()->count();
        $u->forceFill(['password' => 'Autre-Mdp-Valide-99'])->saveQuietly();
        $this->assertSame($before, $u->passwordHistories()->count());
    }

    public function test_le_changement_ferme_les_autres_sessions_et_previent_le_titulaire(): void
    {
        Notification::fake();
        $u = $this->account();
        foreach (['keep', 'other1', 'other2'] as $id) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $u->id, 'payload' => '', 'last_activity' => time()]);
        }
        app(ChangePassword::class)->handle($u->fresh(), 'Nouveau-Mdp-Valide-12', 'keep');

        $this->assertSame(['keep'], DB::table('sessions')->where('user_id', $u->id)->pluck('id')->all());
        Notification::assertSentTo($u, PasswordChangedNotification::class);
        $this->assertNotSame(null, $u->fresh()->password_changed_at);
    }

    public function test_les_empreintes_ne_sont_pas_exposees(): void
    {
        $u = User::factory()->create();
        $this->assertArrayNotHasKey('password', $u->passwordHistories()->first()->toArray());
    }
}
