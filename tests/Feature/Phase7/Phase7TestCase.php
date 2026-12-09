<?php

declare(strict_types=1);

namespace Tests\Feature\Phase7;

use App\Models\User;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/** Socle des tests de la phase 7 : base importée, rôles, comptes de test (*.invalid). */
abstract class Phase7TestCase extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ContentSeeder::class);
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    protected function editor(): User
    {
        return $this->account('editor');
    }

    protected function viewer(): User
    {
        return $this->account('viewer');
    }
}
