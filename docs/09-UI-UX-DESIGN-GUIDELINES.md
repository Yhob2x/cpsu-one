# 09 – UI/UX Design Guidelines

> **Superseded by [`design.md`](../design.md)** (16 December 2026). Parts of this file are out of date (icons, sidebar, colours). Where they disagree, `design.md` wins.

## Purpose

Sets the visual and interaction rules for CPSU ONE, so that new screens look and behave like the existing ones and stay usable on phones and accessible.

## Scope

Covers layout, navigation, components, color, typography, states, accessibility and the status of the branding.

## Requirements served

NFR-01 (responsive) and NFR-05 (accessible), doc 02.

## Branding status

The app uses the official CPSU seal (`public/brand/cpsu-logo.bmp`, supplied by CPSU) and the university's green and gold. The layout follows the patterns of the eGovPH app (greeting header, round service icon grid, banner carousel, featured cards, bottom tab bar with a raised center button) but uses only CPSU identity: no eGovPH or DICT logos, artwork or wording. The dashboard is described in [docs/20](20-CPSU-ONE-DASHBOARD-UI.md).

A navy palette (`#0B1F46` / `#145DA0`) was proposed for the redesign. It was **not** adopted: the official CPSU green and gold below take precedence, as the proposal itself required.

- **Colors** (in `resources/css/app.css`, light and `.dark` blocks): `--primary` / `--ring` / `--sidebar-primary` are a dark CPSU green `#004d07` (darker than the seal ring `#006b08`, chosen by the client) (`#5cc46a` in dark mode); `--gold` `#f5c400` is the accent (backgrounds and dots only, never text on white: it fails contrast); `--brand-soft` is the pale green tint for tiles and the auth background. The dashboard uses only these tokens, so it follows light and dark mode. `theme_color` in the manifest, `offline.html` and `app.blade.php` is `#004d07`.
- **Font:** the system font stack (`-apple-system`, SF Pro, then Segoe UI / Roboto). Apple devices show San Francisco; it is not bundled because its license limits it to Apple platforms. No web font is downloaded.
- **Logo:** `AppLogoIcon.vue` renders `public/brand/cpsu-logo.png`. That PNG, `favicon.png`, `apple-touch-icon.png` and the three PNGs in `public/icons/` (192, 512, and 512 maskable on green with a safe zone) were generated from the BMP with transparent corners. Regenerate them all if the seal changes, and bump `VERSION` in `public/sw.js`.

Do not redraw or alter the university seal.

## Layout and navigation

| Viewport          | Navigation                                                                                                                                                | Notes                                                                                 |
| ----------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------- |
| < 768 px (phones) | Bottom bar with five items: **Home, Favorites, Services** (raised center button), **Updates, Account**. The sidebar is available through the menu button. | Content has `pb-20` so the bar never covers it; the bar respects the safe-area inset. |
| ≥ 768 px          | Collapsible left sidebar: **Employee** group, **Administration** group (only items the user has permission for), user menu at the bottom                  | The sidebar collapses to icons.                                                       |

- Pages use the `AppSidebarLayout` with breadcrumbs set through `defineOptions({ layout: { breadcrumbs: [...] } })`. A page that draws its own phone header (only the dashboard) adds `hideMobileHeader: true`, and must then include the `SidebarTrigger` itself.
- The page width is `max-w-3xl` for forms and readable text, and full width with responsive grids for directories.

## Components

Reuse before creating:

| Component                          | Use for                                                                                                                                                                                  |
| ---------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `ApplicationCard`                  | A system tile: name, category, status badge, favorite star, **Open** button (launches in a new tab through `/systems/{id}/launch`)                                                       |
| `ServiceShortcut`                  | Round icon shortcut (dashboard grid): label, optional "New" pill or unread count. `external` launches a system through the audited route in a new tab; no `href` = disabled tile         |
| `FeaturedServiceCard`              | Large dashboard card for one system: category, name, description, decorative icon artwork (`tint` varies it per card)                                                                    |
| `PromoCarousel`                    | Swipeable dashboard banners with dot indicators. Copy is static in the component (see docs/20)                                                                                           |
| `HeroIllustration`                 | Neutral campus SVG drawn for CPSU ONE, colored by theme tokens. Not official artwork                                                                                                     |
| `AnnouncementCard`                 | An announcement summary with category badge and unread marker                                                                                                                            |
| `StatusBadge`                      | Status and category values. Green: `active`. Amber: `maintenance`, `advisory`. Red: `inactive`, `retired`, `emergency`, `failed`. Neutral: anything else. Pass `label` for display text. |
| `EmptyState`                       | Lists with no items. Always explain why the list is empty and what to do.                                                                                                                |
| `Pager`                            | Laravel paginator links                                                                                                                                                                  |
| `ConfirmAction`                    | Destructive actions (revoke access, delete announcement) in a confirmation dialog                                                                                                        |
| `ui/*` (reka-ui, shadcn-vue style) | Buttons, inputs, dialogs, dropdowns, sidebar                                                                                                                                             |

## Content rules

- Plain, direct English, and the same terms everywhere: "Services" (the place where systems are listed), "Updates" (where employees read announcements), "Help", "Employees", "Campuses & Offices". Lowercase "university systems" is fine in descriptive text.
- Explain restrictions where they apply. For example, the profile page says that details are maintained by administrators. The system form explains that the URL is never shown to employees.
- Show dates in the employee's locale. The server sends ISO 8601.

## States

Every list or page handles:

- **loading:** the Inertia progress bar
- **empty:** an `EmptyState`
- **error:** validation messages under the field (`InputError`), and toast or flash messages for success
- **forbidden:** the server returns 403 or 404, and the UI never relies on hidden buttons for security.

## Accessibility

- Every input has a `<Label for>`. Icon-only buttons have `aria-label` or a `sr-only` text.
- Focus is visible (the `--ring` token). Dialogs trap focus (reka-ui).
- Color is never the only signal: status badges carry text, and the unread marker is a dot (shape, not color) announced as "Unread" to screen readers.
- Touch targets are at least 40 px high on mobile.
- Dark mode is supported through the starter kit's appearance setting.

A formal WCAG 2.1 AA audit has **not** been performed (doc 14).

## Dependencies

Tailwind CSS 4, reka-ui, Phosphor icons and vue-sonner (toasts).

## Pending decisions

- The official logo, colors and typography (university management / public affairs office).
- Whether Filipino or Hiligaynon translations are required.
