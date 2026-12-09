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
    'reserved_slugs' => ['administration', 'connexion', 'deconnexion', 'mot-de-passe', 'verification-2fa', 'confirmation-mot-de-passe', 'compte', 'invitation', 'verrouille', 'espace-membre', 'livewire', 'storage', 'build', 'up', '404', 'newsletter', 'formulaire', 'dons', 'apercu'],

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
    | KKiaPay, FedaPay et PayPal ont un squelette d'adaptateur (App\Services\Donations\Gateways) mais sont NON actives :
    | une passerelle externe n'est utilisable que si sa clé figure dans `enabled_gateways` ET si ses secrets sont renseignés (.env).
    | Aucun secret dans le dépôt : tout vient de .env (BESYP_KKIAPAY_*, BESYP_FEDAPAY_*, BESYP_PAYPAL_*).
    */
    'donations' => [
        'currency' => 'XOF',
        'default_gateway' => env('BESYP_DONATION_GATEWAY', 'record_only'),
        'enabled_gateways' => array_values(array_filter(array_map('trim', explode(',', (string) env('BESYP_DONATION_ENABLED_GATEWAYS', 'record_only'))))),
        // Bornes de saisie (XOF entiers). Modifiables en administration (réglages `forms.donation_min` / `forms.donation_max`).
        'min_amount' => 500,
        'max_amount' => 50000000,
        'gateways' => [
            'kkiapay' => [
                'public_key' => env('BESYP_KKIAPAY_PUBLIC_KEY'),
                'private_key' => env('BESYP_KKIAPAY_PRIVATE_KEY'),
                'secret' => env('BESYP_KKIAPAY_SECRET'),
                'sandbox' => (bool) env('BESYP_KKIAPAY_SANDBOX', true),
                'base_url' => env('BESYP_KKIAPAY_BASE_URL', 'https://api.kkiapay.me'),
                'sandbox_base_url' => 'https://api-sandbox.kkiapay.me',
            ],
            'fedapay' => [
                'secret_key' => env('BESYP_FEDAPAY_SECRET_KEY'),
                'webhook_secret' => env('BESYP_FEDAPAY_WEBHOOK_SECRET'),
                'sandbox' => (bool) env('BESYP_FEDAPAY_SANDBOX', true),
                'base_url' => env('BESYP_FEDAPAY_BASE_URL', 'https://api.fedapay.com'),
                'sandbox_base_url' => 'https://sandbox-api.fedapay.com',
            ],
            'paypal' => [
                'client_id' => env('BESYP_PAYPAL_CLIENT_ID'),
                'client_secret' => env('BESYP_PAYPAL_CLIENT_SECRET'),
                'webhook_id' => env('BESYP_PAYPAL_WEBHOOK_ID'),
                'sandbox' => (bool) env('BESYP_PAYPAL_SANDBOX', true),
                'base_url' => env('BESYP_PAYPAL_BASE_URL', 'https://api-m.paypal.com'),
                'sandbox_base_url' => 'https://api-m.sandbox.paypal.com',
            ],
        ],
    ],

    /*
    | Formulaires publics (phase 6). Pas de session ni de cookie pour le visiteur (ADR-04, ADR-46) :
    | jeton signé à usage unique + honeypot + délai minimal + limitation de débit (sans service tiers, D-02).
    | `enabled` : interrupteur général (réglage `forms.enabled` en administration, prioritaire) ; à passer à false tant que la
    | version 2 des textes légaux n'est pas validée (Q-14, risque RK-03).
    */
    'forms' => [
        'enabled' => (bool) env('BESYP_FORMS_ENABLED', true),
        'token_ttl_minutes' => 360,
        'reply_days' => 7,
        // Plafonds de débit (par heure et par IP ; par jour et par e-mail)
        'limits' => [
            'ip_per_hour' => 5,
            'email_per_day' => 3,
        ],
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
    /*
    | Modèles de réponse (fiches d'adhésion et de message) : objet et texte de départ, modifiables avant l'envoi.
    */
    'reply_templates' => [
        'application_welcome' => [
            'label' => 'Adhésion acceptée',
            'subject' => 'Bienvenue au sein de BESYP',
            'body' => "Bonjour,

Nous avons le plaisir de vous confirmer que votre demande d'adhésion est acceptée. Bienvenue au sein du réseau Bénin Synergies PLUS.

Nous reviendrons vers vous très prochainement pour la suite.",
        ],
        'application_more_info' => [
            'label' => 'Demande de précisions',
            'subject' => "Votre demande d'adhésion à BESYP",
            'body' => "Bonjour,

Merci pour votre demande d'adhésion. Pour pouvoir l'examiner, pourriez-vous nous préciser les points suivants :

- 

Merci d'avance.",
        ],
        'application_declined' => [
            'label' => 'Adhésion refusée',
            'subject' => "Réponse à votre demande d'adhésion à BESYP",
            'body' => "Bonjour,

Merci de l'intérêt que vous portez à BESYP. Après examen, nous ne pouvons pas donner suite à votre demande d'adhésion pour le moment.

Nous restons à votre disposition pour toute question.",
        ],
        'message_thanks' => [
            'label' => 'Accusé et suite donnée',
            'subject' => 'Votre message à BESYP',
            'body' => "Bonjour,

Merci pour votre message. Nous l'avons bien reçu et nous revenons vers vous rapidement.",
        ],
        'message_testimony' => [
            'label' => 'Témoignage : accord de diffusion',
            'subject' => 'Votre témoignage',
            'body' => "Bonjour,

Merci de votre confiance. Nous ne diffuserons votre témoignage qu'avec votre accord explicite écrit. Souhaitez-vous qu'il soit publié, et sous quelle forme (prénom, anonyme) ?",
        ],
    ],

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
