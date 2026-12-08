# KPIs et UX des pages du tableau de bord

## 1. Règles générales
- PK-01 Chaque écran admin suit le gabarit : fil d'Ariane -> H1 + actions principales -> (KPIs) -> (filtres) -> contenu (table / formulaire) -> pagination.
- PK-02 Un KPI = une définition écrite (formule, période, source, permission, rafraîchissement). Aucun chiffre sans définition ni lien vers la liste filtrée correspondante (cliquable, cohérent : le nombre affiché = le nombre de lignes de la liste ouverte).
- PK-03 Calcul par **requêtes agrégées** dans une classe `App\Support\Kpi\<Nom>` (un seul `SELECT … COUNT/SUM … GROUP BY`), jamais en bouclant sur des modèles ; mise en cache 60 s (`Cache::remember`), invalidée par les événements métier.
- PK-04 Période : sélecteur global du tableau de bord (7 j, 30 j par défaut, 90 j, année, personnalisé) en `#[Url]` ; comparaison à la période précédente (variation en % et en valeur absolue, texte « +12 % par rapport à la période précédente »).
- PK-05 États : chargement (squelette), vide (« Aucune donnée sur cette période » + valeur 0), erreur (carte avec « Indisponible », bouton Réessayer) ; une carte en erreur ne casse pas la page.
- PK-06 Montants : format `fr` (`12 345,50 $`), devise explicite ; KPIs financiers masqués sans `dashboard.kpi_finance`.
- PK-07 Mini-courbes : SVG inline ≤ 30 points, `aria-hidden`, valeur et tendance en texte ; aucune bibliothèque de graphiques en v1 (SVG maison via composant `<x-admin.sparkline :points>`) ; si graphiques complets requis, `chart.js` en import dynamique sur l'écran concerné uniquement.
- PK-08 Rafraîchissement : à l'ouverture et sur action de l'utilisateur (bouton « Actualiser », texte « Mis à jour à 14:32 ») ; `wire:poll.60s.visible` seulement pour les badges.
- PK-09 Accès rapide : sur le tableau de bord, 4 à 6 boutons contextuels selon permissions : Nouvelle actualité, Nouvel événement, Adhésions en attente (n), Dons à confirmer (n), Messages non lus (n), Ajouter un membre.
- PK-10 Toutes les listes : recherche (debounce 300 ms), filtres en `#[Url]` (lien partageable), tri sur colonnes, 15 lignes par page (choix 15/30/50), sélection multiple + actions en masse, export CSV (permission `*.export`, UTF-8 avec BOM, séparateur `;`), états de chargement, vide, erreur.

## 2. Tableau de bord (B5)
Ordre : titre « Bonjour {prénom} » + date -> sélecteur de période -> **rangée KPIs (8)** -> accès rapides -> 2 colonnes : « À traiter » (liste des 5 plus anciennes adhésions/dons/messages en attente) et « Activité récente » (10 dernières lignes du journal pour A/S, sinon notifications) -> prochains événements (3).

| KPI | Définition | Source | Permission | Lien |
|---|---|---|---|---|
| Nouvelles adhésions | demandes `nouvelle` créées sur la période | `membership_applications.confirmed_at` | `applications.view` | adhésions ?statut=nouvelle |
| Adhésions à traiter | `nouvelle` + `en_etude` (toutes périodes) ; âge de la plus ancienne en jours | idem | idem | adhésions ?a_traiter=1 |
| Membres actifs | `members.status = actif` | `members` | `members.view` | membres ?statut=actif |
| Dons reçus (montant) | somme `received_amount` des dons `recu` sur la période | `donations` | `dashboard.kpi_finance` | dons ?statut=recu |
| Dons à confirmer | `intention` + `instructions_envoyees` | `donations` | `donations.view` | dons ?a_confirmer=1 |
| Messages non lus | `contact_messages.status = nouveau` | `contact_messages` | `messages.view` | messages ?statut=nouveau |
| Abonnés newsletter | confirmés ; nouveaux sur la période | `newsletter_subscribers` | `newsletter.view` | newsletter |
| Contenus à publier | événements/articles `brouillon` ou `programme` | `events`, `articles` | `events.view` ou `articles.view` | liste filtrée |

KPIs secondaires (écran « Statistiques » plus tard, v2) : taux d'acceptation, délai médian de décision, don moyen, répartition par mode de paiement, par ville, par centre d'intérêt, consentements cookies (accepter/refuser, agrégés).

