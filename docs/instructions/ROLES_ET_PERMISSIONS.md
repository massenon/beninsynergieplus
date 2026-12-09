# Rôles et permissions

## 1. Règles
- RP-01 **spatie/laravel-permission**, garde `web`. Convention des permissions : `module.action` en minuscules, anglais technique (`applications.accept`). Libellés affichés en français via `lang/fr/permissions.php`.
- RP-02 On vérifie des **permissions**, jamais des noms de rôle, dans le code (`@can`, `$this->authorize()`, `can:` en route). Seul `super-admin` est testé par nom, dans `Gate::before`.
- RP-03 Chaque composant Livewire appelle `authorize()` dans `mount()` ET dans chaque action (une requête Livewire peut être rejouée) ; `hydrate()` revalide l'accès aux composants sensibles.
- RP-04 Chaque modèle a une **Policy** (`viewAny, view, create, update, delete, restore, forceDelete`) qui s'appuie sur les permissions.
- RP-05 Un utilisateur a UN rôle (pas de cumul en v1), sauf décision contraire.
- RP-06 Les rôles sont créés par `RolesAndPermissionsSeeder` (idempotent, `firstOrCreate`) ; la matrice ci-dessous est la source ; un test compare seeder et document.
- RP-07 Un menu n'affiche que ce que l'utilisateur peut faire ; l'URL directe interdite renvoie **403** (pas 404, pas redirection silencieuse) avec page explicative.
- RP-08 Le dernier `super-admin` actif est protégé (ni suppression, ni rétrogradation, ni désactivation).
- RP-09 Toute attribution ou retrait de rôle est journalisé et notifie les super admins.

## 2. Rôles

| Rôle (`name`) | Libellé | Finalité |
|---|---|---|
| `super-admin` | Super administrateur | Tout, y compris suppression définitive, rôles, paramètres de sécurité |
| `admin` | Administrateur | Gestion complète du contenu et des personnes, sans rôles ni suppression définitive |
| `editor` | Éditeur de contenu | Événements, actualités, contenus, pages légales (brouillon), médias |
| `member-manager` | Gestionnaire des membres et dons | Adhésions, membres, dons, messages, newsletter |
| `viewer` | Lecteur | Consultation seule du tableau de bord et des listes, données personnelles masquées |

## 3. Matrice permissions x modules x actions
Légende : S super-admin, A admin, E éditeur, G gestionnaire, L lecteur. `x` accordé, `-` refusé, `m` accordé avec données personnelles masquées.

| Module | Permission | S | A | E | G | L |
|---|---|---|---|---|---|---|
| Tableau de bord | `dashboard.view` | x | x | x | x | x |
| Tableau de bord | `dashboard.kpi_finance` (montants des dons) | x | x | - | x | - |
| Adhésions | `applications.view` | x | x | - | x | m |
| Adhésions | `applications.review` (notes, statut en étude) | x | x | - | x | - |
| Adhésions | `applications.accept` / `.reject` | x | x | - | x | - |
| Adhésions | `applications.export` | x | x | - | x | - |
| Adhésions | `applications.override` (modifier une décision) | x | x | - | - | - |
| Adhésions | `applications.delete` (logique) | x | x | - | - | - |
| Membres | `members.view` | x | x | - | x | m |
| Membres | `members.view_pii` (données personnelles en clair) | x | x | - | x | - |
| Membres | `members.create` / `.update` | x | x | - | x | - |
| Membres | `members.export` | x | x | - | x | - |
| Membres | `members.delete` (logique) | x | x | - | - | - |
| Dons | `donations.view` | x | x | - | x | m |
| Dons | `donations.confirm` (réception) | x | x | - | x | - |
| Dons | `donations.reconcile` (rapprochement, gestion des fonds) | x | x | - | x | - |
| Dons | `donations.correct` | x | x | - | - | - |
| Dons | `donations.export` | x | x | - | x | - |
| Dons | `donations.gateways` (configuration des passerelles) | x | x | - | - | - |
| Dons | `donations.delete` (logique) | x | x | - | - | - |
| Messages | `messages.view` | x | x | - | x | m |
| Messages | `messages.reply` / `.archive` | x | x | - | x | - |
| Messages | `messages.delete` | x | x | - | - | - |
| Newsletter | `newsletter.view` | x | x | - | x | - |
| Newsletter | `newsletter.export` | x | x | - | x | - |
| Newsletter | `newsletter.update` (réglages, double opt-in) | x | x | - | x | - |
| Événements | `events.view` | x | x | x | x | x |
| Événements | `events.create` / `.update` | x | x | x | - | - |
| Événements | `events.publish` | x | x | x | - | - |
| Événements | `events.delete` | x | x | - | - | - |
| Actualités | `articles.view` | x | x | x | - | x |
| Actualités | `articles.create` / `.update` | x | x | x | - | - |
| Actualités | `articles.publish` | x | x | x | - | - |
| Actualités | `articles.delete` | x | x | - | - | - |
| Contenus | `content.view` | x | x | x | - | x |
| Contenus | `content.update` | x | x | x | - | - |
| Pages légales | `pages.view` | x | x | x | - | x |
| Pages légales | `pages.create` (nouvelle version) | x | x | - | - | - |
| Pages légales | `pages.update` (brouillon) | x | x | x | - | - |
| Pages légales | `pages.publish` | x | x | - | - | - |
| Médias | `media.view` | x | x | x | x | x |
| Médias | `media.upload` | x | x | x | - | - |
| Médias | `media.delete` | x | x | x | - | - |
| Utilisateurs | `users.view` | x | x | - | - | - |
| Utilisateurs | `users.create` / `.update` / `.disable` | x | x | - | - | - |
| Utilisateurs | `users.reset_2fa` | x | - | - | - | - |
| Utilisateurs | `users.delete` | x | - | - | - | - |
| Rôles | `roles.view` | x | x | - | - | - |
| Rôles | `roles.assign` / `roles.manage` | x | - | - | - | - |
| Journal | `activity.view` | x | x | - | - | - |
| Journal | `activity.export` | x | - | - | - | - |
| Paramètres | `settings.view` | x | x | - | - | - |
| Paramètres | `settings.update` (site, coordonnées, dons) | x | x | - | - | - |
| Paramètres | `settings.security` | x | - | - | - | - |
| Conformité | `privacy.view` (consentements, droits des personnes, conservation) | x | x | - | - | - |
| Conformité | `privacy.manage` (traiter une demande de droits, effacer une personne, purge à blanc) | x | x | - | - | - |
| Plateforme | `platform.health` (santé, tâches, caches) | x | - | - | - | - |
| Suppression définitive | `*.force_delete` | x | - | - | - | - |

