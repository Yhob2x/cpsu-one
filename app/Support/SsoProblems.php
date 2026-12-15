<?php

namespace App\Support;

/**
 * Why a one-click sign-in failed, in words an admin can act on. Systems with the integration kit report the
 * first six to POST /sso/report; CPSU ONE records the last one itself at launch.
 */
class SsoProblems
{
    /** @var array<string, array{title: string, explanation: string}> */
    public const REASONS = [
        'other_system' => [
            'title' => 'Wrong system code',
            'explanation' => "The link was made for a different system code. The code in Admin > System Directory must match CPSU_ONE_SYSTEM_CODE in the system's .env exactly.",
        ],
        'expired' => [
            'title' => 'Link expired',
            'explanation' => 'The link was more than 60 seconds old when the system checked it. Usually one of the two server clocks is wrong: turn on time sync (NTP) on both servers. It can also happen when the page took over a minute to load.',
        ],
        'no_key' => [
            'title' => 'System has no CPSU ONE key',
            'explanation' => "The system could not get CPSU ONE's public key: CPSU_ONE_PUBLIC_KEY in its .env is empty and it could not download /sso/public-key.pem from CPSU ONE. Paste the key from this page into its .env, or let its server reach CPSU ONE over HTTPS.",
        ],
        'bad_signature' => [
            'title' => 'Key does not match',
            'explanation' => "The signature did not match the public key the system has. Its CPSU_ONE_PUBLIC_KEY is old or wrong (for example a test server's key), or CPSU ONE's key was replaced. Copy the public key from this page into the system's .env, then run php artisan config:clear there.",
        ],
        'already_used' => [
            'title' => 'Link used twice',
            'explanation' => 'The same link was opened a second time, and each link works once. Opening the system again from CPSU ONE makes a new link. If this repeats, something is loading the link twice (a browser extension, a proxy or a page reload).',
        ],
        'no_account' => [
            'title' => 'No account in the system',
            'explanation' => "The link was valid, but the system has no active account with this employee's email. Create or activate the employee's account in that system, or check that its email is the same as in HRIS.",
        ],
        'cpsu_one_no_key' => [
            'title' => 'CPSU ONE has no signing key',
            'explanation' => 'CPSU ONE has no one-click key yet, so it opened the system without a sign-in link and the employee saw its login page. Run php artisan cpsu:sso-keys once on the CPSU ONE server.',
        ],
    ];

    /** @return list<string> Reasons a system may report (not the CPSU ONE-side one). */
    public static function reportable(): array
    {
        return array_keys(array_diff_key(self::REASONS, ['cpsu_one_no_key' => true]));
    }
}
