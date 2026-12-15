# 08 – Implementation Summary

Part of the [UX/UI audit](01-ux-audit-report.md). Changes made on 14 December 2026. Frontend only: no controllers, routes, models, migrations, permissions or packages were changed. Every page receives the same Inertia props as before.

## Changes

### P1

| ID   | Change                                                                                                                                | Files                                                                                                                               |
| ---- | ------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------- |
| P1-1 | Sidebar phone breakpoint `max-width: 768px` → `767px`, matching the bottom bar's `md` breakpoint. iPad portrait now shows the sidebar | `components/ui/sidebar/SidebarProvider.vue`                                                                                         |
| P1-2 | `Heading` renders `h1` (default) or `h2` (`small`). Removed the hidden `h1`s on the three settings pages, so "Settings" is their `h1` | `components/Heading.vue`, `pages/settings/Profile.vue`, `Appearance.vue`, `Security.vue`                                            |
| P1-3 | "Skip to main content" link; `<main>` gets `id="main-content"` and `tabindex="-1"`                                                    | `layouts/app/AppSidebarLayout.vue`                                                                                                  |
| P1-4 | Removed `tabindex` 1–5 on login; email auto-focus only when Google sign-in is off (`v-focus="!googleLogin"`)                          | `pages/auth/Login.vue`                                                                                                              |
| P1-5 | Success text `text-green-600` (3.30:1) → `text-primary`; copy-confirmation tick `text-green-500` → `text-primary`                     | `pages/auth/Login.vue`, `ForgotPassword.vue`, `VerifyEmail.vue`, `pages/settings/Profile.vue`, `components/TwoFactorSetupModal.vue` |
| P1-6 | `--input` light `#cfdbc9` → `#839580` (3.19:1), dark `#33463a` → `#627a65` (3.74:1)                                                   | `resources/css/app.css`                                                                                                             |
| P1-7 | `InputError` is a `<p role="alert">` rendered only with a message                                                                     | `components/InputError.vue`                                                                                                         |
| P1-8 | Theme switcher: tokens instead of neutral greys, `role="group"`, `aria-pressed`, `type="button"`, 40 px, focus ring                   | `components/AppearanceTabs.vue`                                                                                                     |
| P1-9 | Launcher labels: one line, ellipsis when too long, 11 px on phones; link padding removed so the label gets the full column            | `components/ServiceShortcut.vue`                                                                                                    |

### P2

| ID    | Change                                                                                                                                                          | Files                                                                                                                       |
| ----- | --------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------- |
| P2-1  | Dashboard category filter: `role="group"` + `aria-pressed` buttons instead of tabs without panels                                                               | `pages/Dashboard.vue`                                                                                                       |
| P2-2  | Phone header hidden when the page has a single breadcrumb (it only repeated the title)                                                                          | `layouts/app/AppSidebarLayout.vue`                                                                                          |
| P2-3  | Bottom-bar "Notifications" → "Updates"                                                                                                                          | `components/MobileBottomNav.vue`                                                                                            |
| P2-4  | "Log in" / "Log out" → "Sign in" / "Sign out"; login title "Sign in to CPSU ONE", description "Use your CPSU employee account.", placeholder `name@cpsu.edu.ph` | `pages/auth/Login.vue`, `ForgotPassword.vue`, `components/UserMenuContent.vue`, `layouts/settings/Layout.vue`               |
| P2-5  | Systems search `text-base` on phones (stops iOS zoom), `md:text-sm`                                                                                             | `pages/systems/Index.vue`                                                                                                   |
| P2-6  | Favourite button disabled while its request runs                                                                                                                | `components/ApplicationCard.vue`                                                                                            |
| P2-7  | Pagination links 40 px with focus ring                                                                                                                          | `components/Pager.vue`                                                                                                      |
| P2-8  | Admin "Manage" links and audit-log tabs: 40 px, focus ring; tabs get `aria-current`                                                                             | `pages/admin/systems/Index.vue`, `pages/admin/audit/Index.vue`                                                              |
| P2-9  | Deactivating a campus asks for confirmation (existing `ConfirmAction`); activating stays one click                                                              | `pages/admin/organization/Index.vue`                                                                                        |
| P2-10 | `Input` and the four admin native selects 36 → 40 px                                                                                                            | `components/ui/input/Input.vue`, `pages/admin/{users,systems,announcements}/Form.vue`, `pages/admin/organization/Index.vue` |
| P2-11 | "Your services" rows use the borderless card tint                                                                                                               | `pages/Dashboard.vue`                                                                                                       |

### P3

| ID   | Change                                                  | Files                 |
| ---- | ------------------------------------------------------- | --------------------- |
| P3-1 | Page-load progress bar `#4B5563` → CPSU green `#24442a` | `resources/js/app.ts` |

## Before and after

