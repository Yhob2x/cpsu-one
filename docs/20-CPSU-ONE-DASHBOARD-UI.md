# 20 – CPSU ONE Dashboard UI

## Purpose

Records how the eGovPH home screen was used as a layout reference, and what the CPSU ONE dashboard actually contains.

## Reference interpretation

The eGovPH screenshot was used for **structure only**: section order, proportions, round icon grid, carousel, featured cards and a bottom bar with a raised center button.

Everything visible was replaced with CPSU ONE content:

- the official CPSU seal
- CPSU green `#004d07` and gold `#f5c400`
- CPSU wording, services and destinations

No eGovPH logos, artwork, colors or government services remain.

| Reference (eGovPH)                     | CPSU ONE                                                                                    |
| -------------------------------------- | ------------------------------------------------------------------------------------------- |
| eGovPH logo + bell                     | CPSU seal + "CPSU ONE" wordmark, bell with unread dot (phones only), menu button            |
| Photo, "Hi, Josie", mobile number      | Initials avatar, time-based greeting, full name, position, office · campus. No phone number |
| Philippine-flag island artwork         | `HeroIllustration`: a neutral campus building drawn for CPSU ONE (not official artwork)     |
| 8 government shortcuts                 | Up to 6 authorized systems + Announcements, More                                            |
| eJobs promotional banner               | `PromoCarousel`: 3 CPSU ONE banners linking to Services, Favorites and Announcements        |
| Featured eGovPH Services               | Featured CPSU Services: one card per system the employee may open                           |
| Home / News / [ID] / History / Account | Home / Favorites / [Services] / Updates / Account                                           |

## Implemented structure

The page is `resources/js/pages/Dashboard.vue`. Its data comes from `DashboardController`, and everything in it is real data except the banner copy.

1. **Phone header** (`md:hidden`, sticky, safe-area aware):
    - The seal and wordmark link to Home.
    - The menu button opens the sidebar, for the admin pages.
    - The layout's default bar is hidden on this page through `hideMobileHeader`.
2. **Welcome + hero** (desktop only): greeting and links to My Profile.
3. **Context strip and search:** office · campus and the date, then a services search box that opens `/systems?search=`.
4. **Quick access:** one row of four: three authorized systems (favorites first) and **More**, which opens Services.
    - "New" means the system was created in the last 14 days (`is_new` in `UniversitySystem::toCard`).
5. **Featured CPSU News:** the news banner from cpsu.edu.ph, loaded deferred so it never blocks the page. It is 16:9 on phones, 21:9 from `md` and 4:1 from `lg`, so "Your services" stays near the top on laptops.
6. **Two tiles:** unread **Updates** (count) beside **Favorites**. There is no "All services" tile: Quick access → More and the Services nav item already go there.
7. **Your services:** every authorized system, filtered by category buttons.
8. **Updates:** the latest announcements, with "View all".

The phone header follows the eGovPH layout: seal and wordmark on the left, an Updates bell (red dot when there are unread updates) on the right. Below it, the avatar with "Mabuhay, <first name>" and the position title links to the profile. Then come an office · campus and date strip and a services search box that opens `/systems?search=`. Featured services are a 2-column tile grid on phones.

The bottom bar is `MobileBottomNav.vue`: Home, Favorites (`/systems?favorites=1`), the raised center **Services** button, Updates and Account. The sidebar uses the same words: Dashboard, Services, Updates, My Profile, Help.

## Responsive behavior

| Width     | Layout                                                                                               |
| --------- | ---------------------------------------------------------------------------------------------------- |
| < 768 px  | Single column; phone header; 4-column grid; horizontal carousel and featured cards; fixed bottom bar |
| 768–1023  | Sidebar instead of the bottom bar; welcome sits on a tinted panel; 8-column grid; cards still scroll |
| ≥ 1024 px | Content centered at `max-w-6xl`; carousel shows all 3 banners; featured cards in a 3-column grid     |

All controls have hover, `active` and `focus-visible` states. Unauthorized systems are never sent to the page.

## PWA

The existing manifest, icons and `public/sw.js` are unchanged. The dashboard is an authenticated page, so the service worker does not cache it.

## Known limitations

- **Banner copy is static** in `PromoCarousel.vue`. Editing it from the admin area would need a banners table and an admin screen.
- **No real photos.** The avatar shows initials. `employee_profiles.photo_path` exists, but no upload exists yet.
- **No separate notifications module.** The bottom bar's "Updates" item opens Announcements.
- **Short shortcut labels depend on the system code,** so admins should keep codes short and readable.

## Spacing and touch-target standard

Use the shared spacing tokens defined in `resources/css/app.css` for new and revised screens. The scale is intentionally limited to 8px increments:

| Token | Value | Intended use |
| --- | ---: | --- |
| `--space-1` | 8px | Gap between related items, icon and label, adjacent controls |
| `--space-2` | 16px | Component padding and compact field/group spacing |
| `--space-3` | 24px | Separation between distinct content groups |
| `--space-4` | 32px | Separation between major page sections |

Implementation rules:

1. Prefer these four spacing values for layout decisions. Avoid introducing one-off pixel values without a documented reason.
2. Keep related content together with 8px gaps; separate unrelated groups with 24px.
3. Align section headings, descriptions, fields and cards to the same content edge.
4. Use equal padding on all four sides of cards unless the component has a documented structural reason not to.
5. Interactive controls should be at least 48px high, with 8px between adjacent controls. Small icon-only controls must retain a 48px touch target on coarse-pointer devices.
6. Preserve responsive behavior: use the same spacing logic on mobile and desktop, reducing outer page padding only when the viewport requires it.

These tokens establish the shared standard for future work; existing component-specific Tailwind spacing classes are not automatically rewritten by defining the tokens.
