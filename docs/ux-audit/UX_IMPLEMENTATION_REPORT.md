# CPSU ONE: UX Implementation Report

16 December 2026. Implements the fixes from [UX_AUDIT.md](UX_AUDIT.md) and the journeys in [UX_WORKFLOW_OPTIMIZATION.md](UX_WORKFLOW_OPTIMIZATION.md). Frontend and documentation only.

## Changes implemented

| Finding | Change                                                                                                                                                                       | Files                                                                                                                                        |
| ------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------- |
| H-1     | Confirm-password page explains that Google sign-in needs no CPSU ONE password, and links "Back to my account" (`/settings/profile`)                                          | `pages/auth/ConfirmPassword.vue`                                                                                                             |
| H-2     | Viewer: the address follows the selected tab through `router.replace` (client-side, state kept). Removed the `shortcut:` note that recorded the bug                          | `pages/systems/View.vue`                                                                                                                     |
| M-1     | One name per place, sentence case: admin menu, breadcrumbs and browser tabs read Roles, System directory, Announcements, Audit logs; account heading "Account"; "My profile" | `composables/useAdminNav.ts`, `pages/admin/{announcements,systems,audit}/*.vue`, `layouts/settings/Layout.vue`, `pages/settings/Profile.vue` |
| M-2     | Dashboard "More" tile only when the employee has more than 7 systems                                                                                                         | `pages/Dashboard.vue`                                                                                                                        |
| M-3     | Account description: "Your HRIS details, sign-in security and display preferences."                                                                                          | `layouts/settings/Layout.vue`                                                                                                                |
| M-4     | Services: "Search services", "Filter services", "No services found"; description "Every system you have access to. Select one to open it."                                   | `pages/systems/Index.vue`                                                                                                                    |
| M-5     | Dashboard empty state names the administrator as the next step                                                                                                               | `pages/Dashboard.vue`                                                                                                                        |
| M-6     | Dashboard section gaps 32 px / 48 px from `md` (was 40 / 56); dashboard search 48 px (was 44)                                                                                | `pages/Dashboard.vue`                                                                                                                        |
| M-6     | Design system and dashboard spec brought in line with the code                                                                                                               | `design.md`, `docs/20-CPSU-ONE-DASHBOARD-UI.md`                                                                                              |
| L-1     | Account menu: user icon for "My profile"; icons marked decorative                                                                                                            | `components/UserMenuContent.vue`                                                                                                             |
| Admin   | Announcements page says where employees see them: "...Employees see them under Updates."                                                                                     | `pages/admin/announcements/Index.vue`                                                                                                        |

## Components improved

- `UserMenuContent`: correct icon, decorative icons hidden from screen readers.
- `useAdminNav`: labels now match each admin page's heading; both the top-bar Admin menu and the phone Account page use it, so the fix reaches both.
- No new components. Everything reuses `TextLink`, `ServiceShortcut`, `EmptyState` and the existing layouts.

## Design system (design.md)

- §D: the brief's XS–2XL names mapped onto the existing 4 / 8 / 16 / 24 / 32 / 48 px scale; 48 px allowed for page-level separation.
- §E, §F: dashboard gap, launcher grid and search height now match the code; a grid that no longer exists was removed.
- §G: a table of the one name each place has, and the rule that auth-layout pages carry their own way back.
- §K (new): workflow rules and do's and don'ts. The old §K is now §L.

## Existing functionality preserved

| Area                            | Status                                                                                                                                                            |
| ------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Routes                          | Unchanged (`routes/*.php` not touched). `/systems/{id}/view` was already a route; the viewer now only reflects it in the address bar                              |
| Authentication                  | Unchanged: Google + HRIS sign-in, password break-glass, `RequirePassword`, 2FA, passkeys                                                                          |
| Permissions                     | Unchanged: Admin items are still filtered by `usePermissions()` and enforced by `can:` middleware                                                                 |
| Embedded systems                | Unchanged: the viewer `<iframe>` and its attributes, `launch()`, `close()`, `onTabKey()`, the `cpsu-one:open-systems` storage, the preview iframe, `systemLink()` |
| Backend, database, integrations | No PHP, migration, config or package change                                                                                                                       |
| Features                        | None removed. "More" still appears whenever it leads to systems not on screen                                                                                     |

