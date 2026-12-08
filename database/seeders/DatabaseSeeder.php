<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Jamais destructif ; rejouable. Les comptes de démonstration ne sont créés qu'en local. */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            SettingsSeeder::class,
            DemoUsersSeeder::class,
        ]);
    }
}
