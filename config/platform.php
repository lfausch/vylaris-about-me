<?php

return [
    'setup_token' => env('SETUP_TOKEN'),
    'db_preset' => (bool) env('DB_PRESET'),
    'queue_worker' => (bool) env('QUEUE_WORKER'),
    'trusted_proxies' => env('TRUSTED_PROXIES'),
    'clamav' => env('CLAMAV_BIN'),

    'version' => trim((string) @file_get_contents(__DIR__.'/../VERSION')) ?: '0.0.0',
    'installed_marker' => storage_path('app/installed'),
    'require_verification' => (bool) env('REQUIRE_EMAIL_VERIFICATION', true),
    'locales' => ['de' => 'Deutsch', 'en' => 'English'],

    // self-hosted (own installation, no tariffs, no billing) | saas (public platform with tariffs)
    'mode' => env('PLATFORM_MODE', 'self-hosted'),
    'license_public_key' => env('LICENSE_PUBLIC_KEY'),
    'license_private_key' => env('LICENSE_PRIVATE_KEY'), // only on the vendor's licence server
    'license_server' => env('LICENSE_SERVER'),
    'license_grace_days' => 14,
    // Releases are fetched from GitHub and must be signed. The release workflow ships the public key.
    'update_public_key' => env('UPDATE_PUBLIC_KEY') ?: trim((string) @file_get_contents(__DIR__.'/../resources/update.pub')),
    'update_repository' => env('UPDATE_REPOSITORY') ?: 'lfausch/vylaris-about-me',
    'update_api' => env('UPDATE_API') ?: 'https://api.github.com',
    'update_token' => env('UPDATE_GITHUB_TOKEN'), // only for a private repository
    'runtime' => (int) env('VAM_RUNTIME'), // set by the Docker image

    'sso' => [
        'issuer' => env('OIDC_ISSUER'),
        'client_id' => env('OIDC_CLIENT_ID'),
        'client_secret' => env('OIDC_CLIENT_SECRET'),
        'label' => env('OIDC_LABEL', 'SSO'),
        'trust_email' => (bool) env('OIDC_TRUST_EMAIL', false),
    ],

    // The profile assistant: any endpoint that speaks the OpenAI chat API.
    'ai' => [
        'base_url' => env('AI_BASE_URL'),
        'api_key' => env('AI_API_KEY'),
        'model' => env('AI_MODEL'),
        // none | searxng | brave | model (the model searches the web itself)
        'search' => env('AI_SEARCH', 'none'),
        'searxng_url' => env('AI_SEARXNG_URL'),
        'brave_key' => env('AI_BRAVE_KEY'),
    ],

    'branding' => [
        'name' => 'Vylaris About Me',
        'primary' => '#22d3ee',
        'secondary' => '#0e7490',
        'accent' => '#5eead4',
        'font' => 'sans',
        'footer' => '',
        'support_email' => '',
        'support_url' => '',
        'imprint' => '',
        'privacy' => '',
        'terms' => '',
        'dpa' => '',
        'logo' => '',
        'favicon' => '',
        'default_theme' => '',
        'mail_from_name' => '',
    ],

    'permissions' => [
        'profiles.view' => 'Seiten ansehen',
        'profiles.edit' => 'Seiten bearbeiten',
        'profiles.publish' => 'Seiten veröffentlichen',
        'media.manage' => 'Medien verwalten',
        'analytics.view' => 'Analytics ansehen',
        'members.manage' => 'Mitglieder verwalten',
        'roles.manage' => 'Rollen verwalten',
        'billing.manage' => 'Abrechnung verwalten',
        'domains.manage' => 'Domains verwalten',
        'integrations.manage' => 'Integrationen verwalten',
        'settings.manage' => 'Einstellungen verwalten',
    ],

    'system_roles' => [
        'owner' => ['name' => 'Inhaber', 'permissions' => ['*']],
        'admin' => ['name' => 'Administrator', 'permissions' => [
            'profiles.view', 'profiles.edit', 'profiles.publish', 'media.manage', 'analytics.view',
            'members.manage', 'roles.manage', 'domains.manage', 'integrations.manage', 'settings.manage',
        ]],
        'editor' => ['name' => 'Redakteur', 'permissions' => [
            'profiles.view', 'profiles.edit', 'profiles.publish', 'media.manage', 'analytics.view',
        ]],
        'viewer' => ['name' => 'Betrachter', 'permissions' => ['profiles.view', 'analytics.view']],
        // Employees only manage their own page, through /my-page.
        'member' => ['name' => 'Mitarbeitende', 'permissions' => []],
    ],

    // null = unlimited
    'limits' => [
        'profiles' => 'Anzahl Seiten',
        'members' => 'Anzahl Mitglieder',
        'employees' => 'Mitarbeitende mit eigener Seite',
        'storage_mb' => 'Speicherplatz (MB)',
        'domains' => 'Eigene Domains',
        'analytics_days' => 'Analytics-Historie (Tage)',
        'ai_runs' => 'KI-Vorschläge pro Person und Monat',
    ],
    'features' => [
        'custom_html' => 'Eigenes HTML/CSS',
        'api' => 'API-Zugriff',
        'integrations' => 'Webhooks, Plugins und Automationen',
        'organizations' => 'Unterorganisationen und eigene Rollen',
        'premium_themes' => 'Premium-Themes',
        'ai_assistant' => 'KI-Assistent',
        'remove_branding' => 'Plattform-Hinweis ausblenden',
    ],

    'events' => [
        'profile.published' => 'Seite veröffentlicht',
        'form.submitted' => 'Kontaktanfrage erhalten',
        'booking.requested' => 'Buchungsanfrage erhalten',
        'member.joined' => 'Mitglied beigetreten',
        'member.requested' => 'Beitrittsanfrage erhalten',
        'company.registered' => 'Neues Unternehmen wartet auf Freigabe',
        'company.approved' => 'Unternehmen freigeschaltet',
        'domain.verified' => 'Domain verifiziert',
        'payment.succeeded' => 'Zahlung eingegangen',
        'report.created' => 'Seite gemeldet',
    ],

    'reserved_slugs' => [
        'admin', 'api', 'app', 'login', 'logout', 'register', 'install', 'dashboard', 'media', 'r', 'm', 'p', 'e', 'pages',
        'blog', 'site', 'status', 'up', 'developers', 'build', 'storage', 'password', 'email', 'invite', 'two-factor',
        'auth', 'webauthn', 'cron', 'billing', 'legal', 'sitemap', 'robots', 'help', 'support', 'www',
        'company', 'join', 'my-page', 'account', 'notifications', 'organization', 'organizations', 'profiles', 'themes',
        'content', 'library', 'assistant', 'domains', 'design', 'verwaltung', 'analytics', 'inbox', 'integrations', 'automations', 'reseller', 'payments',
    ],

    // Would collide with the actions below a page, e.g. /company/report.
    'reserved_member_slugs' => ['unlock', 'report', 'send', 'vote', 'vcard', 'login', 'start', 'verwaltung'],

    'account_types' => ['personal' => 'Privatperson', 'company' => 'Unternehmen', 'club' => 'Verein'],

    'company_modes' => ['locked', 'strict', 'suggest'],

    'kinds' => [
        'personal' => 'Visitenkarte', 'creator' => 'Creator-Seite', 'business' => 'Unternehmensseite',
        'club' => 'Vereinsseite', 'product' => 'Produktseite', 'event' => 'Eventseite',
        'portfolio' => 'Portfolio', 'landing' => 'Landingpage', 'site' => 'Mini-Website',
    ],
];
