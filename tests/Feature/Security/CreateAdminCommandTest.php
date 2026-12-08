<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Database\Seeders\DemoUsersSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_cree_un_super_admin_avec_mot_de_passe_genere_et_jamais_stocke_en_clair(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->artisan('besyp:create-admin', ['--name' => 'Chef Test', '--email' => 'Chef@Example.invalid', '--role' => 'super-admin', '--generate' => true])
            ->expectsOutputToContain('Mot de passe généré')
            ->assertSuccessful();

        $u = User::where('email', 'chef@example.invalid')->firstOrFail();
        $this->assertTrue($u->hasRole('super-admin'));
        $this->assertTrue(Hash::isHashed($u->password));
        $this->assertFalse($u->hasTwoFactorEnabled(), 'La 2FA doit être configurée à la première connexion');
    }

    public function test_refuse_un_role_inconnu_et_le_role_membre(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->artisan('besyp:create-admin', ['--name' => 'X Test', '--email' => 'x@example.invalid', '--role' => 'membre', '--generate' => true])->assertFailed();
        $this->assertDatabaseMissing('users', ['email' => 'x@example.invalid']);
    }

    public function test_comptes_de_demo_refuses_hors_local(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        // APP_ENV=testing : le seeder doit refuser de créer des comptes
        $this->seed(DemoUsersSeeder::class);
        $this->assertSame(0, User::count());
    }
}