Remarques : « Pages légales » : l'éditeur propose, l'administrateur publie (contenu juridique). Le lecteur voit les données personnelles masquées (`m`) via `Support\Mask`. Toute permission absente de ce tableau est refusée par défaut (liste blanche).

## 4. Implémentation
```php
// AppServiceProvider::boot
Gate::before(fn ($user) => $user->hasRole('super-admin') ? true : null);

// Policy
public function accept(User $u, MembershipApplication $a): bool
{
    return $u->can('applications.accept') && $a->status->isDecidable();
}

// Livewire
public function mount(): void { $this->authorize('viewAny', MembershipApplication::class); }
public function accept(int $id): void
{
    $app = MembershipApplication::findOrFail($id);
    $this->authorize('accept', $app);
    app(AcceptApplication::class)->handle($app, auth()->user());
}
```
Blade : `@can('applications.accept') <x-ui.button …>Accepter</x-ui.button> @endcan`. Masquage : `{{ $user->can('members.view_pii') ? $m->email : Mask::email($m->email) }}` avec `members.view_pii` accordée à S, A, G (pas à L ni E).

## 5. Critères d'acceptation
- Pour chaque case `-`, un test Pest (`dataset`) vérifie 403 route + 403 action Livewire rejouée.
- Le menu latéral d'un lecteur n'a aucun bouton de création, d'export ni de suppression.
- Le seeder est rejouable sans doublon (`php artisan db:seed --class=RolesAndPermissionsSeeder` deux fois).
- Après modification de permissions : `php artisan permission:cache-reset` est dans la procédure de déploiement.
- Un rôle ne peut pas élever ses propres droits (test : un admin ne peut pas s'assigner `super-admin`).

## 6. Rôle `membre` (espace membre, décision D-05 du 2026-12-07)
Rôle distinct des cinq rôles d'administration, créé par le même seeder. Permissions : `member_area.access` (ouvrir l'espace membre), `member_area.profile` (profil, préférences, consentements, portabilité/suppression). Il n'a **aucune** permission d'administration (`admin.only` renvoie 403) ; son périmètre de données est limité à son propre enregistrement (Policy `owner`). Un compte ne cumule pas `membre` et un rôle d'administration (RP-05). Garde de session : verrouillage 15 min / expiration 60 min (`session.policy:member`).
Notes de phase 0 : `*.force_delete` est implémentée sous la forme `system.force_delete` ; `donations.reconcile` et `donations.gateways` préparent la page « Fonds de donation » (D-06). Le test `RolesMatrixTest` compare le seeder à la matrice de ce document.
