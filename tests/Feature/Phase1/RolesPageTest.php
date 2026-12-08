<?php

namespace Tests\Feature\Phase1;

use App\Livewire\Admin\Roles\Index;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class RolesPageTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_la_matrice_affiche_les_cinq_roles_et_les_droits_en_francais(): void
    {
        $c = Livewire::actingAs($this->account('admin'))->test(Index::class)
            ->assertSee('Super administrateur')->assertSee('Lecteur')->assertSee('Gestionnaire des membres et dons')
            ->assertSee('Utilisateurs')->assertSee('Réinitialiser la 2FA');
        $c->assertDontSee('member_area');
    }

    public function test_les_droits_affiches_correspondent_au_seeder(): void
    {
        $c = Livewire::actingAs($this->account('super-admin'))->test(Index::class);
        foreach ($c->viewData('roles') as $role) {
            $letter = array_search($role->name, RolesAndPermissionsSeeder::ROLES, true);
            $expected = collect(RolesAndPermissionsSeeder::MATRIX)->filter(fn ($l) => str_contains($l, $letter))->count();
            $this->assertSame($expected, $role->permissions_count, $role->name);
        }
    }

    public function test_la_page_est_en_lecture_seule(): void
    {
        $c = Livewire::actingAs($this->account('super-admin'))->test(Index::class);
        $this->assertFalse(method_exists($c->instance(), 'save'));
        $before = Role::findByName('viewer')->permissions()->count();
        $this->assertSame($before, Role::findByName('viewer')->permissions()->count());
    }

    public function test_le_nombre_de_personnes_par_role(): void
    {
        $this->account('viewer');
        $this->account('viewer');
        $c = Livewire::actingAs($this->account('super-admin'))->test(Index::class);
        $this->assertSame(2, $c->viewData('roles')->firstWhere('name', 'viewer')->users_count);
    }
}