| Area                   | Before                                                        | After                                                    |
| ---------------------- | ------------------------------------------------------------- | -------------------------------------------------------- |
| iPad portrait (768 px) | No visible navigation                                         | Sidebar                                                  |
| Page structure         | No `h1` on 9 pages                                            | One `h1` per page                                        |
| Keyboard               | No skip link; login tab order jumped past Google sign-in      | Skip link first; natural tab order with Google first     |
| Form fields            | 1.44:1 borders, silent errors, 36 px                          | 3.19:1 borders, announced errors, 40 px                  |
| Phone dashboard        | "HRIS SNOWTICKETING More" ran together                        | Separate labels, ellipsis only for codes that cannot fit |
| Phone pages            | 64 px bar repeating the title                                 | Content starts with the title                            |
| Wording                | Log in / Sign in / Log out; "Notifications" for announcements | Sign in / Sign out; "Updates"                            |
| Admin safety           | One tap deactivated a campus                                  | Confirmation first                                       |
| Module average (01)    | 6.7 / 10                                                      | 7.3 / 10                                                 |
| Impeccable health      | 13 / 20                                                       | 15 / 20                                                  |

## Validation

| Check                                  | Result                                                                                                                                                                                                                                                                                                                                          |
| -------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `npx vp check --fix` on changed files  | Pass: formatted, no lint warnings in changed files                                                                                                                                                                                                                                                                                              |
| `npm run types:check` (vue-tsc)        | Pass                                                                                                                                                                                                                                                                                                                                            |
| `npm run build`                        | Pass                                                                                                                                                                                                                                                                                                                                            |
| `php artisan test`                     | **72 passed, 329 assertions**                                                                                                                                                                                                                                                                                                                   |
| `composer ci:check`                    | **Fails, on problems that were already there:** formatting in `resources/css/app.css` (the font-family comment, not the changed lines) and `skills-lock.json`; 13 PHPStan errors in `app/Integrations/CpsuNews.php` and `app/Providers/FortifyServiceProvider.php`. Because PHPStan fails first, the test step had to be run on its own (above) |
| `npx vp check resources/js`            | 0 errors, 1 warning, already there before (`useAdminNav.ts`, unused `_`)                                                                                                                                                                                                                                                                        |
| Browser, 360 px, employee              | Dashboard: no page overflow, labels inside their columns, skip link present, `<main id="main-content">`, bottom bar "Home · Favorites · Services · Updates · Account", filter buttons expose `aria-pressed`                                                                                                                                     |
| Browser, 360 px, Settings → Appearance | `h1` "Settings", no duplicate header bar, theme switcher on brand tokens                                                                                                                                                                                                                                                                        |
| Browser, 768 px, administrator         | Sidebar visible; Campuses & Offices has one `h1`; campus "Deactivate" opens the confirmation (cancelled, no data changed)                                                                                                                                                                                                                       |
| Browser, login                         | `h1` "Sign in to CPSU ONE", no positive `tabindex`, tab order seal → Google → passkey → email, button "Sign in"                                                                                                                                                                                                                                 |
| Console                                | No errors or warnings on the pages checked                                                                                                                                                                                                                                                                                                      |

### How the app was run for testing

`.env` sends localhost to `https://local.cpsu.edu.ph` (`CPSU_LOCAL_URL`, docs/07), whose local certificate the automated browser does not trust. Testing used a separate `php artisan serve --port=8010` started with `CPSU_LOCAL_URL=` and `APP_URL=http://127.0.0.1:8010` set only for that process. No configuration file was changed, and the server was stopped afterwards.

## Round 2: remaining P2 fixes

Request: use "Services" everywhere and fix the remaining P2 issues. Decision made by analogy: the announcements page is **Updates** everywhere.

