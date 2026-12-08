# Adhésion en 3 étapes, connexion, déconnexion, verrouillage et session

Deux parcours distincts : **A. adhésion publique** (candidat, sans compte) ; **B-F. authentification de l'administration** (Fortify). Il n'y a pas d'inscription publique à un compte : les comptes admin sont créés par invitation.

## A. Adhésion membre en 3 étapes (`/devenir-membre`)

### A.1 Règles
- TS-01 Un seul composant `App\Livewire\Public\MembershipWizard`, une propriété `#[Locked] public int $step = 1`, un Form Object `MembershipForm`.
- TS-02 « Suivant » valide uniquement les champs de l'étape (`$this->form->validateStep($step)`), « Précédent » ne perd aucune saisie (WCAG 3.3.7).
- TS-03 Le brouillon est conservé côté serveur dans la session (`session()->put('membership_draft', …)`, sans mot de passe ni donnée inutile) et en `localStorage` via Alpine `$persist` (jamais le consentement RGPD ni le jeton). Il est effacé à l'envoi.
- TS-04 Indicateur d'étapes : `<ol aria-label="Étapes">` avec `aria-current="step"`, texte « Étape 2 sur 3 : Profil » (pas seulement des pastilles). Le titre de chaque étape est un H3 sous le H2 « Formulaire d'adhésion ».
- TS-05 À chaque changement d'étape : focus déplacé sur le H3 de l'étape (`tabindex="-1"`), annonce `aria-live="polite"`, remontée en haut du formulaire.
- TS-06 Champs d'origine conservés à l'identique (noms, libellés, `autocomplete`) : voir tableau.
- TS-07 Envoi : un second clic est neutralisé (`wire:loading.attr="disabled"`) et l'action est idempotente (clé `idempotency` en session).

### A.2 Étapes et champs
| Étape | Titre | Champs | Règles de validation |
|---|---|---|---|
| 1 | Qui êtes-vous ? | `prenom`* , `nom`*, `email`* (`autocomplete=email`), `tel` | prénom/nom 2-80, e-mail `email:rfc,dns`, max 190, minuscule normalisée ; tél. E.164 souple `^\+?[0-9 ().-]{8,20}$` |
| 2 | Votre profil | `profession`, `adresse`, `ville`, `centres_interet[]` (4 valeurs : sante-vih, plaidoyer-droits, vbg, leadership), `competences` | liste blanche pour les centres ; textes <= 500 |
| 3 | Vos motivations | `motivations`* (20-2000), `experience` (<= 1000), récapitulatif, case `consent_rgpd`* | la case n'est jamais pré-cochée ; le récapitulatif liste toutes les réponses avec lien « Modifier » vers l'étape |

`*` obligatoire (marqué « obligatoire » en texte, pas seulement par `*`).

### A.3 Squelette Livewire
```php
class MembershipWizard extends Component
{
    public MembershipForm $form;
    #[Locked] public int $step = 1;

    public function next(): void
    {
        $this->form->validateStep($this->step);
        $this->step = min(3, $this->step + 1);
        $this->dispatch('step-changed', step: $this->step);
    }
    public function previous(): void { $this->step = max(1, $this->step - 1); }

    public function submit(SubmitApplication $action): void
    {
        $this->ensureIsNotRateLimited();           // RateLimiter 5/h par IP + 2/h par e-mail
        $this->form->validate();                   // toutes étapes + consentement
        $action->handle($this->form->toDto());     // crée statut a_confirmer + envoie le lien signé
        session()->forget('membership_draft');
        $this->redirectRoute('adhesion.merci', navigate: true);
    }
}
```
```blade
<form wire:submit="submit" novalidate x-data="{ step: @entangle('step') }">
  <x-honeypot />  {{-- spatie/laravel-honeypot --}}
  <ol class="steps" aria-label="Étapes de l'adhésion">…</ol>
  <div x-show="step === 1" …>…</div>
  <x-ui.button type="submit" wire:loading.attr="disabled">Envoyer ma demande</x-ui.button>
</form>
```
(L'entangle ne remplace pas la validation serveur : `$step` est `#[Locked]` côté serveur, le front n'est qu'affichage ; `next()` est l'unique chemin.)

### A.4 Confirmation et suite
Lien `URL::temporarySignedRoute('adhesion.confirmer', now()->addHours(24), ['application' => $id])`, usage unique (colonne `confirmed_at`). Page « Merci » : texte neutre, délai de réponse annoncé (valeur dans `settings`, défaut 7 jours). Pas de compte créé. Voir ARCHITECTURE... A4 pour les états.

