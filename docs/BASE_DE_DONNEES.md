# BASE_DE_DONNEES : modèle de données, migrations et seeders

Projet **besyp-laravel** · Version 1.0 du 7 décembre 2026 · MySQL 8.0, InnoDB, `utf8mb4` / `utf8mb4_unicode_ci`.
Référence des exigences : [SRS](SRS.md) §3, §10, §12 ; écrans : [FRS](FRS.md).

## Sommaire

1. [Conventions](#1-conventions)
2. [ERD (Mermaid)](#2-erd-mermaid)
3. [Dictionnaire de données](#3-dictionnaire-de-données)
4. [Index et contraintes](#4-index-et-contraintes)
5. [Données personnelles : chiffrement et conservation](#5-données-personnelles--chiffrement-et-conservation)
6. [Migrations ordonnées](#6-migrations-ordonnées)
7. [Seeders de contenu issus de besyp-refonte](#7-seeders-de-contenu-issus-de-besyp-refonte)
8. [Mapping contenu statique vers tables](#8-mapping-contenu-statique-vers-tables)
9. [Seeders techniques et de démonstration](#9-seeders-techniques-et-de-démonstration)
10. [Questions ouvertes](#10-questions-ouvertes)

---

## 1. Conventions

| Règle | Détail |
|---|---|
| Clés | `id` bigint non signé auto-incrémenté (interne). Référence publique/opaque : `reference` (ex. `ADH-2026-000123`) ou `ulid` ; jamais d'identifiant séquentiel exposé dans une URL publique |
| Horodatage | `created_at`, `updated_at` (UTC) ; `deleted_at` (suppression logique) sur contenu et fiches |
| Auteurs | `created_by`, `updated_by` : clé étrangère `users.id`, `nullOnDelete` |
| Statuts | colonnes `string(20)` castées vers des Enums PHP ; contraintes `CHECK` MySQL 8 pour les valeurs fermées |
| Chiffrement | colonnes marquées **(E)** : cast `encrypted` (texte, donc `text`) ; leur longueur n'est pas indexable ; recherche exacte via `*_hash` |
| Empreintes | `email_hash` = HMAC-SHA256 de l'e-mail normalisé (minuscules, sans espaces) avec `BESYP_HASH_KEY`, `char(64)` |
| Contenu source | `source_key` (clé stable issue de l'import, ex. `home.faq.3`), `source_hash` (empreinte du contenu importé), `edited_at` (première modification manuelle) : permettent des seeders idempotents qui ne réécrasent jamais le travail des éditeurs |
| Langue | unique (français) : pas de colonnes de traduction |
| JSON | colonnes `json` pour données de sections et listes courtes ; validées par schéma applicatif |
| Nommage | tables au pluriel `snake_case`, colonnes anglaises, libellés visibles en français dans les données |
| Suppression | `restrictOnDelete` par défaut ; `cascadeOnDelete` seulement pour les enfants stricts (sections d'une page, révisions, notes) |

## 2. ERD (Mermaid)

```mermaid
erDiagram
  users ||--o{ activity_log : "cause"
  users ||--o{ user_invitations : "invite"
  users }o--o{ roles : "model_has_roles"
  roles }o--o{ permissions : "role_has_permissions"

  media ||--o{ pages : "hero / og"
  media ||--o{ events : "card / hero / poster"
  media ||--o{ programs : "image"
  media ||--o{ team_members : "photo"
  media ||--o{ partners : "logo"
  media ||--o{ posters : "image"
  media ||--o{ articles : "cover"

  pages ||--o{ page_sections : "contient"
  pages ||--o{ page_revisions : "versions"
  pages ||--o{ pages : "parent"
  pages ||--o{ navigation_items : "cible"

  programs ||--o{ program_pillars : "piliers"

  faq_items }o--|| faq_groups : "groupe"

  legal_documents ||--o{ legal_document_versions : "versions"
  legal_document_versions ||--o{ consents : "acceptée"

  membership_applications ||--o| members : "devient"
  membership_applications ||--o{ consents : "consent"
  membership_applications ||--o{ internal_notes : "notes"
  membership_applications ||--o{ outbound_emails : "échanges"
  members ||--o{ internal_notes : "notes"
  donation_intents ||--o{ consents : "consent"
  donation_intents ||--o{ internal_notes : "notes"
  donation_intents ||--o{ outbound_emails : "échanges"
  contact_messages ||--o{ consents : "consent"
  contact_messages ||--o{ internal_notes : "notes"
  contact_messages ||--o{ outbound_emails : "réponses"
  newsletter_subscribers ||--o{ consents : "consent"
  newsletter_campaigns ||--o{ newsletter_deliveries : "envois"
  newsletter_subscribers ||--o{ newsletter_deliveries : "reçoit"
  data_requests }o--o| contact_messages : "origine"
  users ||--o{ membership_applications : "assignée à"
  users ||--o{ contact_messages : "assigné à"

  users { bigint id PK
    string email UK
    string name
    text two_factor_secret
    timestamp two_factor_confirmed_at
    bool is_active }
  roles { bigint id PK
    string name UK }
  permissions { bigint id PK
    string name UK }
  media { bigint id PK
    string base_name
    string collection
    json widths
    string alt
    string title }
  pages { bigint id PK
    string key UK
    string slug UK
    string template
    string status
    string seo_title }
  page_sections { bigint id PK
    bigint page_id FK
    string type
    int position
    json data }
  page_revisions { bigint id PK
    bigint page_id FK
    json snapshot }
  navigation_items { bigint id PK
    string menu
    string label
    int position }
  events { bigint id PK
    string slug UK
    string category
    datetime starts_at
    string status }
  programs { bigint id PK
    string kind
    string slug
    int position }
  program_pillars { bigint id PK
    bigint program_id FK
    string title }
  articles { bigint id PK
    string slug UK
    string status }
  posters { bigint id PK
    bigint media_id FK
    int year }
  faq_groups { bigint id PK
    string key UK }
  faq_items { bigint id PK
    bigint faq_group_id FK
    string question }
  team_members { bigint id PK
    string role_title
    bigint photo_media_id FK }
  partners { bigint id PK
    string name
    string category }
  testimonials { bigint id PK
    text quote }
  stats { bigint id PK
    string key
    int value
    string scope }
  social_links { bigint id PK
    string network
    string url }
  settings { bigint id PK
    string group
    string key UK }
  legal_documents { bigint id PK
    string key UK
    string slug UK }
  legal_document_versions { bigint id PK
    bigint legal_document_id FK
    int version
    string status }
  cookie_definitions { bigint id PK
    string name
    string category }
  redirects { bigint id PK
    string from_path UK
    string to_path
    smallint status_code }
  membership_applications { bigint id PK
    string reference UK
    string status
    string email_hash
    date retention_until }
  members { bigint id PK
    string member_number UK
    string status
    date left_at
    date retention_until }
  donation_intents { bigint id PK
    string reference UK
    string status
    string payment_method
    date retention_until }
  contact_messages { bigint id PK
    string reference UK
    string status
    date retention_until }
  newsletter_subscribers { bigint id PK
    string email_hash UK
    string status }
  newsletter_campaigns { bigint id PK
    string subject
    string status }
  newsletter_deliveries { bigint id PK
    bigint campaign_id FK
    bigint subscriber_id FK }
  consents { bigint id PK
    string consentable_type
    bigint consentable_id
    string purpose
    bigint legal_document_version_id FK }
  data_requests { bigint id PK
    string reference UK
    string type
    date due_at }
  internal_notes { bigint id PK
    string notable_type
    bigint notable_id
    bigint user_id FK }
  outbound_emails { bigint id PK
    string mailable_type
    bigint mailable_id
    string subject }
  activity_log { bigint id PK
    string log_name
    string event
    json properties }
```

Tables techniques Laravel non représentées : `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `notifications`, `model_has_permissions`.

## 3. Dictionnaire de données

Légende : PK clé primaire, FK clé étrangère, UK unique, **(E)** chiffré, N nullable. Les colonnes `created_at/updated_at/deleted_at` ne sont répétées que si elles s'écartent de la convention.

### 3.1 Identité et accès

**`users`**

| Colonne | Type | Notes |
|---|---|---|
| id | bigint PK | |
| name | string(120) | |
| email | string(190) UK | normalisé en minuscules |
| email_verified_at | timestamp N | l'invitation vaut vérification |
| password | string | hachage |
| two_factor_secret | text N (E) | géré par Fortify |
| two_factor_recovery_codes | text N (E) | |
| two_factor_confirmed_at | timestamp N | 2FA obligatoire : non null pour accéder |
| avatar_media_id | FK media N | |
| is_active | bool | défaut true |
| last_login_at | timestamp N | |
| last_login_ip_hash | char(16) N | empreinte tronquée, pas d'IP en clair |
| password_changed_at | timestamp N | |
| remember_token | string(100) N | |
| deleted_at | timestamp N | |

**`user_invitations`** : id, email, role_id FK, token_hash char(64) UK, invited_by FK users, expires_at, accepted_at N, created_at.

**`roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`** : tables spatie/laravel-permission standard (`guard_name = web`). Permissions nommées `module.action` (voir ROLES_ET_PERMISSIONS).

**`activity_log`** : table spatie/laravel-activitylog (`log_name`, `description`, `subject_type/id`, `event`, `causer_type/id`, `properties` json, `batch_uuid`) ; colonne ajoutée `ip_hash` char(16) N. Pour les modèles de données personnelles, `properties` ne contient que les clés modifiées.

### 3.2 Contenu

**`media`**

| Colonne | Type | Notes |
|---|---|---|
| id | bigint PK | |
| uuid | char(26) UK | ULID |
| collection | string(30) | hero, team, gallery, poster, partner, event, program, og, logo, document, misc |
| disk | string(20) | `public` ou `private` |
| base_name | string(190) | nom sans largeur ni extension, ex. `adm-1` ; pour un document : chemin complet |
| extension | string(8) | `webp`, `jpg`, `pdf`… |
| widths | json N | ex. `[360, 640]` ; variantes `base_name-{w}.webp` |
| width, height | int N | dimensions de l'original/variante de référence |
| mime | string(100) | |
| size | int unsigned | octets |
| checksum | char(64) | SHA-256 |
| alt | string(255) N | requis avant usage public |
| title | string(255) N | requis avant usage public |
| caption, credit | string(255) N | |
| license_status | string(20) | `verified`, `to_check`, `reserved` ; défaut `to_check` |
| license_note | text N | |
| source_key | string(120) N UK | |
| uploaded_by | FK users N | |
| deleted_at | | |

**`pages`**

| Colonne | Type | Notes |
|---|---|---|
| id | PK | |
| key | string(60) UK | `home`, `about`, `programs`, `events`, `membership`, `donate`, `contact`, `news`, `not_found` |
| slug | string(120) UK | chemin sans barre initiale ; accueil = chaîne vide, représentée par `/` |
| template | string(20) | `refonte` ou `site` (famille de CSS), `legal` non utilisé ici |
| title | string(160) | titre de menu |
| h1 | string(190) | |
| lead | text N | chapeau |
| breadcrumb_label | string(120) N | |
| parent_id | FK pages N | |
| status | string(20) | `draft`, `scheduled`, `published`, `archived` |
| published_at | timestamp N | |
| hero_media_id | FK media N | |
| seo_title | string(190) N | |
| seo_description | string(320) N | |
| robots | string(30) | défaut `index,follow` |
| sitemap_priority | decimal(2,1) | |
| sitemap_changefreq | string(10) N | |
| canonical_path | string(190) N | dérogation (super-administrateur) |
| og_title, og_description | string N | |
| og_image_media_id | FK media N | |
| is_system | bool | non supprimable |
| source_key, source_hash, edited_at | | import |
| created_by, updated_by | FK users N | |
| deleted_at | | |

**`page_sections`**

| Colonne | Type | Notes |
|---|---|---|
| id | PK | |
| page_id | FK pages cascade | |
| type | string(40) | liste fermée (FRS §16) |
| anchor | string(60) N | ancre HTML (ex. `administration`) |
| variant | string(40) N | classe de bande (`band-white`, `band-lilac`…) |
| position | smallint | unique avec page_id |
| is_visible | bool | |
| data | json | validé par schéma du type |
| source_key, source_hash, edited_at | | |

**`page_revisions`** : id, page_id FK cascade, snapshot json (page + sections), summary string(190) N, created_by FK, created_at.

**`navigation_items`** : id, menu (`header`, `footer_actions`, `footer_legal`, `header_actions`), parent_id FK N, label string(120), page_id FK N, url string(255) N, anchor string(60) N, style string(20) N (`leaf`, `red`, `line`), opens_new_tab bool, position smallint, is_visible bool, source_key.

**`events`**

| Colonne | Type | Notes |
|---|---|---|
| id, slug UK | | |
| title | string(190) | h1 |
| category | string(30) | `advocacy`, `culture`, `health` |
| tag_label | string(60) | étiquette de carte (« Plaidoyer et droits ») |
| summary | text | résumé de carte |
| lead | text N | chapeau |
| body | mediumtext N | HTML assaini |
| agenda_items | json N | liste « Au programme » |
| closing_quote | string(255) N | |
| cta | json N | boutons « Aller plus loin » |
| starts_at, ends_at | datetime N | |
| date_precision | string(10) | `none`, `year`, `day` |
| location | string(190) N | |
| is_recurring | bool | |
| card_media_id, hero_media_id, poster_media_id | FK media N | |
| is_featured | bool | à la une sur l'accueil |
| position | smallint | |
| status | string(20) | publication |
| published_at, seo_*, og_* | | comme `pages` |
| source_key, source_hash, edited_at | | |

**`programs`** : id, kind (`axis`, `flagship`, `tool`, `domain`, `mission`), slug string(120) N UK, anchor string(60) N, title string(190), summary text N, body mediumtext N, icon string(40) N, media_id FK N, cta_label string(80) N, cta_url string(255) N, cta_style string(20) N, position smallint, is_visible bool, source_key, source_hash, edited_at, soft deletes.
**`program_pillars`** : id, program_id FK cascade, position smallint, title string(190), text text N.

**`articles`** : id, slug UK, title, excerpt text N, body mediumtext N, cover_media_id FK N, tags json N, author_name string(120) N, status, published_at N, seo_title, seo_description, og_image_media_id, source_key, soft deletes.
**`posters`** : id, media_id FK, title string(190), year smallint N, link_url string(255) N, position, is_visible, source_key.

**`faq_groups`** : id, key string(40) UK (`home`), label.
**`faq_items`** : id, faq_group_id FK, question string(255), answer mediumtext (HTML assaini), position, is_visible, source_key, source_hash, edited_at.

**`team_members`** : id, display_name string(120) N, role_title string(255), photo_media_id FK N, bio text N, caption_in_image bool, consent_obtained_at date N (requis pour publier), position, is_low bool (décalage visuel), is_visible, source_key.
**`partners`** : id, name, category (`technical`, `financial`, `institutional`), logo_media_id FK N, url N, position, is_visible, source_key.
**`testimonials`** : id, quote text, author_label string(80) défaut « Anonyme », context string(190) N, consent_confirmed_at date N, position, is_visible, source_key.
**`stats`** : id, key string(40), label string(120), value int unsigned, suffix string(4) N, icon string(40) N, scope (`home`, `about`), position, is_visible ; unique (key, scope).
**`social_links`** : id, network (`facebook`, `linkedin`, `x`, `whatsapp`…), label string(120), url string(255), position, is_visible.
**`settings`** : id, group string(40), key string(120) UK, value json N, type string(20), is_public bool, updated_by FK N. Clés initiales : `org.*` (nom, e-mail, téléphones, adresse, numéros d'enregistrement), `site.*`, `mail.*`, `forms.*` (motifs, montants, devise, seuils), `retention.*`, `cookie.banner.*`, `seo.defaults.*`, `security.*`.
**`redirects`** : id, from_path string(190) UK (normalisé), to_path string(255), status_code smallint (301/302), is_active, hits int, last_hit_at N, source_key.

### 3.3 Conformité

**`legal_documents`** : id, key (`legal_notice`, `privacy`, `cookies`) UK, slug UK, title, h1, description string(320), published_version_id FK N.
**`legal_document_versions`** : id, legal_document_id FK, version smallint (unique avec document), body mediumtext (HTML assaini), status (`draft`, `published`, `superseded`), effective_at date N, published_at N, change_note string(255) N, validated_by_label string(120) N (nom de la personne qui a validé, texte libre), validated_at date N, created_by FK N.
**`cookie_definitions`** : id, name string(120), purpose string(255), storage_type (`cookie`, `local_storage`), category (`necessary`, `optional`), duration string(60), provider string(120) N, is_active bool, position.
**`consents`** : id, consentable_type, consentable_id (morph), purpose (`processing`, `newsletter`, `follow_up`), legal_document_version_id FK, granted_at, withdrawn_at N, ip_hash char(16) N ; index morph.
**`data_requests`** : id, reference UK, type (`access`, `rectification`, `erasure`, `objection`), requester_email_hash char(64), requester_email text (E), status (`received`, `in_progress`, `closed`), received_at, due_at (reçue + 1 mois), closed_at N, handled_by FK N, outcome string(255) N, contact_message_id FK N.

### 3.4 Relation (données personnelles)

**`membership_applications`**

| Colonne | Type | Notes |
|---|---|---|
| id, reference | PK, string(20) UK | `ADH-AAAA-NNNNNN` |
| status | string(20) | `new`, `in_review`, `accepted`, `rejected`, `archived` |
| first_name, last_name | text (E) | |
| email | text (E) | |
| email_hash | char(64) | index |
| phone, profession, address, city | text N (E) | |
| interests | json N | clés Enum (4 valeurs) ; non sensible |
| skills, motivations, experience | text N (E) | `motivations` requis à la saisie |
| decision_reason | text N (E) | refus : motif |
| assigned_to | FK users N | |
| submitted_at | timestamp | |
| decided_at, decided_by | N | |
| last_contact_at | timestamp N | dernier échange |
| retention_until | date | calculée |
| anonymized_at | timestamp N | |
| ip_hash | char(16) N | |
| deleted_at | | |

**`members`** : id, member_number string(20) UK (`BESYP-NNNNN`), application_id FK N, first_name (E), last_name (E), email (E), email_hash, phone (E) N, city (E) N, status (`active`, `suspended`, `ended`), joined_at date, left_at date N, end_reason text N (E), retention_until date, anonymized_at N, created_by FK N, soft deletes.

**`donation_intents`** : id, reference UK (`DON-AAAA-NNNNNN`), status (`new`, `contacted`, `confirmed`, `cancelled`, `archived`), first_name (E), last_name (E), email (E), email_hash, payment_method (`mobile_money`, `bank_transfer`, `paypal`, `cash`), amount_choice (`20`, `30`, `50`, `70`, `100`, `other`), amount_declared decimal(10,2) N, currency char(3) défaut `USD`, how_heard text N (E), confirmed_amount decimal(10,2) N, confirmed_at N, confirmed_method string(20) N, transaction_note string(120) N (non sensible, avertissement affiché), receipt_number string(30) N UK, receipt_sent_at N, assigned_to N, last_contact_at N, retention_until, anonymized_at N, ip_hash, soft deletes.

**`contact_messages`** : id, reference UK (`MSG-AAAA-NNNNNN`), status (`new`, `read`, `replied`, `spam`, `archived`), name (E), email (E), email_hash, phone (E) N, subject string(40), message text (E), source_page string(190) N, assigned_to N, replied_at N, replied_by N, last_contact_at, retention_until, ip_hash, soft deletes.

**`newsletter_subscribers`** : id, email text (E), email_hash char(64) UK, status (`pending`, `confirmed`, `unsubscribed`, `bounced`), token_hash char(64) N, token_expires_at N, confirmed_at N, unsubscribed_at N, source string(40) N, ip_hash, created_at, retention_until N.
**`newsletter_campaigns`** (Could) : id, subject, preheader N, body mediumtext, status (`draft`, `scheduled`, `sending`, `sent`), scheduled_at N, sent_at N, stats json N, created_by.
**`newsletter_deliveries`** (Could) : id, campaign_id FK cascade, subscriber_id FK cascade, status (`queued`, `sent`, `failed`), sent_at N ; unique (campaign_id, subscriber_id).

**`internal_notes`** : id, notable_type, notable_id (morph), user_id FK, body text (E), created_at.
**`outbound_emails`** : id, mailable_type, mailable_id (morph), subject string(190), body text N (E ; null si minimisation), sent_by FK, sent_at, status.

### 3.5 Plateforme

`notifications` (Laravel : notifications internes de la cloche), `cache`, `cache_locks`, `sessions` (pilote `database` pour pouvoir lister et révoquer les sessions), `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`.

## 4. Index et contraintes

| Table | Index / contrainte |
|---|---|
| users | UK email ; index (is_active) |
| pages | UK key, UK slug ; index (status, published_at) |
| page_sections | UK (page_id, position) ; index (page_id, is_visible) |
| events | UK slug ; index (status, position) ; index (starts_at) |
| media | UK uuid, UK source_key ; index (collection) ; index (license_status) |
| faq_items | index (faq_group_id, position) |
| redirects | UK from_path ; index (is_active) |
| membership_applications | UK reference ; index (status, submitted_at) ; index email_hash ; index retention_until |
| donation_intents / contact_messages | idem + index (receipt_number UK pour dons) |
| newsletter_subscribers | UK email_hash ; index (status, token_expires_at) |
| consents | index (consentable_type, consentable_id) ; index (purpose, granted_at) |
| activity_log | index (log_name), (subject_type, subject_id), (causer_type, causer_id), created_at |
| Clés étrangères | Toutes déclarées avec action explicite ; aucune donnée orpheline |
| CHECK | statuts et catégories fermés par `CHECK (col IN (...))` |

## 5. Données personnelles : chiffrement et conservation

| Table | Champs chiffrés | Recherche | `retention_until` | Action à l'échéance |
|---|---|---|---|---|
| membership_applications | prénom, nom, e-mail, téléphone, profession, adresse, ville, compétences, motivations, expérience, motif de décision | e-mail exact (hash), référence | dernier échange + 3 ans ; si acceptée : durée d'adhésion + 3 ans | anonymisation (conservation de statistiques : statut, intérêts, année) |
| members | prénom, nom, e-mail, téléphone, ville, motif de fin | e-mail exact, numéro | fin d'adhésion + 3 ans ; tant qu'actif : null | anonymisation |
| donation_intents | prénom, nom, e-mail, origine | e-mail exact, référence | dernier échange + 3 ans ; don confirmé : conservé selon obligations comptables à confirmer (Q-DB-01) | suppression (non confirmé) ou anonymisation (confirmé) |
| contact_messages | nom, e-mail, téléphone, message | e-mail exact, référence | dernier échange + 3 ans | suppression |
| newsletter_subscribers | e-mail | hash | non confirmé : 7 jours ; désinscrit : 30 jours puis hash de suppression (liste de refus) | suppression |
| data_requests | e-mail demandeur | hash | clôture + 3 ans | suppression |
| internal_notes, outbound_emails | corps | aucune | suit la fiche parente | suppression en cascade logique |
| activity_log, sessions, jobs | aucun contenu personnel | | 12 mois (journal technique) | `activitylog:clean` |

Toute purge est exécutée par `besyp:purge-expired`, qui journalise uniquement des compteurs (SRS-PRIV-03).

## 6. Migrations ordonnées

Horodatages de la forme `AAAA_MM_JJ_HHMMSS_` ; l'ordre garantit les dépendances de clés étrangères. Chaque migration a un `down()` sauf mention.

| N° | Migration | Contenu |
|---|---|---|
| 01 | `create_users_table` (existante, adaptée) | colonnes 2FA, `is_active`, `last_login_*`, soft deletes ; `password_reset_tokens`, `sessions` |
| 02 | `create_cache_and_jobs_tables` (existantes) | cache, jobs, failed_jobs |
| 03 | `create_permission_tables` | spatie/permission |
| 04 | `create_activity_log_table` (+ colonne `ip_hash`) | spatie/activitylog |
| 05 | `create_user_invitations_table` | |
| 06 | `create_notifications_table` | notifications Laravel |
| 07 | `create_media_table` | |
| 08 | `create_pages_table` | |
| 09 | `create_page_sections_table` | |
| 10 | `create_page_revisions_table` | |
| 11 | `create_navigation_items_table` | |
| 12 | `create_events_table` | |
| 13 | `create_programs_and_pillars_tables` | |
| 14 | `create_articles_and_posters_tables` | |
| 15 | `create_faq_tables` | |
| 16 | `create_team_members_table` | |
| 17 | `create_partners_testimonials_stats_tables` | |
| 18 | `create_social_links_and_settings_tables` | |
| 19 | `create_redirects_table` | |
| 20 | `create_legal_tables` | documents, versions, cookie_definitions |
| 21 | `create_membership_applications_table` | |
| 22 | `create_members_table` | |
| 23 | `create_donation_intents_table` | |
| 24 | `create_contact_messages_table` | |
| 25 | `create_newsletter_tables` | abonnés ; campagnes et remises (Could) |
| 26 | `create_consents_table` | |
| 27 | `create_data_requests_table` | |
| 28 | `create_internal_notes_and_outbound_emails_tables` | |
| 29 | `add_check_constraints` | contraintes CHECK de statuts |
| 30 | `add_foreign_keys_deferred` | clés circulaires (`legal_documents.published_version_id`, `pages.parent_id`) |

Règle : une migration ne contient jamais de données de contenu ; les contenus passent par les seeders. Toute évolution ultérieure = nouvelle migration (jamais d'édition d'une migration déjà exécutée en production). Jamais `migrate:fresh` en production.

## 7. Seeders de contenu issus de besyp-refonte

### 7.1 Chaîne d'extraction automatisée

```mermaid
flowchart LR
  A[besyp-refonte/*.html<br/>+ assets/img + tools/*.py] --> B[php artisan besyp:extract-static --source=../besyp-refonte]
  B --> C[database/seeders/data/*.json<br/>versionnés, relus]
  C --> D[php artisan besyp:import-content]
  D --> E[(MySQL)]
  C --> F[besyp:extract-static --check<br/>en CI : détecte tout écart]
```

| Étape | Détail |
|---|---|
| Extraction | Commande Artisan en PHP pur (`DOMDocument`/`DOMXPath`, aucune dépendance) qui lit les **pages générées** (source de vérité du rendu, pas le Python), découpe chaque page en sections par `<section>` et classes (`band-*`, `hero`, `pghero`, `adm`, `soutien`, `faq`), et écrit des JSON structurés : `pages.json`, `sections/<page>.json`, `events.json`, `programs.json`, `faq.json`, `team.json`, `partners.json`, `testimonials.json`, `stats.json`, `posters.json`, `navigation.json`, `legal.json`, `redirects.json`, `media.json`, `settings.json`, `social.json` |
| Contrôle | Chaque JSON contient `source_key` et `source_hash` ; une commande `--check` ré-extrait et signale tout écart avec les JSON versionnés (pour détecter un changement de `besyp-refonte`) |
| Données textes légaux | `legal.py` est la source (blocs `<mark>` détectés et signalés) ; le texte importé devient la **version 1** ; la **version 2** (mise à jour pour l'enregistrement en base) est un brouillon à valider |
| Médias | Lecture de `tools/images.json` (largeurs, dimensions) et du dossier `assets/img` : copie vers `storage/app/public/media/` sans transformation ; `alt` repris des pages (avant extraction du `alt` par image avec la règle « première occurrence non vide ») ; `title` généré = alt abrégé ou titre de la section, à relire ; licence `to_check` pour les images de banque d'images |

### 7.2 Règles d'idempotence

1. Clé naturelle : `source_key` unique par enregistrement (ex. `home.section.03`, `faq.home.2`, `team.4`, `event.festival-identites-cultures`).
2. `upsert` : si l'enregistrement n'existe pas, il est créé ; s'il existe et `edited_at IS NULL` et `source_hash` a changé, il est mis à jour ; s'il existe et `edited_at` n'est pas null (modifié par un éditeur), il est **ignoré** et signalé (option `--force` pour écraser, interdite en production sans confirmation).
3. Aucun doublon : rejouer le seeder 2 fois = 0 insertion, 0 modification (test automatisé).
4. Ordre déterministe et transaction par fichier ; le seeder est interruptible et reprenable.
5. Les suppressions dans le statique ne suppriment rien en base (rapport « orphelins »).
6. L'import n'écrit jamais de donnée personnelle ni de compte utilisateur.
7. Rapport final : créés, mis à jour, ignorés (édités), orphelins, avertissements (alt vide, `<mark>`, lien mort).

### 7.3 Liste des seeders (ordre d'exécution)

| Ordre | Seeder | Source | Produit |
|---|---|---|---|
| 1 | `RolesAndPermissionsSeeder` | ROLES_ET_PERMISSIONS | rôles et permissions (idempotent par nom) |
| 2 | `SettingsSeeder` | `build.py` (constantes `SITE_URL`, `MAIL`, `FORUM_URL`, `ALERT_URL`), `legal.py` (`MAIL`), pied de page | `settings`, `social_links` |
| 3 | `MediaSeeder` | `assets/img` (110 fichiers), `tools/images.json`, `assets/icons` | `media` |
| 4 | `StatsSeeder` | compteurs de l'accueil et de Qui sommes-nous | `stats` (valeurs **par page** comme aujourd'hui, avertissement AN-01) |
| 5 | `ProgramsSeeder` | accueil (domaines, missions), Actions et programmes (axes, RHRN 2, outils) | `programs`, `program_pillars` |
| 6 | `EventsSeeder` | pages d'événements et liste | `events` |
| 7 | `FaqSeeder` | `FAQ` de `build.py` | `faq_groups`, `faq_items` |
| 8 | `TeamSeeder` | `ADM` de `build.py` (7 portraits) | `team_members` ; nom absent pour le poste du responsable plaidoyer (AN-05) |
| 9 | `PartnersSeeder` | Qui sommes-nous (7 logos, liste textuelle) | `partners` |
| 10 | `TestimonialsSeeder` | accueil (3 témoignages) | `testimonials` |
| 11 | `PostersSeeder` | 14 affiches | `posters` ; articles des 3 cartes en brouillon sans corps |
| 12 | `PagesSeeder` | `PAGES` de `build.py` (titres, descriptions, priorités) | `pages` |
| 13 | `PageSectionsSeeder` | sections extraites de chaque page | `page_sections` |
| 14 | `NavigationSeeder` | `HNAV`, `NAV`, pied de page | `navigation_items` |
| 15 | `LegalDocumentsSeeder` | `tools/legal.py` | `legal_documents`, version 1 publiée (texte validé) ; version 2 en brouillon |
| 16 | `CookieDefinitionsSeeder` | `cookies.js`, politique de cookies | `cookie_definitions` (`besyp-cookies`, session, CSRF) |
| 17 | `RedirectsSeeder` | `.htaccess` (7 règles WordPress), pages `.html` | `redirects` (19 règles) |
| 18 | `FormOptionsSeeder` | formulaires adhésion/don | options (centres d'intérêt, montants, modes) dans `settings` |

Création du premier super-administrateur : **pas de seeder** (commande interactive `besyp:create-admin`).

## 8. Mapping contenu statique vers tables

| Contenu statique (besyp-refonte) | Table(s) | Champs / remarques |
|---|---|---|
| `index.html` : titre, description, priorité (`PAGES['index']`) | `pages` (key `home`) | `seo_title`, `seo_description`, `sitemap_priority` 1,0 |
| Hero 4 diapositives (`slide-1..4`) | `page_sections` type `hero_slider` | `data.slides[]` : image (`media_id`), titre, texte, boutons |
| Bloc « À propos » | `page_sections` type `about` | texte, bouton, image `apropos` |
| Domaines (3 cartes) | `programs` kind `domain` + section `domains` | images `domaine-droits`, `domaine-vbg`, `domaine-sante` |
| Bandeau d'alerte (témoignage anonyme) | `page_sections` type `alert_band` | |
| Compteurs (18 952, 50, années calculées depuis 2010, 20+) | `stats` scope `home` | chiffres officiels du 2026-12-08 (AN-01 résolue) |
| Mission (6 cartes) | `programs` kind `mission` | images `mission-1..6` |
| GANHO Alerte VBG | `page_sections` type `ganho_alert` | |
| Événements à venir (3 cartes) | `events` (`is_featured`) + section `events_cards` | images `event-mars`, `event-festival`, `event-decembre` |
| Notre administration (7 portraits `adm-1..7`, carte note, organigramme) | `team_members` + `settings` (`team.org_chart_url`) + section `team` | alt « Portrait de … » ; `is_low` pour le décalage |
| Témoignages (3) | `testimonials` | |
| Ateliers en images (`atelier-1..12`) | `media` collection `gallery` + section `gallery` | 9 affichés sur l'accueil, 4 miniatures dans le pied de page |
| FAQ (6) | `faq_items` groupe `home` | JSON-LD recalculé |
| Soutenez notre combat | `page_sections` type `support` (donnée partagée par un jeu de paramètres) | 3 cartes, 2 boutons |
| `qui-sommes-nous.html` | `pages` (`about`) + sections `page_hero`, `text_columns`, `stats`, `cards_grid`, `values_list`, `pillars`, `team`, `partners`, `support`, `contact_band` | 12 valeurs ; références administratives |
| `actions-programmes.html` | `pages` (`programs`) + sections | 4 axes (`programs` kind `axis`), RHRN 2 (`flagship`) + 4 `program_pillars`, 3 outils (`tool`) |
| `evenements.html` | `pages` (`events`) + liste dynamique de `events` | |
| 3 pages d'événement | `events` | `agenda_items`, `closing_quote`, `cta` |
| `devenir-membre.html`, `faire-un-don.html` | `pages` + sections + `form_embed` | champs de formulaire : options dans `settings`, soumissions dans `membership_applications` et `donation_intents` |
| Pied de page (colonnes, liens, droits) | `settings`, `navigation_items`, `social_links` | « Nos Actions » 6 liens ancrés |
| Pages légales (`legal.py`) | `legal_documents`, `legal_document_versions` | version 1 = texte validé ; `UPDATED` = `effective_at` |
| `cookies.js` (clé `besyp-cookies`, 12 mois) | `cookie_definitions`, `settings` `cookie.banner.*` | textes du bandeau |
| `404.html` | gabarit `errors/404` + `pages` (`not_found`) | texte éditable |
| `sitemap.xml`, `robots.txt` | générés dynamiquement | priorités dans `pages` ; plus de fichier statique |
| `.htaccess` (redirections WordPress) | `redirects` | 7 règles + pages `.html` |
| `assets/img/*` (110 fichiers) | `media` | variantes conservées |
| `assets/icons/*` | `media` collection `logo`/`og` ou fichiers statiques de `public/` | favicons, apple-touch, icônes 192/512/maskable |
| Formulaire du pied de page (`data-mailto`) | `newsletter_subscribers` | double opt-in |
| Mentions JSON-LD (`head()`) | calculé par `SeoBuilder` à partir de `settings` | pas de stockage |

## 9. Seeders techniques et de démonstration

| Seeder | Usage | Contenu |
|---|---|---|
| `DemoUsersSeeder` | local et recette uniquement (refuse `APP_ENV=production`) | comptes de démonstration par rôle avec mots de passe générés aléatoirement et affichés une fois en console ; 2FA non préconfigurée |
| `DemoRelationSeeder` | local et recette | fiches factices générées par Faker (fr_FR), adresses `@example.invalid`, aucune donnée réelle |
| Factories | tests | `MembershipApplicationFactory`, `DonationIntentFactory`, `ContactMessageFactory`, `NewsletterSubscriberFactory`, `PageFactory`, `EventFactory`, `MediaFactory` |

## 10. Questions ouvertes

| ID | Question | À trancher par |
|---|---|---|
| Q-DB-01 | Dons confirmés : durée de conservation exigée par la comptabilité (au-delà des 3 ans ?) | Trésorerie, juriste |
| Q-DB-02 | Souhaite-t-on conserver une liste de refus de newsletter (empreinte seule) après désinscription ? | Juriste |
| Q-DB-03 | Journal de sécurité : 12 mois ou plus ? | Juriste |
| Q-DB-04 | Faut-il stocker le corps des e-mails de réponse (`outbound_emails.body`) ou seulement l'objet et la date ? | Direction, juriste |
| Q-DB-05 | Numérotation des membres : format souhaité ? | Adhésions |

## 11. Décisions du 2026-12-07 et état de la phase 0
- **Implémenté en phase 0** (migrations réelles) : `users` (+ `is_active`, `password_changed_at`, `last_login_at`, `last_login_ip_hash`, `deleted_at`, colonnes 2FA de Fortify), `password_reset_tokens`, `sessions`, `cache`, `jobs`, tables `spatie/laravel-permission` (`roles`, `permissions`, `model_has_*`, `role_has_permissions`), `activity_log`, **`settings`** (`key` unique, `value` json, `group`, `label`, `is_open_question`). Écart avec le §3 : `settings` de la phase 0 n'a pas encore `type`, `is_public`, `updated_by` (ajoutés en phase 2).
- **Espace membre (D-05)** : `users` est la table de comptes commune ; à ajouter (phase 2) `member_profiles` (user_id FK unique, téléphone chiffré, ville, centres d'intérêt), `membership_subscriptions` (cotisation : période, montant XOF, statut), `consents` (type, version, accordé le, retiré le), `data_requests` (export / suppression, statut), et le lien `donations.user_id` N pour l'historique de dons.
- **Dons (D-06)** : devise `XOF` (entier, sans décimale) ; `donations` : `gateway` (`record_only`, `kkiapay`, `fedapay`, `paypal`), `status` (`pending`, `confirmed`, `failed`, `refunded`, `voided`), `external_reference`, `reconciled_at`, `reconciled_by` ; `donation_certificates` (numéro `ATT-AAAA-NNNNNN` unique, code de vérification, `voided_at`, motif) ; `donation_ledger_entries` (journal des mouvements pour le rapprochement).
- **Articles (D-11)** : `articles` (slug unique, titre, chapô, corps assaini, `category_id`, image, `meta_title`, `meta_description`, `status`, `published_at`) et `article_categories`.
- **Conservation (D-08)** : `settings` `retention.*` = `null` (illimitée) ; `retention_until` reste NULL ; aucune purge automatique ; risque légal : DECISIONS.md.
- **Chiffres (D-10)** : clés `stats.members_count`, `stats.associations_count`, `stats.founded_year`, `stats.partners_count` (Q-CHIFFRES close le 2026-12-08 : 50 associations, création 2010 ; `is_open_question` = faux).

## 12. État de la phase 2 (8 décembre 2026)
Schéma complet migré (42 tables, 21 migrations datées `2026_12_08_2xx000_*`, contraintes CHECK dans `…220000_add_check_constraints`). Écarts documentés dans DECISIONS.md **ADR-24** (donations, fonds, attestations, journal, catégories/étiquettes, profils et cotisations des membres, associations membres ; colonnes ajoutées `media.directory`, `programs.subtitle/items`, `stats.computed_from`, `posters.label`, `pages.robots` de 120 caractères). Les JSON d'import sont dans `database/seeders/data/` (`php artisan besyp:extract-static`, `--check` en CI) et s'importent avec `php artisan besyp:import-content`.
