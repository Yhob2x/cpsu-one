# 04 – Application Structure

## Purpose

Shows where each part of CPSU ONE lives, so a developer can find, change and extend code in the right place.

## Scope

Covers the folders and files that CPSU ONE added or changed on top of the Laravel Vue starter kit. Starter-kit files that were left unchanged are mentioned only where relevant.

## Folder layout

```text
cpsu-one/
├── app/
│   ├── Actions/Fortify/            # password reset/update actions (starter kit; CreateNewUser removed)
│   ├── Concerns/                   # shared validation rule traits (starter kit)
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── DashboardController.php
│   │   │   ├── SystemDirectoryController.php   # index, launch, toggleFavorite
│   │   │   ├── AnnouncementController.php      # employee view + shared summary()
│   │   │   ├── Settings/                       # read-only profile, security (password, 2FA, passkeys)
│   │   │   └── Admin/                          # Users, Organization, Systems, Announcements, AuditLogs
│   │   ├── Middleware/
│   │   │   ├── EnsureAccountIsActive.php       # signs out deactivated accounts
│   │   │   └── HandleInertiaRequests.php       # shares auth.user + auth.permissions
│   │   └── Requests/Admin/                     # validation for every admin write
│   ├── Models/                     # Campus, Office, EmployeeProfile, Role, Permission, SystemCategory,
│   │                               # UniversitySystem, Announcement(+Target), ActivityLog, LoginLog, User
│   ├── Policies/UniversitySystemPolicy.php
│   ├── Providers/                  # AppServiceProvider (gates, login audit), FortifyServiceProvider
│   └── Support/Audit.php           # the single audit-writing helper
├── config/cpsu.php                 # CPSU-specific settings (email domain, local login, SSO placeholders)
├── database/
│   ├── migrations/2026_12_10_00000{1..6}_*.php
│   └── seeders/                    # RolesAndPermissionsSeeder (all envs), DevelopmentSeeder (local/testing only)
├── docs/                           # this documentation
├── public/
│   ├── manifest.webmanifest, sw.js, offline.html
│   ├── favicon.png, apple-touch-icon.png, icons/, brand/   # CPSU seal and icons generated from it (doc 09)
├── resources/
│   ├── css/app.css                 # Tailwind theme tokens (navy primary)
│   ├── js/
│   │   ├── app.ts                  # Inertia boot + production-only service worker registration
│   │   ├── components/             # ApplicationCard, AnnouncementCard, StatusBadge, EmptyState, Pager,
│   │   │                           # ConfirmAction, MobileBottomNav, AppSidebar, ui/ (reka-ui based)
│   │   ├── composables/usePermissions.ts
│   │   ├── layouts/                # AppSidebarLayout (+ mobile bottom nav), auth layouts
│   │   ├── pages/                  # Dashboard, systems/, announcements/, settings/, admin/*, auth/
│   │   └── types/cpsu.ts           # shared page prop types
│   └── views/app.blade.php         # HTML shell, manifest link, theme-color
├── routes/web.php                  # employee + admin routes
├── routes/settings.php             # profile (read-only), security
└── tests/Feature/                  # Admin/, Auth/, Settings/, SystemDirectory, AnnouncementVisibility
```

## Conventions

- **Routes:** employee routes sit at the top level (`/dashboard`, `/systems`, `/announcements`). Administration sits under `/admin/*`, with route names prefixed `admin.`, and each group is guarded by `can:<permission>`.
- **Controllers:** thin. Validation lives in Form Requests (`app/Http/Requests/Admin`). Authorization lives in route middleware or policies. Audit calls happen right after a successful write.
- **Pages:** the Inertia page name equals the path under `resources/js/pages`. For example, `Inertia::render('admin/systems/Form')` maps to `pages/admin/systems/Form.vue`.
- **Data to the browser:** controllers send explicit arrays, for example `UniversitySystem::toCard()`, not whole models, so internal columns such as the system URL are not leaked.
- **Naming:** the `systems` table is modelled by `UniversitySystem`, to avoid confusion with PHP and Laravel "system" terms.

## Procedure: adding a new module

1. Add a migration and models under `app/Models`.
2. If the module needs a new permission, add it to `RolesAndPermissionsSeeder`. The `Gate::before` mapping picks it up automatically.
3. Add controllers, putting admin screens under `Admin/`, and Form Requests for every write.
4. Register routes in `routes/web.php` behind `auth`, `verified` and `can:` middleware.
5. Add pages under `resources/js/pages/<module>`, and a navigation entry in `AppSidebar.vue` filtered by `usePermissions()`.
6. Call `Audit::log()` on every state change.
7. Add feature tests under `tests/Feature`, then update docs 02, 05, 06, 08 and 16.

## Dependencies

See `composer.json` and `package.json`. No dependencies were added beyond the starter kit.

## Pending decisions

- Whether to move to an `app/Modules/*` layout once modules grow (decision AD-1 in doc 03).
