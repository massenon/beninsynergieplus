<?php

declare(strict_types=1);

namespace Tests\Feature\Phase7;

/** TP-ADM-02 : l'accès direct par adresse suit la matrice des rôles ; les écrans ne s'affichent pas dans le menu sans droit. */
class RoutesPermissionsTest extends Phase7TestCase
{
    /** @return array<string, array{0: string, 1: list<string>}> adresse, rôles autorisés */
    public static function routes(): array
    {
        $all = ['super-admin', 'admin', 'editor', 'viewer'];
        $none = ['super-admin', 'admin'];

        return [
            'pages' => ['pages', $all], 'navigation' => ['navigation', $all], 'événements' => ['evenements', ['super-admin', 'admin', 'editor', 'viewer', 'member-manager']],
            'articles' => ['actualites', $all], 'catégories' => ['actualites/categories', $all], 'affiches' => ['actualites/affiches', $all],
            'programmes' => ['programmes', $all], 'faq' => ['faq', $all], 'équipe' => ['equipe', $all], 'partenaires' => ['partenaires', $all],
            'témoignages' => ['temoignages', $all], 'chiffres' => ['chiffres', $all], 'réseaux' => ['reseaux-sociaux', $all], 'redirections' => ['redirections', $none],
            'médias' => ['medias', ['super-admin', 'admin', 'editor', 'viewer', 'member-manager']],
            'messages' => ['messages', ['super-admin', 'admin', 'viewer', 'member-manager']], 'adhésions' => ['adhesions', ['super-admin', 'admin', 'viewer', 'member-manager']], 'abonnés' => ['abonnes', ['super-admin', 'admin', 'member-manager']],
            'organisation' => ['parametres/organisation', $none], 'journal' => ['journal', $none],
        ];
    }

    public function test_each_screen_follows_the_matrix(): void
    {
        $accounts = [];
        foreach (['super-admin', 'admin', 'editor', 'viewer', 'member-manager'] as $role) {
            $accounts[$role] = $this->account($role);
        }
        $wrong = [];
        foreach (self::routes() as $name => [$path, $allowed]) {
            foreach ($accounts as $role => $user) {
                $status = $this->actingAs($user)->get('/administration/'.$path)->getStatusCode();
                $expected = in_array($role, $allowed, true) ? 200 : 403;
                if ($status !== $expected) {
                    $wrong[] = "{$role} sur /{$path} : {$status} au lieu de {$expected}";
                }
            }
            auth()->logout();
            $this->get('/administration/'.$path)->assertRedirect();
        }
        $this->assertSame([], $wrong);
    }

    public function test_menu_only_lists_screens_the_role_can_open(): void
    {
        $html = (string) $this->actingAs($this->editor())->get('/administration')->getContent();
        $this->assertStringContainsString('Pages et sections', $html);
        $this->assertStringNotContainsString('Journal d’activité', $html);
        $this->assertStringNotContainsString('Utilisateurs', $html);
        $super = (string) $this->actingAs($this->account('super-admin'))->get('/administration')->getContent();
        $this->assertStringContainsString('Journal d’activité', $super);
    }
}
