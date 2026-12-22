<?php

/*
| CPSU ONE platform settings. Values marked "pending" need confirmation from CPSU MIS
| before production (see docs/17-KNOWN-LIMITATIONS-AND-PENDING-DECISIONS.md).
*/

return [

    // Pending: the institutional email domain. When set, admins can only provision addresses on it.
    'institutional_email_domain' => env('CPSU_EMAIL_DOMAIN'),

    'auth' => [
        // Local login for pre-provisioned employees. Keep enabled until institutional SSO is confirmed.
        'local_login_enabled' => (bool) env('CPSU_LOCAL_LOGIN', true),
        // Sign-in by face alone (FaceID 1:N identify), for every user with a registered face, administrators
        // included. FaceID has no liveness check, so a photo may pass. Off unless CPSU_FACE_LOGIN=true.
        'face_login_enabled' => (bool) env('CPSU_FACE_LOGIN', false),
    ],

    // Legacy: read only once, by the migration that moves these secrets into the database (Admin → System
    // Directory now manages them). CPSU_SYSTEM_SSO_SECRETS="HRIS=<64 hex>,DOCTRACK=<64 hex>". Delete it after migrating.
    'system_sso_secrets' => collect(explode(',', (string) env('CPSU_SYSTEM_SSO_SECRETS', '')))
        ->map(fn (string $pair) => array_map('trim', explode('=', $pair, 2)))
        ->filter(fn (array $pair) => count($pair) === 2 && $pair[0] !== '' && strlen($pair[1]) >= 32) // shorter secrets are ignored: too easy to guess
        ->mapWithKeys(fn (array $pair) => [strtoupper($pair[0]) => $pair[1]])
        ->all(),

    // One-click sign-in key (php artisan cpsu:sso-keys): systems verify links with its public key, so none holds a secret.
    'sso_private_key_path' => env('CPSU_SSO_PRIVATE_KEY_PATH', storage_path('app/private/cpsu-one-sso.pem')),

    // Developer PC only: send localhost to this HTTPS address (e.g. https://local.cpsu.edu.ph) so
    // in-app systems keep their login (docs/07). Leave empty in production.
    'local_url' => env('CPSU_LOCAL_URL'),

    // Pending: who employees contact to correct their profile or get help, e.g. "MIS Office, mis@cpsu.edu.ph".
    // Shown on My Profile and Help; when empty those pages say "your CPSU ONE administrator".
    'support_contact' => env('CPSU_SUPPORT_CONTACT'),

    // Google Workspace sign-in for pre-provisioned employees (docs/07). OAuth client is in config/services.php.
    'sso' => [
        'enabled' => (bool) env('CPSU_SSO_ENABLED', false),
    ],

];
