# 01 – UX/UI Audit Report

Audit date: 14 December 2026. Scope: every page that exists in `resources/js/pages`, the shared layouts and components, rendered on a local server with the demo accounts (Sample Employee, Super Administrator).

Companion documents: [02 Visual design](02-visual-design-audit.md) · [03 Navigation and IA](03-navigation-and-information-architecture.md) · [04 Accessibility](04-accessibility-audit.md) · [05 Responsive](05-responsive-design-audit.md) · [06 Design system](06-design-system.md) · [07 Roadmap](07-improvement-roadmap.md) · [08 Implementation summary](08-implementation-summary.md)

## Method

1. Read the whole frontend: 6,030 lines of Vue in pages, layouts and components, plus `resources/css/app.css` and the shadcn-vue primitives in `components/ui`.
2. Read the design decisions already on record: [docs/09](../09-UI-UX-DESIGN-GUIDELINES.md), [docs/20](../20-CPSU-ONE-DASHBOARD-UI.md), [docs/17](../17-KNOWN-LIMITATIONS-AND-PENDING-DECISIONS.md).
3. Rendered the app in Chrome at 360, 390, 768, 1366 px, as an employee and as an administrator, and measured overflow, touch targets, heading structure and landmarks with scripts in the page.
4. Computed WCAG contrast ratios for every theme colour pair in use.
5. Ran the Impeccable detector over `resources/js` and `resources/css`, and used its audit dimensions (accessibility, performance, theming, responsive, implementation integrity) and its craft-floor checks.

## Decisions this audit respects

The brief suggested a navy-blue palette and Lucide icons. Both conflict with decisions already made and documented:

- **Colour.** docs/09 records that a navy palette (`#0B1F46` / `#145DA0`) was proposed and **not adopted**; the official CPSU forest green `#24442a` and gold `#f5c400` take precedence. This audit keeps green and gold. "Navy" in the brief maps to the `primary` token, "technology blue" has no counterpart (one accent is enough for a product UI), and "institutional gold" is the existing `gold` token.
- **Icons.** The project uses Phosphor (`@phosphor-icons/vue`) everywhere; the project UI skill forbids Lucide. Switching families would touch every page for no user benefit. Phosphor is kept and is consistent.
- **Dashboard order.** docs/20 states the dashboard follows the eGovPH section order on purpose. The audit records the cost of that order (see 03) but does not reorder it.

## What exists versus the module list in the brief

| #   | Module in the brief        | What exists                                                                                                  | Audited as             |
| --- | -------------------------- | ------------------------------------------------------------------------------------------------------------ | ---------------------- |
| 1   | Authentication and Login   | `auth/*` pages: Google sign-in, password, passkey, 2FA, reset                                                | Login and auth         |
| 2   | Employee Dashboard         | `Dashboard.vue`                                                                                              | Dashboard              |
| 3   | Employee Profile           | `settings/Profile.vue`, read-only                                                                            | Profile                |
| 4   | My Services / Launcher     | `systems/Index.vue` (directory) and `systems/View.vue` (in-app tab viewer)                                   | My Services            |
| 5   | HRIS Integration           | No CPSU ONE screen. HRIS is a registered system opened in the in-app viewer; `HrisSync` is a backend command | Covered by My Services |
| 6   | Faculty Information System | CISS is a registered system (link integration)                                                               | Covered by My Services |
| 7   | Procurement                | Registered system (link)                                                                                     | Covered by My Services |
| 8   | Document Tracking          | DOCTRACK opens in the in-app viewer                                                                          | Covered by My Services |
| 9   | Supply and Inventory       | Registered system (link)                                                                                     | Covered by My Services |
| 10  | Notifications              | **Not implemented** (docs/17 L8). Announcements exist                                                        | Announcements          |
| 11  | Account Settings           | `settings/Security.vue`, `settings/Appearance.vue`                                                           | Account settings       |
| 12  | Administrative Dashboard   | **Not implemented.** Admins get list pages, not a dashboard                                                  | n/a                    |
| 13  | User and Role Management   | `admin/users` (accounts and portal roles), plus systems, organization, announcements, audit logs             | Administration         |

