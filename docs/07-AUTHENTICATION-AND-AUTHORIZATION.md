# 07 – Authentication and Authorization

## Purpose

Explains how employees prove who they are (authentication) and what they are then allowed to do (authorization) in CPSU ONE, and how access to other university systems relates to both.

## Scope

- **Covered:**
    - local sign-in
    - account provisioning and status
    - password setup
    - two-factor authentication and passkeys
    - the session
    - permissions and gates
    - system launch authorization
- **Not covered:** signing in to the other CPSU systems, which keep their own Google login (see "Google Workspace sign-in").

## Requirements served

FR-01 to FR-07 and FR-20 to FR-23 (doc 02).

## Three separate concerns

| Concern                      | Question                                | Where it is decided                                                |
| ---------------------------- | --------------------------------------- | ------------------------------------------------------------------ |
| Registration                 | Is this system listed in the directory? | `systems` row (admin)                                              |
| Authorization                | May this employee see and launch it?    | `access_type`, `system_access`, `UniversitySystemPolicy`           |
| Authentication to the target | Who is the employee inside that system? | The target system's own login. CPSU ONE does not pass credentials. |

Being listed does not imply authorization. Being authorized in CPSU ONE does not create an account in the target system.

## Account provisioning

1. An administrator with `users.manage` creates the account (`Admin\UserController@store`): name, email, employee number, campus, office, category and roles.
2. The account gets a random password that nobody knows. `Password::sendResetLink()` emails the employee a link to set their own password.
3. Public registration is disabled: `Features::registration()` is removed from `config/fortify.php`, and the register page and the `CreateNewUser` action were deleted.
4. If `CPSU_EMAIL_DOMAIN` is set, only addresses on that domain can be provisioned. The domain check is a data-quality rule, **not** proof of identity: identity is established by the administrator who provisions the account.
5. Employee numbers are identifiers only. They are never accepted as passwords.

## Sign-in flow

```mermaid
sequenceDiagram
    actor E as Employee
    participant L as /login (Fortify)
    participant RL as Rate limiter
    participant A as authenticateUsing()
    participant DB as users
    participant LOG as login_logs
    E->>L: email + password
    L->>RL: 5 attempts / minute per email+IP
    alt limit exceeded
        RL-->>E: 429 "Too many attempts"
    end
    L->>A: credentials
    A->>A: CPSU_LOCAL_LOGIN enabled?
    A->>DB: find by lower-cased email
    A->>A: status = active AND Hash::check
    alt valid
        A-->>L: user
        L->>LOG: event=login (Login listener), set last_login_at
        opt 2FA enabled
            L-->>E: /two-factor-challenge
        end
        L-->>E: redirect /dashboard
    else invalid / inactive / disabled
        A-->>L: null
        L->>LOG: event=failed, email only (no password)
        L-->>E: generic "credentials do not match"
    end
```

The same generic error is shown for an unknown email, a wrong password and an inactive account, so the login form cannot be used to discover accounts.

## Account status and sessions

- `users.status` is either `active` or `inactive`.
- The `EnsureAccountIsActive` middleware runs on every web request. When an inactive user still has a session, it signs them out, invalidates the session and redirects to the login page. A deactivation therefore takes effect on the employee's next request.
- Sessions use Laravel's database driver. In production, enable `SESSION_ENCRYPT=true` and `SESSION_SECURE_COOKIE=true` (doc 13).
- Employees can turn on TOTP two-factor authentication and register passkeys under **Settings → Security** (starter kit, Fortify).

## Authorization

### Permissions and gates

- Permissions are slugs, for example `systems.manage`, granted to roles. Users get them through `user_roles`.
- `AppServiceProvider::configureAuthorization()` registers a `Gate::before` callback:
    - super administrators pass every check;
    - for any ability containing a dot, the result is `$user->hasPermission($ability)`.
- Routes use the plain Laravel middleware, for example `->middleware('can:systems.manage')`.
- `HandleInertiaRequests` shares `auth.permissions` with the frontend (`['*']` for super administrators). The frontend uses it **only to hide navigation**. Every route still enforces the permission on the server.
- The permission list is cached for the length of one request (`User::permissionSlugs()`).

### Escalation guard

`UserRequest::after()` rejects these, and each rejection is covered by tests:

- non-super-admins editing a super administrator;
- assigning a role whose permissions the actor does not hold;
- assigning the `super-admin` role (only a super administrator can);
- deactivating one's own account.

### System launch

```mermaid
flowchart TD
    A[Employee clicks Open on a system card] --> B[GET /systems/id/launch]
    B --> C{Signed in, verified, active?}
    C -- no --> L[Login page]
    C -- yes --> D{"UniversitySystemPolicy::launch<br/>visible AND status = active AND<br/>(all_employees OR system_access row OR super-admin)"}
    D -- no --> X[403 Forbidden]
    D -- yes --> E[Upsert user_recent_systems]
    E --> F["Audit: system.launched"]
    F --> G[302 redirect to the system's URL]
    G --> H[Target system's own sign-in]
```

Systems under maintenance stay visible with a badge, but the policy blocks launching them.

## Google Workspace sign-in

All CPSU systems sign employees in with Google using their institutional email, so CPSU ONE does too (`GoogleLoginController`, Laravel Socialite).

