<?php

/*
|--------------------------------------------------------------------------
| Paramètres propres à BESYP
|--------------------------------------------------------------------------
| Aucune valeur secrète ici : les secrets viennent de .env.
*/

return [
    'name' => 'Bénin Synergies PLUS',
    'short_name' => 'BESYP',

    // Domaine canonique du site public (sitemap, canonical, JSON-LD)
    'canonical_url' => env('BESYP_CANONICAL_URL', env('APP_URL')),

    // Préfixe de l'administration (décision : URL en français)
    'admin_prefix' => 'administration',

    // Adresses `/{slug}` jamais attribuées à une page publique (zones privées, outils)
    'reserved_slugs' => ['administration', 'connexion', 'deconnexion', 'mot-de-passe', 'verification-2fa', 'confirmation-mot-de-passe', 'compte', 'invitation', 'verrouille', 'espace-membre', 'livewire', 'storage', 'build', 'up', '404'],

    // Clé HMAC distincte de APP_KEY (empreintes d'e-mail et d'IP)
    'hash_key' => env('BESYP_HASH_KEY'),

    // Destinataire des notifications administrateur (dons, adhésions, messages)
    'admin_notify_email' => env('BESYP_ADMIN_NOTIFY_EMAIL'),

    /*
    | Politique de session (minutes). Décisions du client :
    | administration : verrouillage 15 min (2026-12-08, remplace 10 min), expiration 30 min ;
    | membre : verrouillage 15 min, expiration 60 min ; visiteur public : aucune session.
    | `warn_before` : avertissement (secondes) avant le verrouillage (modale « Rester connecté »).
    */
    'session' => [
        'admin' => [
            'lock_after' => (int) env('BESYP_ADMIN_LOCK_MINUTES', 15),
            'expire_after' => (int) env('BESYP_ADMIN_EXPIRE_MINUTES', 30),
        ],
        'member' => [
            'lock_after' => (int) env('BESYP_MEMBER_LOCK_MINUTES', 15),
            'expire_after' => (int) env('BESYP_MEMBER_EXPIRE_MINUTES', 60),
        ],
    ],

    // « Se souvenir de moi » : cookie court (jours), la 2FA reste exigée à chaque nouvelle connexion
    'warn_before' => 60,

    // Sécurité des comptes (SECURITE_LOGIN) : historique des mots de passe, invitations, alertes
    'security' => [
        'password_history' => 5,
        'invitation_hours' => 72,
        'failed_login_alert_threshold' => 10, // échecs en 10 min -> alerte aux super-administrateurs
        'sessions_listed_max' => 20,
    ],

    'remember_days' => (int) env('BESYP_REMEMBER_DAYS', 7),

    // Rôles qui donnent accès à l'administration (le rôle « membre » n'en fait PAS partie)
    'admin_roles' => ['super-admin', 'admin', 'editor', 'member-manager', 'viewer'],
    'member_role' => 'membre',

    /*
    | Durées de conservation en MOIS. null = ILLIMITÉE (décision du client du 2026-12-07).
    | Aucune purge automatique n'est active tant qu'une valeur reste null.
    | Risque légal consigné dans docs/DECISIONS.md (limitation de conservation, loi béninoise / APDP).
    */
    'retention' => [
        'applications_rejected_months' => null,
        'messages_archived_months' => null,
        'newsletter_unconfirmed_days' => null,
        'donations_months' => null,
        'members_months' => null,
    ],

    /*
    | Dons (D-06, D-14) : devise XOF, entiers. Passerelle par défaut = enregistrement en base (`record_only`), toujours active.
    | KKiaPay, FedaPay et PayPal sont prévues (App\Services\Donations\PaymentGateway) mais NON actives : aucun adaptateur
    | n'est livré avant la phase 8 ; ajouter une clé à `enabled_gateways` n'a d'effet qu'avec son adaptateur.
    */
    'donations' => [
        'currency' => 'XOF',
        'default_gateway' => env('BESYP_DONATION_GATEWAY', 'record_only'),
        'enabled_gateways' => ['record_only'],
    ],

    // Mesure d'audience (abstraction, ADR-09) : aucun outil actif par défaut ; chargée seulement après « Tout accepter ».
    // `provider` : none | matomo | plausible | umami (Matomo auto-hébergé unique recommandé). Voir App\Support\Analytics.
    'analytics' => [
        'provider' => env('BESYP_ANALYTICS_PROVIDER', 'none'),
        'enabled' => (bool) env('BESYP_ANALYTICS_ENABLED', false),
        'base_url' => env('BESYP_ANALYTICS_BASE_URL'),     // ex. https://stats.exemple.org
        'script_url' => env('BESYP_ANALYTICS_SCRIPT_URL'), // surcharge explicite du script
        'site_id' => env('BESYP_ANALYTICS_SITE_ID'),
        'consent_key' => 'besyp-cookies',
    ],

    // Import du contenu du site statique (commandes besyp:extract-static et besyp:import-content)
    'static_source' => env('BESYP_STATIC_SOURCE', base_path('../besyp-refonte')),
    'content_data_path' => database_path('seeders/data'),
    'articles_path' => database_path('content/articles'),

    // Devise des dons (aucune passerelle en phase 0)
    'currency' => 'XOF',

    // Valeurs par défaut des réglages éditables (table settings), voir SettingsSeeder
    'defaults' => [
        'stats.members_count' => 18952,
        'stats.associations_count' => 50, // Chiffre officiel validé le 2026-12-08 : 50 associations
        'stats.founded_year' => 2010,     // Chiffre officiel validé le 2026-12-08 : création en 2010
        'stats.partners_count' => 20,
        'contact.email' => 'contact@beninsynergieplus.org',
        'contact.phone_1' => '+229 01 96 53 66 00',
        'contact.phone_2' => '+229 01 97 89 42 20',
    ],
];
