<?php

declare(strict_types=1);

namespace Tests\Feature\Phase8;

use App\Models\ContactMessage;
use App\Models\DataRequest;
use App\Models\Donation;
use App\Models\Member;
use App\Models\MembershipApplication;

/** Chaque écran de la phase 8 s'ouvre pour le super-administrateur (sans erreur 500). */
class SmokeTest extends Phase8TestCase
{
    protected bool $withContent = true;

    public function test_every_screen_opens(): void
    {
        $app = MembershipApplication::factory()->create();
        $member = Member::factory()->create();
        $message = ContactMessage::factory()->create();
        $donation = Donation::factory()->create();
        $dr = DataRequest::factory()->create();
        $paths = [
            '', 'adhesions', 'adhesions/'.$app->id, 'membres', 'membres/nouveau', 'membres/'.$member->id, 'messages', 'messages/'.$message->id,
            'abonnes', 'abonnes/reglages', 'dons', 'dons?onglet=rapport', 'dons/'.$donation->id, 'conformite/documents', 'conformite/cookies', 'conformite/bandeau',
            'conformite/consentements', 'conformite/droits', 'conformite/droits/nouvelle', 'conformite/droits/'.$dr->id, 'conformite/conservation',
            'seo/valeurs', 'seo/sitemap', 'seo/audit', 'sante', 'sante?onglet=taches', 'sante?onglet=caches',
        ];
        $super = $this->superAdmin();
        $failures = [];
        foreach ($paths as $path) {
            $r = $this->actingAs($super)->get('/administration/'.$path);
            if ($r->getStatusCode() !== 200) {
                $failures[] = $path.' : '.$r->getStatusCode().' '.mb_substr(strip_tags((string) ($r->exception?->getMessage() ?? '')), 0, 300);
            }
        }
        $this->assertSame([], $failures);
    }
}
