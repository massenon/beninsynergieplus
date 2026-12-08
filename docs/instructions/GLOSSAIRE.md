# Glossaire

| Terme | Définition |
|---|---|
| BESYP | Bénin Synergies PLUS : 1er réseau national des associations de personnes LGBTIQ au Bénin, éditeur du site |
| GANHO / GANXÔ | Organisation partenaire ; « GANHO Alerte VBG » (application d'alerte) et « Forum GANXÔ » (forum) sont des outils liés, sur `ganho.app` et `forum.ganho.app` |
| VBG | Violences basées sur le genre |
| VIH / IST | Virus de l'immunodéficience humaine / infections sexuellement transmissibles |
| RHRN 2 | Right Here Right Now 2, programme présenté sur la page Actions et programmes |
| MSG | Terme repris du festival « Identités et Cultures MSG » (libellé tel quel du site) |
| Adhésion | Demande d'un candidat à devenir membre, avant décision |
| Membre | Fiche administrative d'une personne acceptée ; n'a pas de compte de connexion en v1 |
| Don (intention de don) | Déclaration d'un visiteur ; devient « reçu » après confirmation par un gestionnaire |
| Administrateur | Utilisateur d'un des 5 rôles du tableau de bord (terme générique) ; `admin` désigne aussi le rôle « Administrateur » |
| Super admin | Rôle disposant de tous les droits et des suppressions définitives |
| Tableau de bord | Zone d'administration `/administration` |
| Public / site vitrine | Pages visibles sans connexion |
| Refonte | Projet `besyp-refonte` : site statique généré par `build.py`, référence visuelle stricte |
| Band / bande | Section pleine largeur à coins arrondis (`.band`, variantes de couleur) |
| Héros | Première section d'une page (fond nuit, H1) |
| Arche | Cadre `999px 999px 32px 32px` des photos et cartes d'événement |
| Brush | Trait arc-en-ciel sous les titres |
| Spectre | Dégradé de 8 couleurs (violet à rouge-orangé) du design system |
| Tokens | Variables de design (couleurs, rayons, ombres, polices) déclarées dans `@theme` |
| Livewire | Framework de composants serveur ; version installée : 4.4 |
| Composant Livewire | Classe PHP + vue Blade avec état et actions côté serveur |
| `wire:navigate` | Directive Livewire : navigation sans rechargement complet de la page |
| `@persist` | Directive Livewire qui conserve un bloc de DOM d'une page à l'autre |
| Form Object | Classe Livewire regroupant les champs et règles d'un formulaire |
| Action | Classe `app/Actions/...` portant une intention métier (une méthode `handle`) |
| Alpine.js | Bibliothèque légère pour l'interactivité côté navigateur (embarquée avec Livewire) |
| Fortify | Paquet Laravel fournissant le back-end d'authentification (sans interface) |
| 2FA / TOTP | Double authentification par code à usage temporaire (RFC 6238) |
| Code de secours | Code à usage unique remplaçant le TOTP |
| Verrouillage | État où la session reste ouverte mais demande le mot de passe après inactivité |
| Confirmation de mot de passe | Re-saisie exigée avant une action sensible (valable 15 min) |
| Honeypot | Champ piège invisible détectant les robots |
| Double opt-in | Abonnement valide seulement après clic sur un lien reçu par e-mail |
| Lien signé | URL temporaire dont la signature est vérifiée par Laravel |
| spatie/permission | Paquet de rôles et permissions |
| spatie/activitylog | Paquet de journal d'activité |
| Policy | Classe d'autorisation d'un modèle |
| Soft delete | Suppression logique (enregistrement conservé, marqué supprimé) |
| Toast | Message bref et non bloquant (SweetAlert2) |
| Notification | Message persistant (base de données et/ou e-mail) |
| Offcanvas | Panneau latéral glissant pour une fiche détail |
| `<dialog>` | Élément HTML natif de fenêtre modale |
| KPI | Indicateur clé de performance affiché dans une carte |
| LCP / CLS / TBT / INP | Métriques web : plus grand élément affiché, décalage de mise en page, temps de blocage, réactivité |
| WCAG 2.2 AA | Niveau d'accessibilité visé |
| CSP | Content Security Policy, en-tête limitant les ressources chargées |
| noindex | Directive interdisant l'indexation par les moteurs |
| Canonical | URL de référence d'une page, pour le SEO |
| JSON-LD | Données structurées schema.org intégrées aux pages |
| ADR | Architecture Decision Record, note courte de décision |
| `[À compléter]` | Marqueur d'une information légale attendue du client ; bloque la mise en production |
