<?php

declare(strict_types=1);

namespace Tests\Feature\Phase8;

use App\Models\ContactMessage;
use App\Models\DataRequest;
use App\Models\Donation;
use App\Models\Member;
use App\Models\MembershipApplication;

/** TP-ADM-02 : chaque écran de la phase 8 suit la matrice des rôles (200 ou 403), anonyme redirigé ; l'export exige la signature. */
class RoutesPermissionsTest extends Phase8TestCase
{
    protected bool $withContent = true;

    public function test_each_screen_follows_the_role_matrix(): void
    {
        $app = MembershipApplication::factory()->create();
        $member = Member::factory()->create();
        $message = ContactMessage::factory()->create();
        $donation = Donation::factory()->create();
        $dr = DataRequest::factory()->create();
        $all = ['super-admin', 'admin', 'editor', 'viewer', 'member-manager'];
        $routes = [
            'adhesions' => ['adhesions', ['super-admin', 'admin', 'viewer', 'member-manager']],
            'fiche adhésion' => ['adhesions/'.$app->id, ['super-admin', 'admin', 'viewer', 'member-manager']],
            'membres' => ['membres', ['super-admin', 'admin', 'viewer', 'member-manager']],
            'fiche membre' => ['membres/'.$member->id, ['super-admin', 'admin', 'viewer', 'member-manager']],
            'nouveau membre' => ['membres/nouveau', ['super-admin', 'admin', 'member-manager']],
            'messages' => ['messages', ['super-admin', 'admin', 'viewer', 'member-manager']],
            'fiche message' => ['messages/'.$message->id, ['super-admin', 'admin', 'viewer', 'member-manager']],
            'abonnés' => ['abonnes', ['super-admin', 'admin', 'member-manager']],
            'réglages lettre' => ['abonnes/reglages', ['super-admin', 'admin', 'member-manager']],
            'fiche don' => ['dons/'.$donation->id, ['super-admin', 'admin', 'viewer', 'member-manager']],
            'documents légaux' => ['conformite/documents', ['super-admin', 'admin', 'editor', 'viewer']],
            'cookies' => ['conformite/cookies', ['super-admin', 'admin']],
            'bandeau' => ['conformite/bandeau', ['super-admin', 'admin']],
            'consentements' => ['conformite/consentements', ['super-admin', 'admin']],
            'droits' => ['conformite/droits', ['super-admin', 'admin']],
            'nouvelle demande' => ['conformite/droits/nouvelle', ['super-admin', 'admin']],
            'fiche demande' => ['conformite/droits/'.$dr->id, ['super-admin', 'admin']],
            'conservation' => ['conformite/conservation', ['super-admin', 'admin']],
            'seo défauts' => ['seo/valeurs', ['super-admin', 'admin', 'editor', 'viewer']],
            'sitemap' => ['seo/sitemap', ['super-admin', 'admin', 'editor', 'viewer']],
            'audit' => ['seo/audit', ['super-admin', 'admin', 'editor', 'viewer']],
            'audit export' => ['seo/audit/export', ['super-admin', 'admin', 'editor', 'viewer']],
            'santé' => ['sante', ['super-admin']],
            'rapport dons' => ['dons/rapport/export', ['super-admin', 'admin', 'member-manager']],
        ];
        $accounts = [];
        foreach ($all as $role) {
            $accounts[$role] = $this->account($role);
        }
        $wrong = [];
        foreach ($routes as $name => [$path, $allowed]) {
            foreach ($accounts as $role => $user) {
                $status = $this->actingAs($user)->get('/administration/'.$path)->getStatusCode();
                $expected = in_array($role, $allowed, true) ? 200 : 403;
                if ($status !== $expected) {
                    $wrong[] = "{$name} ({$role}) : {$status} au lieu de {$expected}";
                }
            }
            auth()->logout();
            $this->get('/administration/'.$path)->assertRedirect();
        }
        $this->assertSame([], $wrong);
    }

    public function test_the_sidebar_lists_the_new_screens_only_for_authorised_roles(): void
    {
        $manager = (string) $this->actingAs($this->manager())->get('/administration')->getContent();
        $this->assertStringContainsString('Membres', $manager);
        $this->assertStringNotContainsString('Droits des personnes', $manager);
        $this->assertStringNotContainsString('Santé et maintenance', $manager);
        $super = (string) $this->actingAs($this->superAdmin())->get('/administration')->getContent();
        foreach (['Droits des personnes', 'Santé et maintenance', 'Pages légales et cookies'] as $label) {
            $this->assertStringContainsString($label, $super);
        }
    }

    public function test_module_tabs_only_list_screens_the_user_can_open(): void
    {
        $html = (string) $this->actingAs($this->admin())->get('/administration/conformite/droits')->getContent();
        $this->assertStringContainsString('Écrans du module', $html);
        $this->assertStringContainsString('Conservation', $html);
        $viewer = (string) $this->actingAs($this->viewer())->get('/administration/conformite/documents')->getContent();
        $this->assertStringNotContainsString('Droits des personnes</a>', $viewer);
    }
}
