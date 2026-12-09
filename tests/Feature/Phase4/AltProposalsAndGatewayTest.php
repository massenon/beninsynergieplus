<?php

declare(strict_types=1);

namespace Tests\Feature\Phase4;

use App\Enums\DonationGateway;
use App\Models\Media;
use App\Services\Donations\PaymentGateway;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AltProposalsAndGatewayTest extends TestCase
{
    use RefreshDatabase;

    public function test_propositions_d_alt_couvrent_exactement_les_medias_sans_alt_et_ne_publient_rien(): void
    {
        $this->seed(ContentSeeder::class);
        $items = json_decode((string) file_get_contents(database_path('seeders/data/alt_proposals.json')), true)['items'];
        $without = Media::query()->whereNull('alt')->orWhere('alt', '')->pluck('source_key')->sort()->values()->all();
        $this->assertCount(50, $items);
        $this->assertSame($without, collect($items)->pluck('source_key')->sort()->values()->all());
        $this->assertSame(['proposed'], collect($items)->pluck('status')->unique()->values()->all());

        $this->artisan('besyp:alt-proposals')->assertSuccessful();
        $this->assertSame(50, Media::query()->where(fn ($q) => $q->whereNull('alt')->orWhere('alt', ''))->count(), 'aucun alt ne doit être écrit en base');
    }

    public function test_interface_de_passerelle_xof_et_defaut_enregistrement_seul(): void
    {
        $this->assertSame('XOF', PaymentGateway::CURRENCY);
        $this->assertSame('record_only', config('besyp.donations.default_gateway'));
        $this->assertSame(['record_only'], config('besyp.donations.enabled_gateways'));
        $this->assertSame(DonationGateway::RecordOnly, DonationGateway::from(config('besyp.donations.default_gateway')));
        $this->assertTrue(interface_exists(PaymentGateway::class));
    }
}
