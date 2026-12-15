# CPSU ONE kit for other systems (Laravel)

Copy these files into a system such as HRIS (`https://hris.cpsu.edu.ph`) so employees who open it from CPSU ONE are:

1. **signed in automatically** (no login form), and
2. **shown inside CPSU ONE's in-app tabs**, logged in, without leaving CPSU ONE's URL (the PWA).

The paths in this folder match the paths in the system. How it works: docs/07, "CPSU ONE sign-in into other systems".

| File                                            | What it does                                                                                     |
| ----------------------------------------------- | ------------------------------------------------------------------------------------------------ |
| `app/Http/Controllers/CpsuOneSsoController.php` | Checks CPSU ONE's signed link (valid 60 s, usable once) and logs the employee in                 |
| `app/Http/Middleware/ForwardCpsuOneLogin.php`   | Sends any page opened with a sign-in token (e.g. `/login?email=…&sso_token=…`) to the controller |
| `app/Http/Middleware/AllowCpsuOneFrame.php`     | Lets CPSU ONE, and no other site, show the system in a frame                                     |
| `routes/cpsu-one.php`                           | The `cpsu-one-sso` route: `GET /sso/cpsu-one`                                                    |
| `tests/Feature/CpsuOneSsoTest.php`              | Tests: sign-in, replay, wrong secret, expiry, unknown email, forwarding, frame header            |

## A. New system (no receiver yet), e.g. HRIS

**1. Copy the files** above into the system.

**2. Route.** At the end of `routes/web.php`:

```php
require __DIR__.'/cpsu-one.php';
```

**3. Middleware.** Laravel 11+ in `bootstrap/app.php`, inside `->withMiddleware(function (Middleware $middleware) {`:

```php
$middleware->web(append: [
    \App\Http\Middleware\ForwardCpsuOneLogin::class,
    \App\Http\Middleware\AllowCpsuOneFrame::class,
]);
```

Laravel 10 or older: add both classes at the end of the `'web'` array in `app/Http/Kernel.php`.

**4. Config.** In `config/services.php`, inside the returned array:

```php
'cpsu_one' => [
    'secret' => env('CPSU_ONE_SSO_SECRET'),
    'frame_ancestors' => env('CPSU_ONE_FRAME_ANCESTORS'),
],
```

**5. `.env`** of the system:

```dotenv
# Same value as this system's entry in CPSU ONE's CPSU_SYSTEM_SSO_SECRETS (e.g. HRIS=...). Make it with: openssl rand -hex 32
CPSU_ONE_SSO_SECRET=
# Sites allowed to show this system in a frame (space-separated): CPSU ONE's address, plus a developer PC if needed
CPSU_ONE_FRAME_ANCESTORS="https://one.cpsu.edu.ph https://local.cpsu.edu.ph http://localhost:8000"
# Keep the login cookie inside CPSU ONE's frame (requires HTTPS)
SESSION_SAME_SITE=none
SESSION_SECURE_COOKIE=true
```

**6. Apply and test:**

```bash
php artisan config:clear
php artisan test --filter=CpsuOneSsoTest
```

**7. In CPSU ONE:**

- Add the same secret to `CPSU_SYSTEM_SSO_SECRETS`, e.g. `HRIS=<secret>,DOCTRACK=<secret>`.
- In Admin → System Directory, set the system's **Integration method** to **CPSU ONE sign-in**.

## B. DocTrack (already has `/sso/konekta`)

DocTrack's sign-in already works with CPSU ONE. It only needs the in-app part (steps A3 to A5, **without** `ForwardCpsuOneLogin`, the controller, the route or `CPSU_ONE_SSO_SECRET`):

1. Copy `app/Http/Middleware/AllowCpsuOneFrame.php`.
2. Register only `AllowCpsuOneFrame` (step A3).
3. In `config/services.php`, add `'cpsu_one' => ['frame_ancestors' => env('CPSU_ONE_FRAME_ANCESTORS')],`. If a `cpsu_one` entry is already there, add the key to it.
4. In `.env`, add `CPSU_ONE_FRAME_ANCESTORS`, `SESSION_SAME_SITE=none` and `SESSION_SECURE_COOKIE=true` (step A5), then run `php artisan config:clear`.

## Why the two cookie lines matter

A system's login cookie defaults to `SameSite=Lax`, which browsers drop inside a frame on another site. With that default, the frame stays on the system's login form, or shows a blank page after the sign-in redirect. `SameSite=None; Secure` keeps the cookie inside CPSU ONE's frame on any address, including a developer's `localhost`.

Safari, and browsers set to block third-party cookies, still drop it when CPSU ONE is not on a `cpsu.edu.ph` address. CPSU ONE's **Open in new tab** button always works.

## Security notes

- The secret stays in `.env` only. Give each system its own secret, never another system's.
- Links expire after 60 seconds and work once. The system's clock must be correct (NTP).
- Only existing accounts are signed in; no account is created.
- `frame_ancestors` limits which sites may frame the system, which blocks clickjacking from other sites. Remove `localhost` and `local.cpsu.edu.ph` in production if no developer needs them.
- CSRF protection is unchanged: Laravel's CSRF token still guards every form.