## 3. UX et KPIs par écran
| Écran | KPIs en tête (3-4) | Filtres | Colonnes | Actions principales | Particularités UX |
|---|---|---|---|---|---|
| Adhésions | À traiter ; Nouvelles (période) ; Acceptées ; Refusées | statut, période, ville, intérêt | date, nom, e-mail, ville, intérêts, statut | Voir, Accepter, Refuser, Exporter | offcanvas détail sans quitter la liste ; touches J/K pour naviguer entre demandes (optionnel) ; refus = modale avec motif |
| Membres | Actifs ; Nouveaux (période) ; Suspendus | statut, ville, intérêt, année | n° membre, nom, e-mail, ville, statut, depuis | Ajouter, Modifier, Suspendre, Exporter | fiche en offcanvas ; ajout manuel en modale ; e-mail masqué pour le lecteur |
| Dons | Montant reçu ; Nombre reçus ; Don moyen ; À confirmer | statut, mode, période, montant | date, donateur, montant, mode, statut, réf. | Confirmer réception, Annuler, Exporter | modale « Confirmer » : montant réel, date, référence ; totaux de la sélection affichés |
| Messages | Non lus ; Répondus (période) ; Délai moyen de réponse | statut, sujet, période | date, nom, sujet, statut | Ouvrir, Répondre, Archiver, Spam | vue fil en offcanvas ; réponse = éditeur simple ; modèles de réponse |
| Newsletter | Abonnés ; Nouveaux ; En attente de confirmation | statut, période | e-mail masqué, statut, date | Exporter, Retirer | export réservé à `newsletter.export` |
| Événements | À venir ; Brouillons ; Passés (12 mois) | statut, période | titre, date, lieu, statut, mis à jour | Créer, Modifier, Publier, Dépublier, Dupliquer, Supprimer | formulaire modal large + aperçu public ; contrôle de publication visible (liste des champs manquants) |
| Actualités | Publiés ; Brouillons ; Programmés | statut, catégorie | titre, catégorie, auteur, statut, date | idem | éditeur riche, compteur SEO (titre 60 / description 160), aperçu |
| Contenus | (aucun KPI) | onglet | selon section | Ajouter, Modifier, Réordonner, Supprimer | réordonnancement clavier ; aperçu de la section de l'accueil |
| Pages légales | Dernière mise à jour ; champs « [À compléter] » restants | — | page, version, date | Modifier, Publier, Restaurer une version | alerte rouge tant qu'un `[À compléter]` reste dans une page publiée |
| Médiathèque | Fichiers ; Poids total ; Images sans `alt`/`title` | type, date, sans alt | vignette, nom, alt, title, poids | Envoyer, Modifier métadonnées, Supprimer | refus d'envoi sans alt ; glisser-déposer ; indicateur d'usage (« utilisée dans 3 pages ») avant suppression |
| Utilisateurs | Actifs ; Sans 2FA (doit être 0) ; Invitations en attente | rôle, statut | nom, e-mail, rôle, 2FA, dernière connexion | Inviter, Modifier, Désactiver, Réinitialiser 2FA | colonne 2FA avec texte ; invitation renvoyable |
| Journal | Événements 24 h ; Échecs de connexion 24 h | utilisateur, module, action, période | date, utilisateur, action, objet, IP tronquée | Voir détail, Exporter (super admin) | diff avant/après dans un offcanvas |
| Paramètres | Complétude (% de champs requis renseignés) | onglet | — | Enregistrer | enregistrement par onglet, indicateur « Modifications non enregistrées » (`beforeunload` + garde `wire:navigate`) |
| Mon compte | Appareils connectés ; Codes de secours restants | — | — | Changer mot de passe, 2FA, sessions | |

## 4. Règles UX transverses
- PK-20 **Garde de modifications non enregistrées** : sur formulaire modifié, `wire:navigate` est intercepté (`livewire:navigate` annulable) avec confirmation « Quitter sans enregistrer ? ».
- PK-21 Boutons : un seul bouton primaire par zone ; libellés verbaux (« Accepter la demande », pas « OK ») ; un bouton d'action désactivé pendant `wire:loading` avec libellé « Enregistrement… ».
- PK-22 Raccourcis clavier : `/` recherche globale, `g` puis `d` tableau de bord, `n` nouveau (écran courant), `?` aide des raccourcis ; désactivés dans les champs de saisie ; documentés dans une modale d'aide.
- PK-23 Recherche globale : combobox ARIA, résultats groupés (Adhésions, Membres, Dons, Messages) limités à 5 par groupe, filtrés par permission ; requête >= 2 caractères ; debounce 250 ms ; résultats avec données personnelles masquées pour le lecteur.
- PK-24 Données : tri stable (colonne + id), pagination curseur au-delà de 10 000 lignes, jamais `get()` sans limite.
- PK-25 Lisibilité : table sans défilement horizontal à 1024 px ; à 390 px liste de cartes (RESPONSIVE_BEHAVIOR_INSTRUCTION).
- PK-26 Langue : toutes les chaînes en français via `lang/fr`, dates `d/m/Y H:i`, relatives avec date complète en `title`.

## 5. Implémentation d'une table réactive (modèle)
```php
trait WithDataTable
{
    use WithPagination;
    #[Url(except: '')] public string $search = '';
    #[Url] public string $sort = 'created_at';
    #[Url] public string $dir = 'desc';
    #[Url] public int $perPage = 15;
    public array $selected = [];
    public bool $selectPage = false;

    public function updatedSearch(): void { $this->resetPage(); }
    public function sortBy(string $col): void
    {
        abort_unless(in_array($col, static::SORTABLE, true), 422);
        $this->dir = ($this->sort === $col && $this->dir === 'asc') ? 'desc' : 'asc';
        $this->sort = $col;
    }
    public function updatedPerPage(): void { $this->perPage = in_array($this->perPage, [15,30,50]) ? $this->perPage : 15; $this->resetPage(); }
}
```
```blade
<input type="search" wire:model.live.debounce.300ms="search" aria-label="Rechercher une adhésion" class="input">
<table class="dt">
  <caption class="sr-only">Liste des demandes d'adhésion</caption>
  <thead><tr>
    <th scope="col" aria-sort="{{ $sort==='created_at' ? ($dir==='asc'?'ascending':'descending') : 'none' }}">
      <button wire:click="sortBy('created_at')">Date</button>
    </th> …
```

## 6. Critères d'acceptation
- Chaque KPI du §2 a sa classe `Kpi`, son test (jeu de données connu -> valeur attendue) et son lien filtré cohérent.
- Le tableau de bord déclenche <= 12 requêtes SQL (mesuré par `DB::getQueryLog` dans un test) et s'affiche < 800 ms avec 10 000 adhésions.
- Chaque liste : recherche, tri, pagination, filtres en URL partageables ; test Livewire par liste.
- Aucune action en masse sans confirmation ; aucune export sans journal.