Modules 5 to 9 have no UI of their own inside CPSU ONE: each is a card in the directory that opens the external system. Their UX is the launcher's UX, so they are not scored separately.

## Scores

Scale 1–10 per category; weights from the brief. "After" is after the fixes in [08](08-implementation-summary.md). Scores were not raised for work that was only planned.

| Module                           | Usability 20% | Visual 15% | Nav & IA 15% | A11y 15% | Responsive 15% | Interaction 10% | Consistency 10% | **Before** | **After** |
| -------------------------------- | ------------- | ---------- | ------------ | -------- | -------------- | --------------- | --------------- | ---------- | --------- |
| Login and auth                   | 7 → 8         | 8          | 8            | 5 → 7    | 8              | 7               | 6 → 8           | **7.1**    | **7.8**   |
| Dashboard                        | 7             | 7          | 7            | 6 → 7    | 6 → 8          | 7               | 6 → 7           | **6.6**    | **7.2**   |
| My Services (directory + viewer) | 8             | 8          | 7            | 6 → 8    | 7 → 8          | 7 → 8           | 8               | **7.3**    | **7.9**   |
| Announcements                    | 7             | 7          | 6 → 7        | 6 → 7    | 7 → 8          | 6 → 7           | 7               | **6.6**    | **7.2**   |
| Profile                          | 6             | 7          | 7            | 7        | 7 → 8          | 6               | 7               | **6.7**    | **6.9**   |
| Account settings                 | 7             | 6 → 7      | 7            | 5 → 7    | 7 → 8          | 7               | 5 → 7           | **6.4**    | **7.2**   |
| Administration                   | 7             | 7          | 7 → 8        | 5 → 7    | 5 → 6          | 6 → 7           | 6               | **6.2**    | **6.9**   |
| **Average**                      |               |            |              |          |                |                 |                 | **6.7**    | **7.3**   |

