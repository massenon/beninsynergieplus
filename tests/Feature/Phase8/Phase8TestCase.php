<?php

declare(strict_types=1);

namespace Tests\Feature\Phase8;

use App\Models\User;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/** Socle des tests de la phase 8 : rôles, comptes de test (*.invalid), cache vidé (les agrégats du tableau de bord sont mis en cache 5 minutes). */
abstract class Phase8TestCase extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    /** Les tests de contenu public et de documents légaux ont besoin du contenu importé. */
    protected bool $withContent = false;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->seed(RolesAndPermissionsSeeder::class);
        if ($this->withContent) {
            $this->seed(ContentSeeder::class);
        }
    }

    protected function manager(): User
    {
        return $this->account('member-manager');
    }

    protected function viewer(): User
    {
        return $this->account('viewer');
    }

    protected function admin(): User
    {
        return $this->account('admin');
    }

    protected function superAdmin(): User
    {
        return $this->account('super-admin');
    }
}
