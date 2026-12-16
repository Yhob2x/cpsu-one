# 20 – CPSU ONE Dashboard UI

## Purpose

Records how the eGovPH home screen was used as a layout reference, and what the CPSU ONE dashboard actually contains. Updated 16 December 2026 to match the code after the top-bar layout and the UX workflow pass ([docs/ux-audit/UX_IMPLEMENTATION_REPORT.md](ux-audit/UX_IMPLEMENTATION_REPORT.md)).

## Reference interpretation

The eGovPH screenshot was used for **structure only**: section order, proportions, round icon grid, carousel and a bottom bar with a raised center button.

Everything visible was replaced with CPSU ONE content:

- the official CPSU seal
- CPSU green and gold (tokens in [design.md](../design.md) §B)
- CPSU wording, services and destinations

No eGovPH logos, artwork, colors or government services remain.

| Reference (eGovPH)                     | CPSU ONE                                                                                            |
| -------------------------------------- | --------------------------------------------------------------------------------------------------- |
| eGovPH logo + bell                     | CPSU seal + "CPSU ONE" wordmark, Updates bell with unread dot (phones only)                         |
| Photo, "Hi, Josie", mobile number      | Initials avatar, date, "Mabuhay, <first name>", office · campus. No phone number                    |
| Philippine-flag island artwork         | A decorative leaf pattern on the green welcome card (not official artwork)                          |
| 8 government shortcuts                 | Up to 7 authorized systems (starred first, then recently opened), plus **More** when there are more |
| eJobs promotional banner               | `NewsCarousel`: Featured CPSU News from cpsu.edu.ph                                                 |
| Home / News / [ID] / History / Account | Home / Favorites / [Services] / Updates / Account                                                   |

## Implemented structure

The page is `resources/js/pages/Dashboard.vue`. Its data comes from `DashboardController`, and everything in it is real data.

1. **Phone header** (`md:hidden`, sticky, safe-area aware): seal and the sign-in page's wordmark ("CPSU" dark, "ONE" green with a gold slash) link to Home; the Updates bell (red dot when there are unread updates) opens Updates. From `md` up the top bar (`AppHeader`) replaces it (`hideMobileHeader`).
2. **Welcome card:** avatar (same initials as the top bar), date, "Mabuhay, <first name>" with a "Verified in HRIS" mark for linked accounts. Phones show office · campus under the name; from `md` a labelled row shows Office, Campus, Employee ID and CPSU email, each only when HRIS has it. Values are what CPSU ONE stored at sign-in and in the hourly sync (no live HRIS request; Account → Profile shows the live record). When HRIS has no office or campus, the card says so and names the administrator as the contact. The card links to the profile.
3. **Services:** at the top, today's Bible verse as a plain italic quote with its reference and "King James Version (KJV)" beneath (no heading, no icon, no card). It is the same for every employee from midnight to midnight Asia/Manila, comes from CPSU ONE's own copy of the KJV in MySQL (never an outside service), and is hidden until `php artisan cpsu:bible-import` has run; source, licence and selection rules are in [database/data/README.md](../database/data/README.md). Then the heading, a search box that opens `/systems?search=`, and "View all". Below, the round icon grid: up to 7 systems the employee may open, starred first, then recently opened, then the rest. A **More** tile follows only when the employee has more than 7 systems; otherwise every system is already on screen and "View all" is the way to the full directory. "New" means the system was created in the last 14 days (`is_new` in `UniversitySystem::toCard`).
4. **Updates:** the latest announcements with an "n new" count and "View all".
5. **Featured CPSU News:** from cpsu.edu.ph, loaded deferred so it never blocks the page; a row of cards (1 + peek / 2 / 3 per view) with swipe on touch screens.

The employee's own work (services, then updates) comes before university news. Count tiles were removed: a count belongs next to the list it counts.

The bottom bar is `MobileBottomNav.vue`: Home, Favorites (`/systems?favorites=1`), the raised center **Services** button, Updates and Account. The top bar uses the same words: Dashboard, Services, Updates, Help, the Admin menu (by permission) and the account menu.

## Responsive behavior

| Width     | Layout                                                                                        |
| --------- | --------------------------------------------------------------------------------------------- |
| < 768 px  | Single column; phone header; 4-column icon grid; news cards scroll sideways; fixed bottom bar |
| 768–1023  | Top bar instead of the bottom bar; HRIS details in a 2-column row; 8-column icon grid         |
| ≥ 1024 px | Content in `max-w-7xl`; HRIS details in one row; 3 news cards per view                        |

Section gaps are 32 px on phones and 48 px from `md` (design.md §D). All controls have hover, `active` and `focus-visible` states. Unauthorized systems are never sent to the page.

## PWA

The existing manifest, icons and `public/sw.js` are unchanged. The dashboard is an authenticated page, so the service worker does not cache it.

## Known limitations

- **No real photos.** The avatar shows initials. `employee_profiles.photo_path` exists, but no upload exists yet.
- **No separate notifications module.** The bottom bar's "Updates" item opens Announcements.
- **Short shortcut labels depend on the system code,** so admins should keep codes short and readable.
- **"New" shows on every system for 14 days,** so a newly launched directory shows a "New" badge on almost every tile.

## Spacing and touch-target standard

Use the shared spacing tokens defined in `resources/css/app.css` for new and revised screens. The scale is intentionally limited to 8px increments:

| Token       | Value | Intended use                                                 |
| ----------- | ----: | ------------------------------------------------------------ |
| `--space-1` |   8px | Gap between related items, icon and label, adjacent controls |
| `--space-2` |  16px | Component padding and compact field/group spacing            |
| `--space-3` |  24px | Separation between distinct content groups                   |
| `--space-4` |  32px | Separation between major page sections                       |

Implementation rules:

1. Prefer these four spacing values for layout decisions. Avoid introducing one-off pixel values without a documented reason.
2. Keep related content together with 8px gaps; separate unrelated groups with 24px.
3. Align section headings, descriptions, fields and cards to the same content edge.
4. Use equal padding on all four sides of cards unless the component has a documented structural reason not to.
5. Interactive controls should be at least 48px high, with 8px between adjacent controls. Small icon-only controls must retain a 48px touch target on coarse-pointer devices.
6. Preserve responsive behavior: use the same spacing logic on mobile and desktop, reducing outer page padding only when the viewport requires it.

These tokens establish the shared standard for future work; existing component-specific Tailwind spacing classes are not automatically rewritten by defining the tokens.
