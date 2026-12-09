<?php

namespace Tests\Feature\Security;

use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** RP-06 : la matrice du seeder doit être identique à celle de docs/instructions/ROLES_ET_PERMISSIONS.md. */
class RolesMatrixTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, string> permission => lettres */
    private function documentMatrix(): array
    {
        $md = file_get_contents(base_path('docs/instructions/ROLES_ET_PERMISSIONS.md'));
        $out = [];
        foreach (explode("\n", $md) as $line) {
            if (! preg_match('/^\|[^|]+\|([^|]*`[^|]+)\|\s*([x\-m])\s*\|\s*([x\-m])\s*\|\s*([x\-m])\s*\|\s*([x\-m])\s*\|\s*([x\-m])\s*\|/', $line, $m)) {
                continue;
            }
            preg_match_all('/`([^`]+)`/', $m[1], $names);
            $prefix = null;
            $letters = '';
            foreach (['S', 'A', 'E', 'G', 'L'] as $i => $l) {
                $letters .= in_array($m[2 + $i], ['x', 'm'], true) ? $l : '';
            }
            foreach ($names[1] as $n) {
                if ($n === '*.force_delete') {
                    $n = 'system.force_delete';
                }
                if ($n[0] === '.') {
                    $n = $prefix.$n;
                } else {
                    $prefix = explode('.', $n)[0];
                }
                $out[$n] = $letters;
            }
        }

        return $out;
    }

    public function test_le_seeder_correspond_au_document(): void
    {
        $doc = $this->documentMatrix();
        $this->assertGreaterThan(40, count($doc), 'Matrice du document non lue');
        $seed = RolesAndPermissionsSeeder::MATRIX;
        ksort($doc);
        ksort($seed);
        $this->assertSame($doc, $seed);
    }

    public function test_seeder_idempotent_et_roles_crees(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->assertSame(6, Role::count());
        $viewer = Role::findByName('viewer');
        $this->assertTrue($viewer->hasPermissionTo('members.view'));
        $this->assertFalse($viewer->hasPermissionTo('members.view_pii'));
        $this->assertFalse(Role::findByName('editor')->hasPermissionTo('members.view'));
        $this->assertFalse(Role::findByName('membre')->hasPermissionTo('dashboard.view'));
        $this->assertTrue(Role::findByName('member-manager')->hasPermissionTo('members.view_pii'));
    }

    /** ADR-32 : `newsletter.update` et `pages.create` ajoutées ensemble au seeder, au document et au test verrou. */
    public function test_permissions_newsletter_update_et_pages_create(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->assertSame('SAG', RolesAndPermissionsSeeder::MATRIX['newsletter.update']);
        $this->assertSame('SA', RolesAndPermissionsSeeder::MATRIX['pages.create']);
        $this->assertTrue(Role::findByName('member-manager')->hasPermissionTo('newsletter.update'));
        $this->assertFalse(Role::findByName('editor')->hasPermissionTo('newsletter.update'));
        $this->assertTrue(Role::findByName('admin')->hasPermissionTo('pages.create'));
        $this->assertFalse(Role::findByName('editor')->hasPermissionTo('pages.create'));
        $this->assertFalse(Role::findByName('viewer')->hasPermissionTo('pages.create'));
    }

    public function test_admin_ne_peut_pas_s_attribuer_super_admin(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->assertFalse(Role::findByName('admin')->hasPermissionTo('roles.assign'));
    }
}