**After round 2 (all P2 fixes, see [08](08-implementation-summary.md#round-2-remaining-p2-fixes)):**

| Module                           | What changed                                                | **After P1** | **After P2** |
| -------------------------------- | ----------------------------------------------------------- | ------------ | ------------ |
| Login and auth                   | A11y 7 → 8 (errors linked to fields)                        | 7.8          | **7.9**      |
| Dashboard                        | Nav & IA 7 → 8, consistency 7 → 8 (one name, fewer repeats) | 7.2          | **7.4**      |
| My Services (directory + viewer) | Nav & IA 7 → 8 (one name; arrow keys in the viewer)         | 7.9          | **8.0**      |
| Announcements (now Updates)      | Nav & IA 7 → 8, consistency 7 → 8                           | 7.2          | **7.4**      |
| Profile                          | Usability 6 → 7 (who to contact), Nav & IA 7 → 8 (Help)     | 6.9          | **7.2**      |
| Account settings                 | Nav & IA 7 → 8 (Help on the phone Account page)             | 7.2          | **7.3**      |
| Administration                   | A11y 7 → 8, responsive 6 → 8, consistency 6 → 7             | 6.9          | **7.5**      |
| **Average**                      |                                                             | 7.3          | **7.5**      |

Single numbers mean no change. How to read the scores: 7 is "works well, with real gaps"; nothing here scores 9 or 10 because no module yet meets WCAG 2.2 AA in full (see 04).

### Impeccable audit health (0–4 per dimension)

| Dimension                | Before                 | After            | Key finding                                                                                                                             |
| ------------------------ | ---------------------- | ---------------- | --------------------------------------------------------------------------------------------------------------------------------------- |
| Accessibility            | 2                      | 3                | No page `h1`, no skip link, positive tabindex on login, 1.44:1 field borders, unannounced errors. Fixed; error-to-field linking remains |
| Performance              | 3                      | 3                | News deferred, images lazy, no layout thrash. Nothing to fix                                                                            |
| Theming                  | 3                      | 3                | Full token system with dark mode; a few hard-coded greens, ambers, neutrals                                                             |
| Responsive               | 2                      | 3                | No navigation at exactly 768 px; shortcut labels overflow at 360 px. Fixed; admin tables still scroll sideways on phones                |
| Implementation integrity | 3                      | 3                | Coherent, product-specific system; duplicated select styling and unused starter-kit files                                               |
| **Total**                | **13/20** (Acceptable) | **15/20** (Good) |
| After round 2            |                        | **16/20** (Good) | Responsive 3 → 4: admin tables hide secondary columns on phones. Accessibility stays 3 until a screen-reader pass is done               |     |

**Integrity verdict: pass.** The interface is a specific system for this product (official seal, green/gold tokens, category tints, eGovPH-style launcher), not an interchangeable admin template. The detector's only finding, "Inter is an overused font", is a false positive here: Impeccable's own guidance for task surfaces ("Operate" mode) allows familiar sans-serif faces, and Inter is the documented fallback after SF on Apple devices.

## Findings by severity

**P0: none.** No flow is blocked for all users. The worst problems block specific groups (keyboard and screen-reader users, iPad-portrait users) and are rated P1.

### P1, fixed

| ID   | Finding                                                                                                                                                                 | Where                                                                                             | Standard              |
| ---- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------- | --------------------- |
| P1-1 | At exactly 768 px (iPad portrait) the sidebar became an off-canvas sheet while the bottom bar hid itself: no visible navigation, only a small menu icon                 | `ui/sidebar/SidebarProvider.vue` used `max-width: 768px`; `MobileBottomNav` hides at `md` (≥ 768) | Usability             |
| P1-2 | No `h1` on Systems, Announcements and all 7 admin pages: `Heading` rendered `h2`                                                                                        | `components/Heading.vue`                                                                          | WCAG 1.3.1, 2.4.6     |
| P1-3 | No skip link: keyboard users tab through up to 10 sidebar links on every page                                                                                           | `layouts/app/AppSidebarLayout.vue`                                                                | WCAG 2.4.1            |
| P1-4 | Login used `tabindex` 1–5, so Tab went email → password → remember → submit → forgot, and only then reached "Sign in with your CPSU Google account", the primary method | `pages/auth/Login.vue`                                                                            | WCAG 2.4.3            |
| P1-5 | Success messages in `text-green-600`: 3.30:1 on white                                                                                                                   | Login, ForgotPassword, VerifyEmail, Profile                                                       | WCAG 1.4.3            |
| P1-6 | Text-field and select borders 1.44:1 on white: fields hard to find on a sunlit phone                                                                                    | `--input` token                                                                                   | WCAG 1.4.11           |
| P1-7 | Field errors appear silently for screen-reader users                                                                                                                    | `components/InputError.vue`                                                                       | WCAG 3.3.1, 4.1.3     |
| P1-8 | Theme switcher did not expose which option is selected, and its unselected labels were 4.35:1                                                                           | `components/AppearanceTabs.vue`                                                                   | WCAG 4.1.2, 1.4.3     |
| P1-9 | Dashboard shortcut labels overflow their column and run together ("HRIS SNOWTICKETING More" at 390 px; SNOWTICKETING is 103 px wide in a 64 px column)                  | `components/ServiceShortcut.vue`                                                                  | Usability, legibility |

### P2, fixed

| ID    | Finding                                                                                                                                              |
| ----- | ---------------------------------------------------------------------------------------------------------------------------------------------------- |
| P2-1  | Dashboard category filter used `role="tab"` without tab panels or arrow keys: screen readers announced a tab interface that does not behave like one |
| P2-2  | On phones every page except the dashboard spent 64 px on a header bar holding only a breadcrumb that repeats the page title                          |
| P2-3  | The bottom bar labelled the announcements page "Notifications"; in-app notifications do not exist (docs/17 L8)                                       |
| P2-4  | "Log in", "Sign in", "Log out" mixed on the same screens                                                                                             |
| P2-5  | Systems search field was 14 px on phones, which makes iOS Safari zoom the page on focus                                                              |
| P2-6  | The favourite star could be double-tapped into two requests that cancel each other                                                                   |
| P2-7  | Pagination links were 32 px tall with no visible focus ring                                                                                          |
| P2-8  | Admin "Manage" links and audit-log tabs were small and had no focus ring                                                                             |
| P2-9  | One tap deactivated a whole campus, with no confirmation, although `ConfirmAction` already existed                                                   |
| P2-10 | Inputs and native selects were 36 px tall, under the project's 40 px touch-target rule                                                               |
| P2-11 | "Your services" rows on the dashboard were bordered white boxes while every other card is a borderless tint                                          |

### P2, fixed in round 2

All of these were fixed after the first report; details in [08](08-implementation-summary.md#round-2-remaining-p2-fixes).

| ID    | Finding                                                                                                                                                                 |
| ----- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| P2-12 | Field errors are announced but not tied to their field (`aria-describedby`, `aria-invalid`)                                                                             |
| P2-13 | Favourite star (filled gold) is 1.49:1 against its card: the "favourited" state is hard to see                                                                          |
| P2-14 | One place, four names: "University Systems" (sidebar, page), "Services" (bottom bar), "Your services", "All services"                                                   |
| P2-15 | Announcements are "Announcements" in the sidebar and "Updates" in the bottom bar                                                                                        |
| P2-16 | Admin tables (System directory, Audit logs) scroll sideways on phones; only Employees hides columns                                                                     |
| P2-17 | Admin System directory shows raw values `CPSU_ONE` and `LINK`                                                                                                           |
| P2-18 | Required fields are not marked in admin forms                                                                                                                           |
| P2-19 | Two visual dialects: employee pages use borderless tinted `rounded-2xl` cards; admin pages use bordered `rounded-xl` panels and full-width layouts                      |
| P2-20 | Buttons default to 36 px (passes WCAG's 24 px minimum, misses the project's 40 px rule)                                                                                 |
| P2-21 | Profile says "contact your administrator" but gives no way to do so                                                                                                     |
| P2-22 | No Help and Support entry anywhere                                                                                                                                      |
| P2-23 | Dashboard repeats services three times (shortcuts, tiles, list) with four links to the same `/systems` page; the list starts about 1,250 px down on a 1366 × 768 laptop |
| P2-24 | In-app viewer tabs have no arrow-key navigation                                                                                                                         |

### P3

| ID   | Finding                                                                                                                                                      | Status                |
| ---- | ------------------------------------------------------------------------------------------------------------------------------------------------------------ | --------------------- |
| P3-1 | Page-load progress bar was grey `#4B5563`                                                                                                                    | Fixed: CPSU green     |
| P3-2 | Unused starter-kit files with hard-coded neutral greys: `AppHeader.vue`, `AppHeaderLayout.vue`, `AuthSplitLayout.vue`, `AuthCardLayout.vue`, `NavFooter.vue` | Fixed: deleted        |
| P3-3 | Carousel dots: inactive dot 1.58:1 (active state is also shown by width)                                                                                     | Fixed: 3.2:1          |
| P3-4 | The same select style string is copied into four admin pages                                                                                                 | Fixed: `NativeSelect` |

## What works well

- **Access is filtered on the server.** The dashboard and directory show only systems the employee may open; links go through the audited launch route (`lib/systemLink.ts`), never to a raw URL.
- **A real token system with dark mode**, including wayfinding tints per category that are never the only cue.
- **eGovPH patterns adapted, not copied**: round launcher grid, raised centre "Services" button, search-first dashboard, carousel, all in CPSU colours with the official seal.
- **Empty states explain why** ("No systems have been assigned to you yet. Contact your CPSU ONE administrator…").
- **Careful details already present**: safe-area insets, 24 px hit areas on carousel dots, `(opens in a new tab)` text, deferred news that never blocks the page, a metric-matched Arial fallback so text does not jump when Inter loads.
- **Honest copy**: the login page says there is no self-registration; admin pages say what a setting does not do ("do not create accounts in those systems").