### A.5 Critères d'acceptation
- Test Livewire : étape 1 invalide -> reste à l'étape 1 avec erreurs ; retour arrière conserve la saisie ; envoi crée 1 ligne et 1 e-mail en file.
- Doublon d'e-mail : réponse identique à une première demande (pas d'énumération).
- Clavier seul : parcours complet possible ; focus visible ; lecteur d'écran annonce l'étape.
- Aucune requête de plus de 800 ms (hors envoi d'e-mail, en file).

---

## B. Connexion de l'administration

### B.1 Règles
- TS-10 **Laravel Fortify** (vues personnalisées via `Fortify::loginView(fn () => view('auth.login'))`), pas d'inscription (`Features::registration()` désactivé), `resetPasswords`, `updatePasswords`, `twoFactorAuthentication(['confirm'=>true,'confirmPassword'=>true])`.
- TS-11 Routes : `/connexion` (GET/POST), `/connexion/2fa`, `/mot-de-passe-oublie`, `/reinitialiser-mot-de-passe/{token}`, `/verrouille`, `POST /deconnexion`. Elles ne sont ni listées dans le sitemap, ni indexées (`X-Robots-Tag: noindex, nofollow` + `<meta name="robots">`), et exclues de `robots.txt`.
- TS-12 Gabarit `layouts/auth` : fond nuit, carte blanche 28 px, logo, H1 « Connexion à l'administration ».
- TS-13 Champs : `email` (`autocomplete="username"`), `password` (`autocomplete="current-password"`, bouton « Afficher » accessible, collage autorisé), pas de « Se souvenir de moi » (v1 : session courte uniquement ; décision Q6).
- TS-14 Messages : en cas d'échec `Identifiants invalides.` ; jamais « e-mail inconnu » ni « mot de passe incorrect » séparés.
- TS-15 Compte `is_active = false` ou rôle absent : même message ; l'événement est journalisé.
- TS-16 Après authentification : `session()->regenerate()` (Fortify le fait) ; redirection vers l'URL prévue si elle est interne et dans `/administration`, sinon tableau de bord.

### B.2 Enchaînement
```mermaid
flowchart TD
  A[/connexion/] --> B{Throttle OK ?}
  B -->|non| X[429 + delai]
  B -->|oui| C{Mot de passe valide + actif ?}
  C -->|non| D[Identifiants invalides + log]
  C -->|oui| E{2FA activee ?}
  E -->|non: premiere connexion| F[Enrolement 2FA obligatoire]
  E -->|oui| G[/connexion/2fa : code TOTP ou secours/]
  F --> H[Dashboard]
  G -->|valide| H
  G -->|invalide x5| X
```

## C. Authentification à deux facteurs (2FA)
- TS-20 TOTP (RFC 6238, 6 chiffres, 30 s, tolérance ±1 pas) par Fortify ; secret chiffré en base ; **obligatoire pour tous les rôles** (le middleware `EnsureTwoFactorEnrolled` redirige vers l'enrôlement tant que `two_factor_confirmed_at` est nul).
- TS-21 Enrôlement : QR (SVG inline généré serveur) + clé en texte pour saisie manuelle ; confirmation par un code ; affichage UNIQUE de 8 codes de secours, bouton « Copier » et « Télécharger », case « J'ai conservé ces codes » obligatoire.
- TS-22 Défi : champ `code` (`inputmode="numeric"`, `autocomplete="one-time-code"`, `pattern="[0-9]*"`) ou lien « Utiliser un code de secours » ; un code de secours est consommé à l'usage ; moins de 3 codes restants = bannière dans le compte.
- TS-23 Régénérer les codes ou désactiver la 2FA (interdit sauf super admin pour un tiers) : confirmation de mot de passe requise.
- TS-24 Perte d'appareil : un super admin exécute `users.reset_2fa` (mot de passe confirmé, journal, notification à l'intéressé) ; l'intéressé doit se ré-enrôler à la prochaine connexion.

## D. Déconnexion
- TS-30 Uniquement `POST /deconnexion` avec CSRF (jamais un lien GET). Bouton dans le menu utilisateur.
- TS-31 Actions : `Auth::logout()`, `session()->invalidate()`, `session()->regenerateToken()`, journal `logout`, redirection `/connexion` avec toast « Vous êtes déconnecté·e ». Les jetons « confirm password » sont supprimés.
- TS-32 Déconnexion automatique : à l'expiration absolue ou après inactivité (voir E), un écran dédié explique la raison (« Session expirée »).
- TS-33 « Se déconnecter des autres appareils » (compte > Sessions) : `Auth::logoutOtherDevices()` après mot de passe ; liste des sessions (appareil, IP tronquée, dernière activité) via le driver `database`.
- TS-34 Avec `wire:navigate`, le bouton de déconnexion utilise un `<form method="POST">` classique (rechargement complet pour purger le DOM et l'état Livewire) : `data-no-navigate` / pas de `wire:navigate` sur ce formulaire.

## E. Durée de session et verrouillage
| Paramètre | Valeur | Réglage |
|---|---|---|
| Inactivité avant verrouillage | 15 min | `config/security.php` `lock_after_minutes` |
| Durée de vie de session (inactivité) | 120 min | `SESSION_LIFETIME=120`, `expire_on_close=true` |
| Durée absolue | 8 h | `absolute_session_hours`, middleware `EnforceAbsoluteSession` |
| Confirmation de mot de passe (actions sensibles) | 15 min | `auth.password_timeout=900` |
| Cookie | `HttpOnly`, `Secure`, `SameSite=Lax`, nom `besyp_session` | `config/session.php` |
| Driver | `database` | table `sessions` |

- TS-40 **Verrouillage** : middleware `LockAfterIdle` compare `session('last_activity')` ; au-delà de 15 min la session reste valide mais `session('locked') = true` ; toute requête admin est redirigée vers `/verrouille` (écran avec nom et avatar, champ mot de passe, bouton « Déverrouiller », lien « Ce n'est pas moi » = déconnexion). Le contenu de la page précédente n'est PAS rendu.
- TS-41 Côté navigateur : Alpine `idleLock` détecte l'inactivité (souris, clavier, toucher), avertit à T-60 s via une modale `role="alertdialog"` « Votre session va être verrouillée » avec « Rester connecté » (appel `POST /administration/ping`), puis navigue vers `/verrouille`. Les requêtes Livewire (`poll`) ne comptent pas comme activité.
- TS-42 Déverrouillage : mot de passe uniquement (la 2FA n'est redemandée que si le verrouillage a duré plus de 60 min ; au-delà, déconnexion complète).
- TS-43 Le verrouillage ne détruit pas la session : l'état Livewire des formulaires ouverts est perdu seulement si la page est rechargée ; l'utilisateur est prévenu 60 s avant (TS-41) et peut enregistrer. Aucune saisie n'est stockée dans `localStorage` côté admin.
- TS-44 Les onglets multiples : `BroadcastChannel('besyp-auth')` propage `lock` et `logout` à tous les onglets du même navigateur.
- TS-45 Actions sensibles (voir SECURITE_LOGIN §9) exigent `password.confirm` récent (15 min) via une modale Livewire réutilisable `<livewire:admin.confirm-password />`.

```php
// app/Http/Middleware/LockAfterIdle.php (extrait)
public function handle(Request $r, Closure $next)
{
    if ($r->user()) {
        $last = $r->session()->get('last_activity', now()->timestamp);
        if (! $r->routeIs('lock.*', 'logout') && now()->timestamp - $last > config('security.lock_after_minutes') * 60) {
            $r->session()->put('locked', true);
        }
        if ($r->session()->get('locked') && ! $r->routeIs('lock.*', 'logout')) {
            return $r->expectsJson() || $r->hasHeader('X-Livewire')
                ? response()->json(['message' => 'locked'], 423)
                : redirect()->route('lock.show');
        }
        if (! $r->is('livewire/update') || ! $r->header('X-Poll')) {
            $r->session()->put('last_activity', now()->timestamp);
        }
    }
    return $next($r);
}
```
Livewire : un `423` sur une requête de composant déclenche, via `Livewire.hook('request', ({fail}) => …)`, une navigation vers `/verrouille`.

## F. Réinitialisation sûre du mot de passe
- TS-50 Demande : champ e-mail ; réponse TOUJOURS « Si un compte existe, un e-mail a été envoyé » (pas d'énumération), temps de réponse uniformisé (envoi en file).
- TS-51 Jeton : broker Laravel, valable 60 min (`auth.passwords.users.expire=60`), usage unique, lié à l'e-mail, stocké haché. Limite : 3 demandes/heure par e-mail et 5 par IP.
- TS-52 Lien : `/reinitialiser-mot-de-passe/{token}?email=…` en HTTPS uniquement ; page avec `Referrer-Policy: no-referrer` et sans ressource tierce (le jeton ne fuit pas).
- TS-53 Nouveau mot de passe : >= 12 caractères, `Password::min(12)->mixedCase()->numbers()->uncompromised()` (Have I Been Pwned par k-anonymat), différent des 5 derniers (table `password_histories`), confirmation.
- TS-54 Après succès : tous les jetons et toutes les autres sessions invalidés, la 2FA reste exigée à la connexion suivante (un reset de mot de passe NE contourne PAS la 2FA), e-mail d'alerte « Votre mot de passe a été modifié » avec lien « Ce n'était pas moi ».
- TS-55 Invitation d'un nouvel utilisateur : même mécanique, lien signé 72 h (voir ARCHITECTURE B16).

## G. Critères d'acceptation
- Tests Pest : throttle (6e essai = 429), 2FA obligatoire, verrouillage après 15 min simulées (`travel`), jeton de reset à usage unique, e-mail inconnu = même réponse, déconnexion en GET = 405.
- Aucun message ne distingue « compte inexistant » de « mauvais mot de passe ».
- Un cookie de session lu par `document.cookie` est impossible (HttpOnly) ; vérifié par test navigateur.

## H. Mise à jour du 2026-12-08
- « Se souvenir de moi » : **OUI, 7 jours**, session restaurée verrouillée (mot de passe + 2FA) ; verrouillage administrateur **15 min** ; l'assistant en 3 étapes livré en phase 1 est celui de l'**activation d'un compte invité** ; l'adhésion publique en 3 étapes (A) arrive en phase 6 et l'inscription ouverte des membres avec le rôle `membre` en phase 8 bis.
