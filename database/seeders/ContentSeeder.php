<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Contenu issu du site statique, dans l'ordre des dépendances (BASE_DE_DONNEES §7.3). Idempotent, jamais destructif. */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SettingsSeeder::class,
            MediaSeeder::class,
            StatsSeeder::class,
            ProgramsSeeder::class,
            EventsSeeder::class,
            FaqSeeder::class,
            TeamSeeder::class,
            PartnersSeeder::class,
            TestimonialsSeeder::class,
            PostersSeeder::class,
            PagesSeeder::class,
            PageSectionsSeeder::class,
            NavigationSeeder::class,
            LegalDocumentsSeeder::class,
            CookieDefinitionsSeeder::class,
            RedirectsSeeder::class,
            SocialLinksSeeder::class,
            DonationFundsSeeder::class,
            ArticlesSeeder::class,
        ]);
    }
}
