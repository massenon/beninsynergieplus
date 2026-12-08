# Système de notifications

Deux familles : **notifications d'administration** (dans l'interface, canal `database`, plus e-mail selon préférences) et **e-mails transactionnels** (aux visiteurs). Le toast (retour immédiat d'une action) est traité dans TOAST_INSTRUCTION ; ne pas confondre : toast = éphémère, notification = persistante.

## 1. Règles
- NS-01 Classes `Illuminate\Notifications\Notification` (`app/Domain/<Module>/Notifications/`), implémentent `ShouldQueue`, `via()` selon préférences de l'utilisateur.
- NS-02 File : `QUEUE_CONNECTION=database` (v1), worker `php artisan queue:work --tries=3 --backoff=30,120,600 --max-time=3600` supervisé (cPanel : cron `* * * * * php artisan schedule:run` + `queue:work --stop-when-empty`).
- NS-03 Les notifications sont déclenchées par des **Events** métier (`ApplicationConfirmed`, `DonationIntentCreated`, `ContactMessageReceived`) écoutés par des Listeners ; jamais directement dans le composant.
- NS-04 Aucun contenu sensible dans le sujet d'e-mail ni dans la charge de la notification database (identifiant + libellé court + URL ; pas de message complet, pas de motivation, pas de montant dans le sujet).
- NS-05 Destinataires des notifications admin : ceux qui ont la permission pertinente (ci-dessous), jamais une adresse en dur.

## 2. Notifications d'administration
| Événement | Déclencheur | Destinataires (permission) | Canaux | Texte (titre / corps) | Lien |
|---|---|---|---|---|---|
| Nouvelle adhésion | adhésion confirmée par e-mail | `applications.review` | database, mail (selon préférence) | « Nouvelle demande d'adhésion » / « Une demande de {prénom} {initiale}. vient d'être confirmée. » | offcanvas adhésion |
| Nouveau don | intention enregistrée | `donations.confirm` | database, mail | « Nouvelle intention de don » / « {mode}, montant {montant}. » (le montant est dans le corps, pas dans le sujet) | fiche don |
| Nouveau message | message reçu | `messages.reply` | database, mail | « Nouveau message de contact » / « Sujet : {sujet}. » | message |
| Nouvel abonné newsletter | abonnement confirmé | `newsletter.view` | database (regroupé quotidien) | « {n} nouveaux abonnés » | liste |
| Sécurité | changement de rôle, 2FA réinitialisée, échecs répétés | `roles.assign` (super admin) | database + mail obligatoires | selon cas | journal |
| Publication planifiée | événement/article publié automatiquement | auteur | database | « « {titre} » est en ligne » | page publique |
| Tâche échouée | job en échec | `settings.security` | database | « Un envoi d'e-mail a échoué » | journal |

- NS-10 **Anti-bruit** : regroupement si > 5 notifications du même type en 10 min (une seule « 12 nouvelles adhésions »).
- NS-11 **Préférences** par utilisateur (compte > Notifications) : par type, e-mail oui/non ; les notifications de sécurité ne sont pas désactivables.
- NS-12 **Cloche** dans la barre haute : compteur (texte `aria-label="N notifications non lues"`, plafond « 99+ »), panneau (popover) listant les 10 dernières, bouton « Tout marquer comme lu », lien « Voir tout » vers B21. Rafraîchissement : `wire:poll.60s.visible` (uniquement onglet visible) ; ce poll n'est pas une activité (THREESTEP TS-41).
- NS-13 Un clic ouvre l'élément ET marque la notification lue (`markAsRead`), puis le compteur se met à jour sans rechargement (`$refresh`).
- NS-14 Chaque élément non lu possède le texte « Non lu » en plus du style (WCAG 1.4.1).
- NS-15 Badges de menu : nombre d'adhésions `nouvelle`, de dons `intention`, de messages `nouveau` ; calculés par requête agrégée mise en cache 60 s ; invalidés par les événements.

```php
class NewApplicationAdmin extends Notification implements ShouldQueue
{
    use Queueable;
    public function __construct(public int $applicationId, public string $label) {}
    public function via($n): array { return $n->prefers('applications', 'mail') ? ['database','mail'] : ['database']; }
    public function toDatabase($n): array
    {
        return ['type' => 'application', 'title' => 'Nouvelle demande d’adhésion',
                'body' => $this->label, 'url' => route('admin.applications.index', ['ouvrir' => $this->applicationId])];
    }
    public function toMail($n): MailMessage
    {
        return (new MailMessage)->subject('Nouvelle demande d’adhésion à BESYP')
            ->markdown('emails.admin.new-application', ['url' => route('admin.applications.index')]);
    }
}
```
```php
// Listener
public function handle(ApplicationConfirmed $e): void
{
    Notification::send(User::permission('applications.review')->where('is_active', true)->get(),
        new NewApplicationAdmin($e->application->id, $e->application->label()));
}
```

## 3. E-mails transactionnels (visiteurs)
| E-mail | Déclencheur | Contenu | Particularités |
|---|---|---|---|
| Confirmation d'adresse (adhésion) | envoi du formulaire | lien signé 24 h | expire ; ne dit pas si l'adresse est déjà connue |
| Accusé de réception d'adhésion | confirmation | délai annoncé, contact | |
| Bienvenue membre | acceptation | numéro de membre, prochaines étapes | |
| Refus (optionnel) | refus avec e-mail activé | formule courtoise, sans motif interne | texte validé par le client |
| Instructions de don | intention | coordonnées du mode choisi (depuis `settings`) | ne contient jamais de secret ; lien de contact |
| Remerciement de don | `recu` | remerciement, référence | reçu en v2 |
| Accusé de contact | message reçu | copie du sujet | |
| Réponse à un message | admin répond | texte saisi | enregistré dans l'historique |
| Confirmation newsletter | inscription | lien signé 48 h | double opt-in |
| Invitation admin | création de compte | lien signé 72 h | |
| Réinitialisation | demande | lien 60 min | |
| Alerte sécurité | mot de passe changé, nouvel appareil | « Ce n'était pas moi » | |

Règles : NS-20 gabarit unique `resources/views/vendor/mail` repris de la charte (fond `soft`, bandeau `night` avec logo, bande spectre, carte blanche 28 px, bouton pilule `indigo` ou `sun`, pied avec adresse et lien de désinscription le cas échéant) ; largeur 600 px ; texte alternatif sur chaque image ; version texte brut obligatoire ; `lang="fr"`. NS-21 expéditeur `no-reply@<domaine>` pour les automatiques, `contact@beninsynergieplus.org` en réponse (`reply-to`). NS-22 SPF, DKIM, DMARC configurés avant l'ouverture. NS-23 liens absolus `https`, aucun pixel de suivi. NS-24 en développement : `MAIL_MAILER=log` ; jamais d'envoi réel hors production (sécurité des données). NS-25 tests : `Mail::fake()` / `Notification::fake()`.

## 4. Centre de notifications (B21)
Liste paginée (20), filtres : toutes / non lues / par type, actions : marquer lu/non lu, tout marquer lu, supprimer lues > 30 jours (planifié). État vide : « Vous êtes à jour. » Composant `Admin\Notifications\Index`.

## 5. Critères d'acceptation
- Une adhésion confirmée crée 1 notification database par destinataire autorisé, et 0 pour un lecteur.
- Le sujet d'aucun e-mail ne contient de nom, d'e-mail ni de montant (test sur la chaîne).
- Le traitement d'un formulaire public reste < 800 ms même si le SMTP est lent (envoi en file).
- Compteur de la cloche mis à jour en <= 60 s sans action, et immédiatement après « Marquer lu ».
- Tous les e-mails passent un test de rendu texte brut et ne contiennent aucun lien `http://`.
