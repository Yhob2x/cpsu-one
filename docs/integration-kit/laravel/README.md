# CPSU ONE kit for other systems (Laravel)

Copy these files into a system such as HRIS (`https://hris.cpsu.edu.ph`) so employees who open it from CPSU ONE are:

1. **shown inside CPSU ONE's in-app tabs** (Part A, required, no secret), and
2. optionally **signed in automatically**, with no login form (Part B, no secret either: CPSU ONE signs each link with its private key and the system checks it with CPSU ONE's public key).

For an AI agent working in the other system, `../CPSU-ONE-SSO-PREREQUISITE.md` and `../CPSU-ONE-SSO-PROMPTS.md` turn this into prompts to paste. The paths in this folder match the paths in the system.

| File                                            | Part | What it does                                                                                     |
| ----------------------------------------------- | ---- | ------------------------------------------------------------------------------------------------ |
| `app/Http/Middleware/AllowCpsuOneFrame.php`     | A    | Lets CPSU ONE, and no other site, show the system in a frame                                     |
| `app/Http/Controllers/CpsuOneSsoController.php` | B    | Checks CPSU ONE's signed link (valid 60 s, usable once, for this system only) and logs in        |
| `app/Http/Middleware/ForwardCpsuOneLogin.php`   | B    | Sends any page opened with a sign-in link (e.g. `/login?email=…&cpsu_sig=…`) to the controller   |
| `routes/cpsu-one.php`                           | B    | The `cpsu-one-sso` route: `GET /sso/cpsu-one`                                                    |
| `tests/Feature/CpsuOneSsoTest.php`              | B    | Tests: sign-in, replay, tampering, expiry, other system, unknown email, forwarding, frame header |

## Part A: in-app (every system)

1. Copy `app/Http/Middleware/AllowCpsuOneFrame.php`.
2. Register it. Laravel 11+ in `bootstrap/app.php`, inside `->withMiddleware(...)`: `$middleware->web(append: [\App\Http\Middleware\AllowCpsuOneFrame::class]);`. Laravel 10 or older: add it at the end of the `'web'` array in `app/Http/Kernel.php`.
3. In `config/services.php`: `'cpsu_one' => ['frame_ancestors' => env('CPSU_ONE_FRAME_ANCESTORS')],`
4. In `.env`: `CPSU_ONE_FRAME_ANCESTORS="https://one.cpsu.edu.ph"` (add `https://local.cpsu.edu.ph` for a developer PC). Leave `SESSION_SAME_SITE` at `lax`: CPSU ONE and the systems share `cpsu.edu.ph`, so the login cookie works inside the frame.
5. `php artisan config:clear`, then in CPSU ONE set the system's **Integration method** to **CPSU ONE sign-in**.

If the web server (Apache, Nginx) adds its own `X-Frame-Options` header, remove it there; Laravel cannot.

## Part B: one-click sign-in (optional)

1. Copy the other four files.
2. At the end of `routes/web.php`: `require __DIR__.'/cpsu-one.php';`
3. Register `\App\Http\Middleware\ForwardCpsuOneLogin::class` next to `AllowCpsuOneFrame`.
4. Extend the config entry:

```php
'cpsu_one' => [
    'url' => env('CPSU_ONE_URL', 'https://one.cpsu.edu.ph'),
    'code' => env('CPSU_ONE_SYSTEM_CODE'),
    'public_key' => env('CPSU_ONE_PUBLIC_KEY'), // optional override; normally empty
    'frame_ancestors' => env('CPSU_ONE_FRAME_ANCESTORS'),
],
```

5. In the system's `.env`, set only its code (as shown in CPSU ONE, Admin → System Directory):

```dotenv
CPSU_ONE_SYSTEM_CODE=HRIS
```

The public key is fetched from `https://one.cpsu.edu.ph/sso/public-key.pem` and cached; if CPSU ONE is briefly down, the last good key keeps working, and a replaced key reaches the system within 10 minutes. Set `CPSU_ONE_PUBLIC_KEY` (copied from the admin page) only for local testing or a server with no outbound HTTPS. The controller needs `guzzlehttp/guzzle`, which new Laravel apps include.

6. `php artisan config:clear` and `php artisan test --filter=CpsuOneSsoTest`.

CPSU ONE needs its key once: `php artisan cpsu:sso-keys` on the CPSU ONE server. A system that still has a shared secret in CPSU ONE is sent the older `sso_token` links instead; click **Remove secret** on its page in Admin > System Directory once the system runs this kit.

## When one-click fails

The controller logs the reason (`cpsu-one-sso.rejected` in `storage/logs/laravel.log`) and reports it to CPSU ONE, which shows it with an explanation and the fix under **One-click sign-in problems** on the system's page in Admin > System Directory. The report holds only the system code, the reason and a hash of the signature. It is sent to `CPSU_ONE_URL`, so failures while testing against a CPSU ONE on a developer PC are logged here only.

## DocTrack (already has `/sso/konekta`)

DocTrack's sign-in already works with CPSU ONE. It needs Part A only.

## Security notes

- The public key is not a secret: it can only check links, not make them. Only CPSU ONE's private key (on the CPSU ONE server, never copied) can sign.
- Each link names its system (`aud`), so a link for one system cannot be used on another.
- Links expire after 60 seconds and work once. The system's clock must be correct (NTP), and its cache must be shared if several servers run it.
- Only existing accounts are signed in; no account is created.
- `frame_ancestors` limits which sites may frame the system, which blocks clickjacking. Remove `local.cpsu.edu.ph` in production if no developer needs it.
- CSRF protection is unchanged.