1. **Sign in with your CPSU Google account** sends the employee to Google, limited to the institutional domain (`hd`).
2. On return, CPSU ONE accepts only a Google-verified email on `CPSU_EMAIL_DOMAIN`.
3. It then asks HRIS whether that email may sign in (`HrisEmployeeCheck`, `POST /v1/employees/check-email`, reference in `docs/cpsu-hris-data.md`). Anything but `"allowed": true` is refused with the reason (not registered, suspended, or on more than one HRIS record). If HRIS is down, slow or returns an error, the sign-in is refused too: no one gets in unchecked.
4. The allowed employee must still have an **active, pre-provisioned** account, found by `users.hris_employee_id` (the HRIS employee id), or by email the first time, which then stores the id. An email already linked to a different HRIS id is refused and logged. Name and email are refreshed from HRIS; roles are not touched. No account is created from a Google sign-in.
5. The `Login` event writes `login_logs` and `last_login_at`, the same as for password sign-in.

**How the other systems skip their login:** CPSU ONE passes nothing to them. Signing in to CPSU ONE leaves a Google session in the browser, so when an employee opens a system from the directory, that system's own Google login finds it. A system that sends visitors straight to Google signs them in with no prompt. A system with a "Sign in with Google" button needs one click, with no password. Removing that click needs a change in the system itself, which is out of scope.

Setup: `CPSU_SSO_ENABLED=true`, `CPSU_EMAIL_DOMAIN`, `CPSU_SSO_CLIENT_ID` and `CPSU_SSO_CLIENT_SECRET` from a Google Cloud OAuth client (type Web application, internal to the Workspace), with authorized redirect URI `<APP_URL>/auth/google/callback`. HRIS: `HRIS_API_URL` (e.g. `https://hris.cpsu.edu.ph/api`) and `HRIS_V1_API_TOKEN` from the HRIS administrator, in `.env` only; the token expires a year after it is issued. Without them every Google sign-in is refused. Run `php artisan config:clear` after changing them. Password login does not check HRIS and stays available as long as `CPSU_LOCAL_LOGIN=true`, for administrators and accounts outside HRIS.

**Two-factor authentication:** a Google sign-in does not ask for CPSU ONE's own 2FA code. Google's 2-Step Verification for the Workspace covers it.

## CPSU ONE sign-in into other systems

For a system whose **Integration method** is "CPSU ONE sign-in" and whose secret is set, **Open** sends the employee to:

```
<system url>?email=<lowercased email>&timestamp=<unix seconds>&sso_token=<hex HMAC-SHA256 of "email|timestamp" with that system's secret>
```

- `UniversitySystem::launchUrl()` builds it, after the usual access check and audit entry. The audit records `signed: true`, never the token.
- Secrets live only in the database, encrypted, managed in Admin > System Directory (Generate replaces the old one, Remove deletes it). Older `CPSU_SYSTEM_SSO_SECRETS="HRIS=<64 hex>,DOCTRACK=<64 hex>"` entries in `.env` are copied in once by a migration and then no longer read. Secrets under 32 characters are ignored. Each system gets **only its own** secret, so one system cannot forge a login to another.
- With no secret, the plain URL is used and the system shows its own (Google) login.
- **They open inside CPSU ONE**, in the in-app tab viewer (`/systems/{id}/view`, a frame loading the launch route), so the PWA never leaves CPSU ONE's URL. The system stays logged in inside the frame only when CPSU ONE runs on a `cpsu.edu.ph` address over HTTPS: the systems' login cookie is `SameSite=Lax`, so the browser drops it in a frame under any other site (for example `localhost`, where the system shows its own login form; use "Open in new tab" there). Google-login systems always open in a new tab.
- **Testing on a PC:** run CPSU ONE as `https://local.cpsu.edu.ph` so the in-app login works locally. XAMPP Apache (`conf/extra/httpd-local-cpsu.conf`, self-signed certificate in `conf/local-cpsu/`, `mod_proxy_http` enabled, included at the end of `httpd.conf`) forwards it to `php artisan serve` on port 8000; the hosts file maps `127.0.0.1 local.cpsu.edu.ph`; `bootstrap/app.php` trusts the proxy at `127.0.0.1`. With `CPSU_LOCAL_URL=https://local.cpsu.edu.ph` in the local `.env`, opening `localhost:8000` redirects there automatically (`RedirectToLocalHttps`, local environment only). Add `https://local.cpsu.edu.ph/auth/google/callback` to the Google OAuth client for Google sign-in there.

### What the receiving system adds

**Live DocTrack (`https://is.cpsu.edu.ph/doctrack/public/login`)** already has a receiver, added for KonekTa: its login page forwards signed links to `/sso/konekta`, which checks this same HMAC with KonekTa's `KONEKTA_SSO_SECRET`. CPSU ONE therefore keeps that value as DocTrack's secret (moved from `CPSU_SYSTEM_SSO_SECRETS` into the database), and DocTrack needs no change. The code below is for systems that have no receiver yet.

The code to copy into a system, with install steps for Laravel 10 and 11+, its own tests, and the cookie and frame settings that keep the system logged in inside CPSU ONE's in-app tabs, is in [`docs/integration-kit/laravel/`](integration-kit/laravel/README.md). The kit's route is `GET /sso/cpsu-one` (named `cpsu-one-sso`). The system's `.env` holds its secret as `CPSU_ONE_SSO_SECRET`. Links expire after 60 seconds and work once, so the system's clock must be correct (NTP).

## Known gaps

- `CPSU_LOCAL_LOGIN=false` disables password login only. Passkey sign-in (a Fortify feature) is not switched off by this flag.
- An inactive user who signs in with a passkey is signed out by `EnsureAccountIsActive` on their next request, not at sign-in itself.
- Role scope (`user_roles.campus_id`, `office_id`) is stored but not enforced. An office administrator can currently publish announcements to any audience.

## Dependencies

Laravel Fortify, Laravel Socialite (Google), Laravel's Gate, the database session driver, and a mail relay for password setup and reset links.

## Pending decisions

The IdP and protocol, the employee identity claim, the institutional email domain, whether 2FA is mandatory for administrators, and the session lifetime policy.