## Testing results

| Check                                        | Result                                      |
| -------------------------------------------- | ------------------------------------------- |
| `npx vp check --fix` on the 13 changed files | Pass: formatted, no warnings or lint errors |
| `npm run types:check` (vue-tsc)              | Pass                                        |
| `npm run build`                              | Pass                                        |
| `php artisan test`                           | **111 passed, 653 assertions**              |

Browser check: headless Chrome against a separate local server (`php artisan serve --port=8010`, `CPSU_LOCAL_URL` blank for that process only), signed in with a temporary super-administrator account that was deleted afterwards with its sessions, logs and recent-system rows.

| Check                                                                  | Result                                            |
| ---------------------------------------------------------------------- | ------------------------------------------------- |
| Sign in lands on the dashboard                                         | Pass                                              |
| "More" shown only when systems > 7                                     | Pass (9 systems: 7 tiles + More)                  |
| Dashboard search height                                                | Pass: 48 px                                       |
| Admin menu reads Roles · System directory · Announcements · Audit logs | Pass                                              |
| Announcements admin page tab title                                     | Pass: "Announcements - CPSU ONE"                  |
| Account page `h1`                                                      | Pass: "Account"                                   |
| Security still asks to confirm the password                            | Pass (`/user/confirm-password`): policy unchanged |
| "Back to my account" returns to `/settings/profile`                    | Pass                                              |
| Viewer: selecting the first of two tabs changes the address            | Pass (`/systems/2/view`)                          |
| Viewer: refresh reopens the selected system                            | Pass                                              |
| Phone 390 px: dashboard and Services have no horizontal overflow       | Pass (0 px)                                       |
| Console errors                                                         | None                                              |

## Final quality check

| Question                                                       | Answer                                                                                           |
| -------------------------------------------------------------- | ------------------------------------------------------------------------------------------------ |
| 1. Can a first-time employee understand the dashboard unaided? | Yes: greeting, one grid of their systems, updates, news. Empty states say what to do             |
| 2. Can users find a system quickly?                            | Yes: the dashboard grid (starred and recent first) or one search, from the dashboard or Services |
| 3. Unnecessary steps between accessing and using a system?     | No: one tap, signed one-click link, no detail page                                               |
| 4. Repeated actions or data entry?                             | No: profile data comes from HRIS; the session is remembered; the viewer keeps systems open       |
| 5. Navigation consistent across pages?                         | Yes: same bars everywhere, one name per place                                                    |
| 6. Clean and aligned?                                          | Yes: on the design.md spacing scale; the dashboard drift is fixed                                |
| 7. Embedded systems accessible without disrupting CPSU ONE?    | Yes: in-app viewer with tabs; other systems in a new tab                                         |
| 8. Easy return to the central app?                             | Yes: top bar, bottom bar, Back to Services; auth-layout pages now link back                      |
| 9. Consistent on mobile and desktop?                           | Yes, with one known cost: the phone viewer's stacked bars (L-4)                                  |
| 10. All existing functionality preserved?                      | Yes: see the table above                                                                         |

## Remaining issues

| ID           | Issue                                                            | Next step                                                  |
| ------------ | ---------------------------------------------------------------- | ---------------------------------------------------------- |
| H-1 (policy) | Google-only employees still cannot use Security settings         | Decide among the options in UX_AUDIT recommendation 1      |
| L-2          | Phone welcome card cuts the "not on record" message at two lines | Shorten the copy or allow three lines                      |
| L-3          | "New" badge on nearly every tile for 14 days after launch        | Product decision, then a `UniversitySystem::toCard` change |
| L-4          | Phone viewer loses about 160 px to stacked bars                  | Design a viewer layout option, keeping §I protections      |
| Carry-over   | Screen-reader pass; `CPSU_SUPPORT_CONTACT` not set               | See [07-improvement-roadmap.md](07-improvement-roadmap.md) |

## Not verified

- The "More hidden" case in the browser (the test account had 9 systems). It is a one-line condition; the shown case passed.
- Viewer address behaviour with the browser's Back and Forward buttons after several tab switches (`replace` adds no history entries by design).
- Real phones, screen readers and dark mode for the changed screens.
- The confirm-password copy as a real Google-signed-in employee: the test used a password account, which sees the same page.
