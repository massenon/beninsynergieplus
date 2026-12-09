<?php

declare(strict_types=1);

namespace Tests\Feature\Phase6;

use App\Models\Page;
use App\Services\Forms\FormToken;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Spatie\Permission\Models\Role;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/** Socle des tests TP-FORM : base importée, rôles, notifications simulées, helpers d'envoi avec jeton signé. */
abstract class FormsTestCase extends TestCase
{
    use CreatesAccounts;
    use DatabaseTransactions {
        beginDatabaseTransaction as protected beginTransaction;
    }

    /**
     * Le contenu importé (21 s à amorcer) est posé UNE fois pour toute la série, hors transaction ; chaque test s'exécute ensuite dans une
     * transaction annulée. Quand la série se termine, la base est déclarée « à refaire » pour les classes qui utilisent RefreshDatabase.
     */
    public function beginDatabaseTransaction(): void
    {
        if (! $this->contentIsSeeded()) {
            $this->artisan('migrate:fresh', ['--force' => true]);
            $this->seed(ContentSeeder::class);
            $this->seed(RolesAndPermissionsSeeder::class);
        }
        $this->beginTransaction();
    }

    private function contentIsSeeded(): bool
    {
        try {
            return Page::query()->exists() && Role::query()->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    public static function tearDownAfterClass(): void
    {
        RefreshDatabaseState::$migrated = false;
        parent::tearDownAfterClass();
    }

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    /** @param  array<string, mixed>  $data */
    protected function submit(string $uri, string $form, array $data, ?string $token = null): TestResponse
    {
        return $this->post($uri, $data + ['_form_token' => $token ?? FormToken::issue($form)]);
    }

    /** @return array<string, mixed> */
    protected function contactData(array $over = []): array
    {
        return $over + ['name' => 'Awa Test', 'email' => 'awa@example.invalid', 'phone' => '+229 01 02 03 04 05', 'subject' => 'general', 'message' => 'Bonjour, ceci est un message de test.', 'consent' => '1'];
    }

    /** @return array<string, mixed> */
    protected function membershipData(array $over = []): array
    {
        return $over + ['first_name' => 'Awa', 'last_name' => 'Test', 'email' => 'awa@example.invalid', 'phone' => '', 'profession' => 'Infirmière', 'address' => 'Rue 1', 'city' => 'Cotonou',
            'interests' => ['health', 'advocacy'], 'skills' => 'Écoute', 'motivations' => 'Je veux contribuer à la défense des droits et de la santé.', 'experience' => '', 'consent' => '1'];
    }

    /** @return array<string, mixed> */
    protected function donationData(array $over = []): array
    {
        return $over + ['first_name' => 'Koffi', 'last_name' => 'Don', 'email' => 'koffi@example.invalid', 'payment_method' => 'mobile_money', 'amount_custom' => '10 000', 'how_heard' => 'Bouche à oreille', 'consent' => '1'];
    }
}
