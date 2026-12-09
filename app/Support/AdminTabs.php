<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Gate;

/**
 * Onglets de module affichés en tête de page (FRS §28, §29, §30 : un module = plusieurs écrans). Chaque groupe liste ses écrans ;
 * seuls ceux que l'utilisateur peut ouvrir sont proposés (contrôles absents, pas seulement désactivés, FR-ADM-COM-04).
 */
final class AdminTabs
{
    /** @var array<string, list<array{0: string, 1: string, 2: string}>> groupe => [libellé, route, permission] */
    private const GROUPS = [
        'members' => [['Demandes d’adhésion', 'admin.applications.index', 'applications.view'], ['Membres', 'admin.members.index', 'members.view']],
        'newsletter' => [['Inscrits', 'admin.subscribers.index', 'newsletter.view'], ['Réglages', 'admin.newsletter.settings', 'newsletter.view']],
        'compliance' => [
            ['Documents légaux', 'admin.legal.documents', 'pages.view'], ['Cookies', 'admin.legal.cookies', 'settings.view'], ['Bandeau', 'admin.legal.banner', 'settings.view'],
            ['Consentements', 'admin.privacy.consents', 'privacy.view'], ['Droits des personnes', 'admin.privacy.requests', 'privacy.view'], ['Conservation', 'admin.privacy.retention', 'privacy.view'],
        ],
        'seo' => [
            ['Pages et contenus', 'admin.seo.index', 'content.view'], ['Valeurs par défaut', 'admin.seo.defaults', 'content.view'], ['Sitemap et robots', 'admin.seo.sitemap', 'content.view'],
            ['Audit', 'admin.seo.audit', 'content.view'], ['Redirections', 'admin.redirects.index', 'settings.view'],
        ],
    ];

    /** @return list<array{label: string, route: string, active: bool}> écrans du module de l'écran courant (vide si aucun groupe, ou un seul écran accessible) */
    public static function for(?string $routeName): array
    {
        if ($routeName === null) {
            return [];
        }
        $segment = self::segment($routeName);
        foreach (self::GROUPS as $screens) {
            $segments = array_map(fn (array $s): string => self::segment($s[1]), $screens);
            if (! in_array($segment, $segments, true)) {
                continue;
            }
            $out = [];
            foreach ($screens as [$label, $route, $permission]) {
                if (Gate::allows($permission)) {
                    // Actif : l'écran lui-même, ou une fiche rattachée (admin.applications.show) quand le segment n'appartient qu'à cet écran
                    $same = array_keys(array_filter($segments, fn (string $x): bool => $x === ($segment)));
                    $out[] = ['label' => $label, 'route' => $route, 'active' => $routeName === $route || (count($same) === 1 && self::segment($route) === $segment)];
                }
            }

            return count($out) > 1 ? $out : [];
        }

        return [];
    }

    private static function segment(string $route): string
    {
        return explode('.', $route)[1] ?? '';
    }
}