| ID    | Change                                                                                                                                             | Files                                                                                                             |
| ----- | -------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------- |
| P2-12 | `InputError` `for` prop sets `aria-invalid` / `aria-describedby`; added to every field with an id                                                  | `InputError.vue`, admin forms, auth pages, settings, 2FA and passkey components                                   |
| P2-13 | `gold-strong` token for the filled favourite star                                                                                                  | `app.css`, `ApplicationCard.vue`                                                                                  |
| P2-14 | "Services" in sidebar, page title, breadcrumbs, viewer back label, dashboard "More"; dev seeder text                                               | `AppSidebar.vue`, `systems/Index.vue`, `systems/View.vue`, `Dashboard.vue`, `DevelopmentSeeder.php`               |
| P2-15 | "Updates" in sidebar, page title, breadcrumbs, back link, dashboard section; list width `max-w-3xl`                                                | `AppSidebar.vue`, `announcements/Index.vue`, `announcements/Show.vue`, `Dashboard.vue`                            |
| P2-16 | Secondary columns hidden below `md` in System directory and Audit logs                                                                             | `admin/systems/Index.vue`, `admin/audit/Index.vue`                                                                |
| P2-17 | Integration method labels ("Secure link", "CPSU ONE sign-in") from `UniversitySystem::INTEGRATION_METHODS`                                         | `Admin/SystemController.php` (one extra prop), `admin/systems/Index.vue`                                          |
| P2-18 | " (required)" after required labels via `data-mark-required`                                                                                       | `app.css`, four admin forms                                                                                       |
| P2-19 | Admin list pages `mx-auto max-w-6xl`, panels `rounded-2xl`                                                                                         | admin `Index.vue` pages                                                                                           |
| P2-20 | Button default height 40 px                                                                                                                        | `ui/button/index.ts`                                                                                              |
| P2-21 | Profile names the support contact from `CPSU_SUPPORT_CONTACT` (falls back to "your CPSU ONE administrator")                                        | `config/cpsu.php`, `.env.example`, `Settings/ProfileController.php`, `settings/Profile.vue`                       |
| P2-22 | Help page at `/help` rendering docs/18 (Part B only for administrators; HTML stripped, unsafe links off); linked in sidebar and phone Account page | `HelpController.php`, `routes/web.php`, `help/Index.vue`, `AppSidebar.vue`, `settings/Layout.vue`, docs/18 Part A |
| P2-23 | "All services" tile removed; tiles 2-up; news banner `lg:aspect-[4/1]`                                                                             | `Dashboard.vue`, `NewsCarousel.vue`, docs/20                                                                      |
| P2-24 | Viewer tabs: roving tabindex, arrows, Home, End                                                                                                    | `systems/View.vue`                                                                                                |

Docs updated for the new names: 09 (terms), 14 (UAT U2), 18 (user guide), 20 (dashboard).

### Round 2 validation

- `npx vp check --fix` on changed files: pass. `npm run types:check`: pass. `npm run build`: pass.
- `php artisan test`: 75 passed (3 new in `tests/Feature/HelpPageTest.php`: guest redirect, employee sees Part A only, administrator sees both).
- Browser (separate server on port 8010, admin demo account): Help renders Parts A and B with one `h1`; sidebar reads Dashboard, Services, Updates, My Profile, Help; System directory fits at 360 px; Audit logs have 35 px of contained scroll at 360 px; an empty "Add campus" submit shows " (required)" on all five labels and sets `aria-invalid` / `aria-describedby`; phone Account page has a 44 px Help link; Profile shows the fallback contact; dashboard shows two tiles side by side; no console errors.

## Round 3: P3 and CI

| Item             | Change                                                                                                                                                                                                                                                                                                        |
| ---------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| P3-2             | Deleted the unused starter-kit files `AppHeader.vue`, `AppHeaderLayout.vue`, `AuthSplitLayout.vue`, `AuthCardLayout.vue`, `NavFooter.vue` (nothing imported them). docs/04 and docs/17 (L13) updated                                                                                                          |
| P3-3             | Inactive carousel dots use the `input` token: 3.2:1 on white, 3.7:1 in dark mode (was 1.58:1)                                                                                                                                                                                                                 |
| P3-4             | New `components/NativeSelect.vue` replaces the class string copied into four admin pages (11 selects). Text is 16 px on phones so iOS does not zoom on focus; disabled state added                                                                                                                            |
| CI: formatting   | `skills-lock.json` is written by the skills installer, so it is excluded from formatting (like `composer.json`) in `vite.config.ts`. `app.css` was formatted in round 2                                                                                                                                       |
| CI: lint         | `useAdminNav.ts`: dropped the `.map` that only removed the `permission` key (unused `_`); nothing spreads nav items onto elements                                                                                                                                                                             |
| CI: PHPStan (13) | `CpsuNews`: `Cache::remember` with a TTL closure (same 1 h / 5 min behaviour) so the cached value keeps its type; DOM lookups go through a `first()` helper that returns a `DOMElement` or null and handles a failed query. `FortifyServiceProvider::demoAccounts()` returns `array_values(...)`, a real list |

Validation: `composer ci:check` passes (format, lint with warnings denied, vue-tsc, Pint, PHPStan 0 errors, 75 tests). Browser: the New employee form's four selects keep their values, "None" (null) is selected, picking a campus fills the office list, selects are 40 px.

## Not verified

- Real screen readers, real devices, 200 % zoom (see 04 and 05).
- Dark theme was checked by contrast calculation, not by screenshots.
- Round 2: Help as a plain employee (covered by the feature test only), viewer arrow keys (only one tab was open), dark theme of `gold-strong`.
- Pages not opened in the browser after the change: Security, announcements admin, users form, ResetPassword, ConfirmPassword, TwoFactorChallenge, the in-app viewer. They share the changed components and passed the type check and build.

## Remaining issues

See [07 Improvement roadmap](07-improvement-roadmap.md). All P2 findings are fixed. What is left: the screen-reader pass and setting `CPSU_SUPPORT_CONTACT`. P3 items and CI are fixed.
