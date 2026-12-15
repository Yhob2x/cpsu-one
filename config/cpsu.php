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
    ],

    // CPSU ONE sign-in: per-system secrets for signed launches, keyed by system code (docs/07).
    // CPSU_SYSTEM_SSO_SECRETS="HRIS=<64 hex>,DOCTRACK=<64 hex>". Each system knows only its own.
    'system_sso_secrets' => collect(explode(',', (string) env('CPSU_SYSTEM_SSO_SECRETS', '')))
        ->map(fn (string $pair) => array_map('trim', explode('=', $pair, 2)))
        ->filter(fn (array $pair) => count($pair) === 2 && $pair[0] !== '' && strlen($pair[1]) >= 32) // shorter secrets are ignored: too easy to guess
        ->mapWithKeys(fn (array $pair) => [strtoupper($pair[0]) => $pair[1]])
        ->all(),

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
