# 03 – System Architecture

## Purpose

Describes how CPSU ONE is built: the layers, the request flow, the module boundaries and the architectural decisions behind them.

## Scope

Covers the application architecture. Hosting is in doc 13 and integrations are in doc 11.

## Architecture style

CPSU ONE is a **modular monolith**:

- one Laravel application and one MySQL database (`cpsu_one`)
- one deployable unit
- no microservices.

The frontend is a Vue 3 single-page experience delivered through **Inertia**:

- Laravel controllers return page components with props.
- There is no separate public JSON API, so there is no token management in the browser.

```mermaid
flowchart LR
    subgraph Client["Employee device"]
        B["Browser / installed PWA<br/>Vue 3 + Inertia"]
        SW["Service worker<br/>(static assets + offline page only)"]
    end
    subgraph Server["CPSU ONE server"]
        N["Nginx (TLS)"]
        P["PHP 8.3-FPM<br/>Laravel 13"]
        subgraph App["Laravel modules"]
            A1[Auth & Accounts]
            A2[Organization]
            A3[RBAC]
            A4[Systems Directory]
            A5[Announcements]
            A6[Audit]
        end
        DB[("MySQL<br/>cpsu_one")]
        Q["Queue worker<br/>(Supervisor)"]
    end
    subgraph Existing["Existing university systems (not modified)"]
        H[HRIS]
        C[CISS]
        PR[Procurement]
        D[DocTrack]
        S[Supply Inventory]
    end
    IdP["Institutional IdP<br/>(pending)"]
    M["Mail relay<br/>(pending)"]

    B <--> SW
    B -- HTTPS --> N --> P --> App --> DB
    P --> Q --> M
    B -. "launch = 302 redirect" .-> Existing
    P -. "future: approved APIs only" .-> Existing
    P -. "future: OIDC / SAML" .-> IdP
```

Dotted lines are not implemented. Today the only link to existing systems is a redirect that the employee's browser follows after CPSU ONE has authorized and logged the launch.

## Request flow

```mermaid
sequenceDiagram
    participant E as Employee browser
    participant MW as Middleware
    participant C as Controller
    participant G as Gate / Policy
    participant DB as MySQL
    E->>MW: GET /systems (Inertia request)
    MW->>MW: auth, verified, EnsureAccountIsActive
    MW->>C: SystemDirectoryController@index
    C->>DB: UniversitySystem::accessibleBy(user)
    C-->>E: Inertia page "systems/Index" + cards (no URLs)
    E->>MW: GET /systems/5/launch
    MW->>C: launch()
    C->>G: authorize('launch', system)
    G-->>C: allowed (active, visible, all-employees or assigned)
    C->>DB: upsert user_recent_systems, insert activity_logs
    C-->>E: 302 redirect to the system's own URL
```

## Module boundaries

| Module            | Responsibility                                         | Main code                                                                                           |
| ----------------- | ------------------------------------------------------ | --------------------------------------------------------------------------------------------------- |
| Auth & Accounts   | Sign-in, account status, password setup, 2FA, passkeys | Fortify, `FortifyServiceProvider`, `EnsureAccountIsActive`, `Admin\UserController`                  |
| Organization      | Campuses, offices, employee profiles                   | `Campus`, `Office`, `EmployeeProfile`, `Admin\OrganizationController`                               |
| RBAC              | Roles, permissions, gates                              | `Role`, `Permission`, `User::hasPermission`, `AppServiceProvider::configureAuthorization`           |
| Systems Directory | Registry, access, launch, favorites, recents           | `UniversitySystem`, `SystemDirectoryController`, `Admin\SystemController`, `UniversitySystemPolicy` |
| Announcements     | Authoring, targeting, read receipts                    | `Announcement`, `AnnouncementController`, `Admin\AnnouncementController`                            |
| Audit             | Activity and sign-in logs                              | `App\Support\Audit`, `ActivityLog`, `LoginLog`, `Admin\AuditLogController`                          |

Modules communicate through Eloquent relations and the `Audit::log()` helper. No module reaches into another module's controller.

## Architectural decisions

| #    | Decision                                                                                                                                              | Reason                                                                                                                                                                                     |
| ---- | ----------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| AD-1 | Laravel's standard folders (`app/Models`, `app/Http/Controllers/Admin`, …), with modules grouped by naming, rather than a custom `app/Modules` loader | Keeps the starter kit's tooling (Wayfinder, Fortify, tests) working unchanged. Six small modules do not justify a module loader. Revisit if modules grow past roughly 10 controllers each. |
| AD-2 | Inertia instead of a separate REST API plus SPA                                                                                                       | Session authentication with CSRF protection and no tokens in browser storage. One codebase for authorization.                                                                              |
| AD-3 | A custom RBAC with four tables instead of a package                                                                                                   | The requirement includes campus and office scoping, which is easier to model directly. The tables are small and fully tested.                                                              |
| AD-4 | `Gate::before` maps permission slugs to abilities                                                                                                     | Routes use the plain Laravel `can:permission.slug` middleware. Super administrators pass every check in one place.                                                                         |
| AD-5 | Launch through a server redirect, never a direct link                                                                                                 | Authorization happens at the moment of use, launches are logged, and URLs are not in directory payloads.                                                                                   |
| AD-6 | Activity logs have no foreign keys                                                                                                                    | Deleting a user or record must not delete or block its audit history.                                                                                                                      |
| AD-7 | The service worker caches only build assets and icons                                                                                                 | Authenticated pages and Inertia JSON may contain personal data and must never be cached (doc 10).                                                                                          |

## Dependencies

PHP 8.3+, Laravel 13, Fortify, Inertia 3, Vue 3, Tailwind 4, Wayfinder, MySQL 8 or MariaDB 10.11+.

## Pending decisions

- The IdP and protocol (AD for SSO).
- Whether a queue worker is needed at go-live. Mail can be sent synchronously at first; see doc 13.
