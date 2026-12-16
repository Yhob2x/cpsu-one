# CPSU ONE Design System

**This file is the single source of truth for how every CPSU ONE screen looks and behaves, for the modules that exist today and for every future one.** It describes what is in the code (`resources/css/app.css`, `resources/js/components`). When the code and this file disagree, fix one of them in the same change. Do not leave them disagreeing.

Older documents ([docs/09](docs/09-UI-UX-DESIGN-GUIDELINES.md), [docs/ux-audit/06](docs/ux-audit/06-design-system.md)) are history. Where they disagree with this file, this file wins.

Stack: Vue 3 + Inertia, Tailwind CSS 4 (tokens in `@theme inline` in `app.css`), reka-ui primitives in shadcn-vue form (`components/ui/*`), `dafyn/vue` icons, vue-sonner toasts.

---

## A. Design philosophy

1. **Minimal and calm.** Flat surfaces with a light tint, no decorative shadows, one accent colour. Each element on a screen needs a reason to be there.
2. **eGovPH-style usability, CPSU identity.** We borrow the layout patterns that make eGovPH easy to use: a greeting header, a search, round service shortcuts, a bottom tab bar with a raised centre button. We use only CPSU's seal, green and gold. No eGovPH, DICT or other government branding.
3. **For every employee.** Faculty, administrative staff and support staff with little technical experience must understand each screen without instructions. Plain words, large targets, one obvious action.
4. **The same everywhere.** A card, a button or a heading looks the same in every module. New modules reuse what is here.
5. **Integrations come first.** CPSU ONE is the frame around university systems. Visual work must never break a system that works (see §I).

## B. Colour system

Use the Tailwind names (`bg-primary`, `text-muted-foreground` …). **Never write a hex value in a component.** The only exception is third-party marks that must keep their own colours, such as the Google "G" on the sign-in page.

### Brand and surfaces

| Role               | Token                            | Light                 | Dark                  | Use                                                                                                                              |
| ------------------ | -------------------------------- | --------------------- | --------------------- | -------------------------------------------------------------------------------------------------------------------------------- |
| Primary green      | `primary` / `primary-foreground` | `#1E6B3A` / `#F3F8F0` | `#A8C3A0` / `#132015` | Primary buttons, active states, links, headings that carry the brand                                                             |
| Dark green         | `topbar` / `topbar-foreground`   | `#14532D` / `#F4F7F2` | `#0E1710` / `#E6EEE3` | Desktop top navigation bar only                                                                                                  |
| Soft green         | `brand-soft`                     | `#e3f1e6`             | `#243B28`             | Brand surfaces: dashboard hero, active viewer tab, default shortcut circle                                                       |
| Gold               | `gold` / `gold-foreground`       | `#F5C400` / `#2B2600` | same                  | Accent: active top-bar underline, "New" dots, the slash over "ONE" in the wordmark, avatar ring. **Never text on white** (1.6:1) |
| Gold strong        | `gold-strong`                    | `#A07C00`             | `#F5C400`             | Small filled icons on light surfaces (the favourite star). Not for text                                                          |
| Background         | `background`                     | `#FFFFFF`             | `#121C14`             | Page                                                                                                                             |
| Card               | `card`                           | `#FFFFFF`             | `#1A271C`             | Popovers, dialogs                                                                                                                |
| Neutral surface    | `muted`                          | `#F1F2EE`             | `#1F2A21`             | Card tint (`bg-muted/60`), hover (`bg-muted`)                                                                                    |
| Secondary / accent | `secondary`, `accent`            | `#EEF0EB`             | `#243527`             | Secondary and ghost button backgrounds and hovers                                                                                |

### Text and lines

| Role                        | Token                                     | Light                                      | Dark                      |
| --------------------------- | ----------------------------------------- | ------------------------------------------ | ------------------------- |
| Main text                   | `foreground`                              | `#1C2A1E`                                  | `#E6EEE3`                 |
| Supporting text             | `muted-foreground`                        | `#565E57` (≥ 4.5:1 on every light surface) | `#A2AD9F`                 |
| Divider / decorative border | `border`                                  | `#E3E6DF`                                  | `#314634`                 |
| Form-field border           | `input`                                   | `#8A938A` (≥ 3:1, WCAG 1.4.11)             | `#627A65`                 |
| Focus ring                  | `ring`                                    | `#1E6B3A`                                  | `#A8C3A0`                 |
| Skeleton highlight          | `shimmer` (used by the `shimmer` utility) | `rgb(255 255 255 / 0.7)`                   | `rgb(255 255 255 / 0.07)` |

### Semantic colours

| Meaning                          | Where it lives                                                              | Rule                                           |
| -------------------------------- | --------------------------------------------------------------------------- | ---------------------------------------------- |
| Success / active                 | `StatusBadge` (emerald); success text uses `text-primary`                   | Never `text-green-*` on white (fails contrast) |
| Warning / maintenance / advisory | `StatusBadge` (amber); inline warnings `text-amber-800 dark:text-amber-300` |                                                |
| Error / destructive              | `destructive` token, `InputError`, `StatusBadge` (red)                      |                                                |
| Information                      | `ui/alert` default, `brand-soft` surface                                    |                                                |

Status is always shown with text as well as colour. Use `StatusBadge` and never invent a new status colour.

### Wayfinding tints

`tint-sky`, `tint-amber`, `tint-rose`, `tint-lilac` (+ `-foreground`), assigned per system category by `lib/categoryTint.ts`. They help people recognise a category quickly. They never signal status or an action, and they are never the only cue.

### Light and dark mode

Both are supported (Settings → Appearance). Each token above has a light and a `.dark` value in `app.css`. A component that uses only tokens works in both modes without extra code.

## C. Typography

**Family:** the system stack (SF on Apple devices), with Inter Variable everywhere else and an Arial fallback sized to Inter's metrics (no layout jump while it loads). It is defined once as `--font-sans`.

| Role                                                  | Class                                                       | Size / line height | Weight            |
| ----------------------------------------------------- | ----------------------------------------------------------- | ------------------ | ----------------- |
| Dashboard greeting (only display text)                | `text-3xl leading-tight` (desktop), `text-lg` (phone)       | 30 / 18 px         | bold              |
| Page heading (`Heading`, renders the page's one `h1`) | `text-2xl tracking-tight`                                   | 24 / 32 px         | semibold          |
| Section heading (`h2`)                                | `text-lg md:text-xl`                                        | 18–20 px           | semibold          |
| Small section (`Heading variant="small"`)             | `text-base`                                                 | 16 px              | medium            |
| Card heading                                          | `text-base leading-snug` (or the inherited 16 px)           | 16 px              | semibold / medium |
| Body                                                  | `text-base`; `text-sm` in dense UI (tables, cards, buttons) | 16 / 14 px         | regular           |
| Supporting text                                       | `text-sm text-muted-foreground`                             | 14 px              | regular           |
| Metadata (dates, codes, counts)                       | `text-xs text-muted-foreground`, `tabular-nums` for numbers | 12 px              | regular           |
| Tab-bar and launcher labels only                      | `text-2xs`                                                  | 11 px              | medium            |

Rules:

- Use the Tailwind type scale. **No arbitrary sizes** (`text-[0.95rem]`, `text-[15px]`).
- One `h1` per page. Headings use `text-balance` and running text uses `text-pretty`; both are set globally.
- Body text never goes below `text-xs` (12 px). `text-2xs` is only for the bottom bar, launcher labels and count badges.
- Text inputs are `text-base` on phones, which stops iOS from zooming on focus, and `md:text-sm`.
- Left-align text. Centre it only in empty states, launcher labels and the sign-in card.
- Keep reading text within `max-w-3xl` (about 75 characters a line).

## D. Spacing system: the 8 px rule

Tokens exist in `app.css` (`--space-1` … `--space-4`, `--control-min-height`, `--control-gap`). In templates use the matching Tailwind steps:

| Value | Tailwind             | Token       | Use                                                                 |
| ----- | -------------------- | ----------- | ------------------------------------------------------------------- |
| 8 px  | `2` (`gap-2`, `p-2`) | `--space-1` | Related elements; the gap between adjacent controls                 |
| 16 px | `4`                  | `--space-2` | Card padding; compact groups; gaps in grids of cards                |
| 24 px | `6`                  | `--space-3` | Between content groups; vertical page padding; default page `gap-6` |
| 32 px | `8`                  | `--space-4` | Between major sections (dashboard, long forms)                      |

The same scale under the names used in design reviews:

| Name | Value | Tailwind | Use                                                  |
| ---- | ----- | -------- | ---------------------------------------------------- |
| XS   | 4 px  | `1`      | Icon to text, inside a component only (rule 2 below) |
| SM   | 8 px  | `2`      | Compact element spacing, adjacent controls           |
| MD   | 16 px | `4`      | Standard component spacing, card padding             |
| LG   | 24 px | `6`      | Section spacing inside a page                        |
| XL   | 32 px | `8`      | Major section separation                             |
| 2XL  | 48 px | `12`     | Page-level separation (dashboard sections from `md`) |

Rules:

1. **Layout spacing** (page padding, gaps between cards, groups and sections, card padding) uses only 8 / 16 / 24 / 32 px, plus 48 px for page-level separation.
2. **Spacing inside a component** may use 4 px steps (`gap-1`, `gap-1.5`, `gap-3`), for example between an icon and its label or between a title and its one-line description. These are optical adjustments. Do not use them as layout spacing.
3. Cards have the same padding on all sides: `p-4`. The one exception is `ApplicationCard`: its media frame sits inside `p-2` so the preview reads as an inset picture.
4. Adjacent interactive controls are at least 8 px apart (`gap-2`).
5. Page content lines up with the top bar: `px-4 md:px-6` inside `max-w-7xl` (§E).
6. Do not add `pb-*` for the phone bottom bar. The layout already reserves it (`pb-20` on `<main>`).

## E. Layout and grid

### Page container

Every page starts with:

```html
<div
    class="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 px-4 py-6 md:px-6"
>
```

| Page type                                 | Max width                                                | Section gap                                |
| ----------------------------------------- | -------------------------------------------------------- | ------------------------------------------ |
| Dashboard, directories, admin lists       | `max-w-7xl` (1280 px)                                    | `gap-8 md:gap-12` dashboard, `gap-6` lists |
| Forms, reading text (announcements, help) | `max-w-3xl` (768 px)                                     | `gap-6`, `gap-8` for long multi-part forms |
| Settings panels                           | `md:max-w-2xl` inside the settings layout                | `gap-6`                                    |
| System viewer                             | full width, `p-2 md:p-4` (most space goes to the system) | `gap-2`                                    |

### Header and navigation dimensions

| Element                     | Size                                                                                               |
| --------------------------- | -------------------------------------------------------------------------------------------------- |
| Top bar (≥ 768 px)          | 56 px high (`h-14`), `bg-topbar`, sticky, content in `max-w-7xl px-4 md:px-6`                      |
| Phone dashboard header      | Sticky, logo + Updates bell; other pages use the top bar on phones too                             |
| Phone bottom bar (< 768 px) | 64 px items + safe-area inset; centre button 64 px raised 32 px                                    |
| Sidebar                     | **None.** CPSU ONE uses the top bar. `components/ui/sidebar` is starter-kit code that no page uses |

### Grids

| Content                           | Grid                                                            |
| --------------------------------- | --------------------------------------------------------------- |
| Launcher shortcuts                | `grid-cols-4 gap-x-2 gap-y-6 md:grid-cols-8` (7 systems + More) |
| Service cards (`ApplicationCard`) | `gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4`            |
| Lists of announcements            | one column, `gap-4`                                             |

## F. Component standards

Reuse first. Do not build a second version of anything below.

| Need                 | Component                                                                                                                                                       | Specification                                                                                                                                                                                                                                         |
| -------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Button               | `ui/button`                                                                                                                                                     | Variants `default`, `outline`, `secondary`, `ghost`, `destructive`, `link`. Height 40 px (`h-10`), 48 px on touch screens; `lg` 48 px. `rounded-md`, `text-sm font-medium`, presses scale to 0.96. Labels name the action ("Register system", "Open") |
| Card (content)       | plain `div`/`a`                                                                                                                                                 | Borderless: `rounded-2xl bg-muted/60 p-4`, `hover:bg-muted` if clickable. No `border`, no `shadow`                                                                                                                                                    |
| Application tile     | `ApplicationCard`                                                                                                                                               | 16:10 preview or tinted icon, 36 px category icon, 16 px semibold name, 12 px code · category, favourite star (40/48 px). The whole card is the link                                                                                                  |
| Launcher shortcut    | `ServiceShortcut`                                                                                                                                               | Round tint circle up to 64/72 px, 28 px icon, one-line label with ellipsis, gold "New" dot or count badge                                                                                                                                             |
| Search field         | pattern in `systems/Index.vue` / `Dashboard.vue`                                                                                                                | 48 px (`h-12`), `rounded-2xl` (`rounded-full` on the dashboard), leading search icon, `type="search"`, a `<label>` (visually hidden), `focus-within:ring-2`                                                                                           |
| Text input           | `ui/input`                                                                                                                                                      | 40 px, `rounded-md`, `border-input`, `text-base md:text-sm`                                                                                                                                                                                           |
| Dropdown / select    | `NativeSelect` (forms), `ui/dropdown-menu` (menus)                                                                                                              | Same size and border as `ui/input`                                                                                                                                                                                                                    |
| Checkbox             | `ui/checkbox`                                                                                                                                                   | Always with a `Label`                                                                                                                                                                                                                                 |
| Field error          | `InputError for="id"`                                                                                                                                           | `<p role="alert">`, sets `aria-invalid` + `aria-describedby`                                                                                                                                                                                          |
| Required fields      | `data-mark-required` on the `<form>`                                                                                                                            | Adds " (required)" to required labels                                                                                                                                                                                                                 |
| Modal / dialog       | `ui/dialog`; confirmation `ConfirmAction`                                                                                                                       | Only for confirmation and focused setup (2FA). Destructive or wide-reaching actions always confirm                                                                                                                                                    |
| Table                | admin index pages                                                                                                                                               | Wrapper `rounded-2xl` with horizontal scroll inside it; header `text-xs font-medium text-muted-foreground`; rows separated by `border`; secondary columns hidden below `md`                                                                           |
| Tabs / filters       | filter chips (`systems/Index.vue`), underline filter (`Dashboard.vue`), viewer tabs (`systems/View.vue`)                                                        | Chips: `h-10 rounded-full px-4 text-sm font-medium`, 48 px on touch, `role="group"` + `aria-pressed`. Use real ARIA tabs only when there are tab panels                                                                                               |
| Badge                | `StatusBadge`, `ui/badge`                                                                                                                                       | `rounded-md px-2 py-0.5 text-xs font-medium`                                                                                                                                                                                                          |
| Alert                | `ui/alert`, `AlertError`                                                                                                                                        | Inline, above the content it concerns                                                                                                                                                                                                                 |
| Notification / toast | vue-sonner via `lib/flashToast.ts`                                                                                                                              | The server flashes `toast: { type, message }`. Never build toasts by hand                                                                                                                                                                             |
| Dashboard widget     | pattern in `Dashboard.vue`                                                                                                                                      | A section: `h2` + "View all" link, then its content. Do not add count tiles: a count belongs next to the list it counts (e.g. the Updates bell)                                                                                                       |
| Banner carousel      | `NewsCarousel`                                                                                                                                                  | row of `rounded-2xl` cards (16:10 photo, title, date): 1 + peek / 2 / 3 per view, scroll snap, arrows on desktop                                                                                                                                      |
| Announcement         | `AnnouncementCard`                                                                                                                                              | Card tint, unread dot (announced as "Unread"), category badge, date                                                                                                                                                                                   |
| Empty state          | `EmptyState`                                                                                                                                                    | Icon, title, **why it is empty and what to do**                                                                                                                                                                                                       |
| Loading              | Inertia progress bar (green); `ui/spinner` in busy buttons; `ui/skeleton` (or the `shimmer` utility on a tinted block) for deferred content; no `animate-pulse` | Disable buttons while submitting                                                                                                                                                                                                                      |
| Pagination           | `Pager`                                                                                                                                                         | 40 px links (48 px on touch), total count on the right                                                                                                                                                                                                |
| Page heading         | `Heading`                                                                                                                                                       | `h1` 24 px + one-line description                                                                                                                                                                                                                     |

### Radius

| Radius                      | Use                                                                  |
| --------------------------- | -------------------------------------------------------------------- |
| `rounded-md` (8 px)         | Buttons, inputs, selects, badges                                     |
| `rounded-lg` / `rounded-xl` | Small inner elements: icon squares, preview frames inside a card     |
| `rounded-2xl` (16 px)       | Cards, search fields, table wrappers, empty states, the viewer frame |
| `rounded-3xl` (24 px)       | Only the dashboard welcome card                                      |
| `rounded-full`              | Chips, avatars, launcher circles, icon buttons, viewer tabs          |

### Elevation

Flat. Cards use a tint, not a shadow. Shadows are only for things that float: the phone bottom bar, its raised centre button, popovers, dialogs and the sign-in card.

### Icons

`dafyn/vue` only (names in `node_modules/dafyn/icons.json`). `variant="line"` by default, `"solid"` for active or selected, `"duo"` for large tile and system icons. Sizes: `size-4` inline, `size-5`/`size-6` in buttons and lists, `size-7` in the launcher, `size-10` on tiles. Colour icons with `text-*`. Decorative icons get `aria-hidden="true"`. Administrator-chosen system icons go through `systemIcon()` in `lib/systemIcons.ts`.

### Interaction states (every interactive element)

- **Hover:** a tint change (`hover:bg-muted`, `hover:bg-primary/90`).
- **Focus:** `focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none` (`ring-inset` inside scrolling strips; `ring-gold` on the top bar).
- **Active:** `active:scale-[0.96]` on tappable tiles, pills and buttons.
- **Disabled:** `opacity-50`/`60` + `pointer-events-none`. Disabled tiles render as `div` with `aria-disabled`.
- **Selected:** `aria-pressed` / `aria-current` / `aria-selected`, never colour alone.

### Motion

Decide in this order: should it animate at all, why, which easing, how long.

| Rule               | Standard                                                                                                                                                                                                                                                                                 |
| ------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Frequency          | Never animate what follows typing or keyboard actions (search results, filters). Things used tens of times a day get press feedback only                                                                                                                                                 |
| Press feedback     | Buttons and icon buttons `active:scale-[0.96]` (small icons `0.9`); large cards `active:scale-[0.98]` (`has-[a:active]:` when the card holds other buttons, as in `ApplicationCard`). Always with `transition-[background-color,scale] duration-150`: a scale without a transition snaps |
| Easing             | `--ease-out` (`cubic-bezier(0.22, 1, 0.36, 1)`, the default for every `transition`) for enter, exit and press; `linear` only for continuous motion (shimmer, spinners). Never `ease-in`                                                                                                  |
| Duration           | Press 150ms, hover colour 200ms (default), popovers and dropdowns 150–200ms, dialogs 200ms, sheets 250ms open / 200ms close. Nothing reaches 300ms; only Sonner toasts (library default) and continuous loops (shimmer 1.2s, spinner 750ms, OTP caret) run longer                        |
| Properties         | Animate `transform`/`scale`/`translate` and `opacity`. Name them (`transition-[scale]`), never `transition-all`                                                                                                                                                                          |
| Popovers           | Grow from their trigger (reka-ui's `--reka-*-transform-origin`); dialogs stay centred and start at `zoom-in-95`, never from scale 0                                                                                                                                                      |
| List entrance      | `.stagger` only on lists that mount once (dashboard shortcuts, updates). Six or more items settle by ~290ms                                                                                                                                                                              |
| Exits              | Faster than entrances; loading overlays fade out over 150ms with `<Transition>`, no enter animation                                                                                                                                                                                      |
| Appearing content  | Deferred sections fade in with `transition-opacity duration-200 starting:opacity-0`; their placeholder has the same shape (heading line + block) so nothing below moves                                                                                                                  |
| Icon state swaps   | `CopyStateIcon` cross-fades copy → check (opacity, scale 0.5, 2px blur, 200ms in / 150ms out). Reuse it for any copy button                                                                                                                                                              |
| Lists users edit   | Viewer tabs use `<TransitionGroup>`: enter from `scale-[0.97] opacity-0` 200ms, leave to `scale-95 opacity-0` 150ms, neighbours slide (`move-class`) 200ms                                                                                                                               |
| Expanding sections | Animate `grid-rows-[0fr]` ↔ `grid-rows-[1fr]` with opacity (open 250ms, close 200ms), child `min-h-0 overflow-hidden`; `height: auto` cannot animate                                                                                                                                     |
| Reduced motion     | Handled globally in `app.css`                                                                                                                                                                                                                                                            |

## G. Navigation

| Viewport                      | Navigation                                                                                                                                                                                                                                                                               |
| ----------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Desktop and tablet (≥ 768 px) | `AppHeader` top bar: seal + "CPSU ONE", **Dashboard · Services · Updates · Help**, **Admin** dropdown (only permitted items, from `useAdminNav()`), account menu on the right. Active link: full-opacity text + 2 px gold underline + `aria-current="page"`. Inactive: 70 % opacity text |
| Phone (< 768 px)              | `MobileBottomNav`: **Home · Favorites · Services** (raised centre) **· Updates · Account**. Active: solid icon, `font-semibold text-primary`, `aria-current`. Inactive: line icon, `text-muted-foreground`. 24 px icons, 11 px labels. Admin links are on the Account page               |
| Breadcrumbs                   | Shown only when there are two or more crumbs (one crumb only repeats the title). Set with `defineOptions({ layout: { breadcrumbs } })`                                                                                                                                                   |

- New employee pages get a link in `AppHeader`'s `nav` list. Admin pages go in `useAdminNav` with their permission.
- Labels are one or two plain words in sentence case. **The same place has the same name** in the nav, the page `h1`, the breadcrumb and the browser tab:

| Place                  | Name                                                               |
| ---------------------- | ------------------------------------------------------------------ |
| `/dashboard`           | **Dashboard** (top bar), **Home** (bottom bar: the phone app word) |
| `/systems`             | **Services**; the items in it are "systems"                        |
| `/systems?favorites=1` | **Favorites**                                                      |
| `/announcements`       | **Updates**                                                        |
| `/settings/*`          | **Account** (sections: Profile, Security, Appearance)              |
| `/settings/profile`    | **My profile** in the account menu and the browser tab             |
| `/help`                | **Help**                                                           |
| `/admin/users`         | **Roles**                                                          |
| `/admin/systems`       | **System directory**                                               |
| `/admin/announcements` | **Announcements** (what employees see under Updates)               |
| `/admin/audit-logs`    | **Audit logs**                                                     |

- Every page has a way back without the browser's Back button: the top bar (all sizes) and the bottom bar (phones) are on every app page. Pages in the auth layout (confirm password, two-factor) have no app navigation, so each one carries its own link back.
- A "Skip to main content" link is the first focusable element on every page.

## H. Responsive and touch

| Name        | Width       | Tailwind                                              |
| ----------- | ----------- | ----------------------------------------------------- |
| Small phone | 320–374 px  | (base)                                                |
| Phone       | 375–767 px  | (base), `sm` 640                                      |
| Tablet      | 768–1023 px | `md` (bottom bar → top bar)                           |
| Desktop     | ≥ 1024 px   | `lg` (two-column lists, hero illustration), `xl` 1280 |

- **Touch targets:** at least 48 × 48 px on touch screens (`pointer-coarse:h-12`, `pointer-coarse:size-12`, or the `touch-target` utility, which enlarges the tap area without changing the look). With a mouse, controls may be 40 px (`h-10`). Nothing interactive is below 40 px in either case.
- 8 px minimum between adjacent targets.
- No horizontal page overflow at 320 px. `<main>` clips overflow on the x axis. Wide content (tables, chip rows, carousels) scrolls inside its own container (`overflow-x-auto`, `-mx-4 px-4` on phones to bleed to the edge).
- Truncate single-line labels with `truncate` and keep the full text in `title` or for screen readers. Use `line-clamp-2` for descriptions.
- Anything fixed uses `env(safe-area-inset-*)`. Only `MobileBottomNav` is fixed to the bottom.
- Respect `prefers-reduced-motion` (handled globally in `app.css`).

## I. System viewer (iframe) standards

**The internals of embedded systems are protected and outside this design system.** CPSU ONE styles only the frame around them.

### Protected (do not change for visual reasons)

| File                                          | Protected code                                                                                                                                                                                                                                                                                                             |
| --------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `resources/js/pages/systems/View.vue`         | The `<iframe>` element and every attribute on it (`:src="launch(t.id)"`, `:title`, `allow="clipboard-write; fullscreen"`, `@load`); `launch()`; the open-tabs session storage (`cpsu-one:open-systems`); `close()`, `onTabKey()`; the keep-loaded `v-show` panel model; the "Open in new tab" fallback link and its `href` |
| `resources/js/components/ApplicationCard.vue` | The preview `<iframe>` (`/systems/{id}/preview`, `sandbox="allow-scripts allow-same-origin"`, `inert`, `tabindex="-1"`, `loading="lazy"`, the scale transform, `@load`); the `hasPreview` rule                                                                                                                             |
| `resources/js/lib/systemLink.ts`              | Which systems open in the viewer vs. a new tab                                                                                                                                                                                                                                                                             |
| Server side                                   | `/systems/{id}/launch`, `/systems/{id}/preview`, SSO/token hand-off, frame headers, `app/Integrations/*`, `connecting-university-systems` skill scope                                                                                                                                                                      |

Never change iframe source URLs, sandbox, `allow`, sign-in or session handling, `postMessage` traffic, or the launch/audit route. Never restyle or script the page inside the frame.

### Allowed (the CPSU ONE frame)

| Part           | Standard                                                                                                                                                                        |
| -------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Identification | A screen-reader `h1` with the active system's name; the document title is the system name; the selected tab shows icon + name (code on phones)                                  |
| Toolbar        | One row: Back to Services (40/48 px icon button), tab strip (scrolls horizontally), "Open in new tab" (label hidden below `md`). `gap-2` between controls                       |
| Tabs           | `h-10 rounded-full`; active `bg-brand-soft text-primary`; inactive `text-muted-foreground hover:bg-muted`; close button with `touch-target`; ARIA tabs with arrow/Home/End keys |
| Container      | `rounded-2xl bg-muted/60`, `min-h-[70dvh]`, fills the remaining height; page padding `p-2 md:p-4`                                                                               |
| Loading        | `ui/skeleton` page outline (header, title, three cards, text lines) over the frame (`z-10`) + "Opening {name}…" (`role="status"`) until the frame's `load` event                |

## J. UX writing and accessibility

**Writing**

- Plain, direct English. One verb pair for authentication: **Sign in / Sign out**.
- Buttons say what they do ("Create account", "Register system", "Open"), never "Submit" or "OK".
- Explain restrictions where they apply (for example "Details are maintained by administrators").
- **Errors** say what went wrong and how to fix it, under the field ("Enter your CPSU email address"). **Success** is a toast in the past tense ("Announcement published").
- **Empty states** say why the list is empty and what to do next.
- Dates use the employee's locale. The server sends ISO 8601.
- **HRIS text is shown in normal case.** HRIS stores names and offices in capitals; pass them through `humanize()` from `lib/humanize.ts` ("GMAR CATIGAN PALMA" → "Gmar Catigan Palma", "OFFICE OF THE PRESIDENT" → "Office of the President"). Acronyms such as CPSU, HRIS and MIS and Roman numerals stay upper case; add new ones to its `ACRONYMS` list. Text that already has lower case is left alone. Display only: never save humanized values.
- **Say each fact once per screen.** If the heading shows the name, the details list does not repeat it.

**Accessibility (required, aim: WCAG 2.1 AA)**

- Contrast: text ≥ 4.5:1 (≥ 3:1 for 18 px+ bold), UI borders and focus rings ≥ 3:1. Gold is never text on white.
- Visible focus on everything (`ring` token). Dialogs trap focus (reka-ui).
- Every input has a `<Label for>`. Icon-only controls have an `aria-label`. Links that open a new tab add `<span class="sr-only">(opens in a new tab)</span>`.
- Colour is never the only signal.
- One `h1` per page, then `h2` sections in order.

## K. Workflow rules and do's and don'ts

These keep journeys short. The reasoning behind each one is in [docs/ux-audit/UX_WORKFLOW_OPTIMIZATION.md](docs/ux-audit/UX_WORKFLOW_OPTIMIZATION.md).

**Workflow rules**

1. **One step to a system.** A system opens from the dashboard grid, a Services card or search results in one tap. No intermediate detail page.
2. **Never send people back to the dashboard to switch.** The top bar and bottom bar are on every page, and the viewer keeps several systems open as tabs.
3. **The address is the state.** Filters, searches and the selected viewer tab are in the URL, so refresh, bookmark, share and Back all work.
4. **Do not ask for what the server knows.** Name, email, office and campus come from HRIS; never put them in a form.
5. **Confirm only what is destructive or wide-reaching** (delete, deactivate, revoke access) with `ConfirmAction`. Favorites, filters, opening a system and signing out do not ask.
6. **Every result is visible.** Saves end in a toast; failures explain what to do next; loading shows a skeleton or spinner within 100 ms.
7. **One entry point per destination per section.** A shortcut that only repeats a link already on screen is removed (for example, "More" shows only when the grid hides systems).

**Do**

- Reuse the components in §F and the page container in §E.
- Name the place the same way everywhere (§G table).
- Say why a list is empty and what to do.
- Give every page in the auth layout its own way back.
- Keep security steps (password confirmation, two-factor, audit logging); explain them in plain words instead.

**Don't**

- Don't add dashboard widgets, counts or charts that repeat a list already on the page.
- Don't add a confirmation dialog to a low-risk, reversible action.
- Don't add a second navigation menu, sidebar or "back to dashboard" button.
- Don't use Title Case for page names, or a different name in the nav and the heading.
- Don't change anything inside an embedded system or its launch route (§I).
- Don't hard-code colours, sizes or spacing outside the scales above.

## L. Future module compliance

- Every new page, module, component and feature follows this file. Start from the page container in §E, `Heading`, and the components in §F.
- **Do not invent** colours, spacing values, font sizes, radii, shadows or component styles. If something new is truly needed, add the token to `app.css` (light and dark) **and** document it here in the same change.
- Do not add a UI library, icon set or CSS framework.
- Data, permissions and system URLs come from the server as Inertia props, never from frontend files.
- Before merging a UI change: `npx vp check --fix <files>`, `npm run types:check`, `npm run build`, `composer ci:check`, and look at it at 390 px and 1366 px.

---

## Appendix: audit, 16 December 2026

This audit builds on the earlier audit in `docs/ux-audit` (14 December 2026). Findings are ranked by impact on usability.

| #   | Severity | Finding                                                                                                                                                | Fix                                                                                                                                                  |
| --- | -------- | ------------------------------------------------------------------------------------------------------------------------------------------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1   | High     | Dashboard order put the news banner and stat tiles above the employee's own services and updates, so the main task was pushed below the fold on phones | Reordered: greeting → context + search → Favorites → Your services → Updates → news. Count tiles removed (duplicated the bell and the favorites row) |
| 2   | Medium   | Page titles were 20 px, the same size as section headings, so pages had a flat hierarchy                                                               | `Heading` `h1` is 24 px (`text-2xl`)                                                                                                                 |
| 3   | Medium   | Vertical page padding was 20 px (`py-5`) on 13 pages and the settings layout, which is off the 8 px scale                                              | `py-6` (24 px) everywhere                                                                                                                            |
| 4   | Medium   | Services page: 20 px and 12 px layout gaps, 44 px search, 36 px filter chips on desktop                                                                | `gap-6` / `gap-4`, 48 px search (`rounded-2xl`), 40 px chips (48 px on touch)                                                                        |
| 5   | Low      | Arbitrary `text-[0.95rem]` on card names and the top-bar wordmark                                                                                      | `text-base`                                                                                                                                          |
| 6   | Low      | System registration form used a 40 px section gap                                                                                                      | `gap-8`                                                                                                                                              |
| 7   | Low      | The viewer had no `h1`; the toolbar used 4 px gaps between controls                                                                                    | `sr-only` `h1` with the system name; `gap-2`                                                                                                         |
| 8   | Info     | docs/09 and docs/ux-audit/06 still describe Phosphor icons, a sidebar and old colours                                                                  | This file replaces them as the reference                                                                                                             |

### Workflow pass, 16 December 2026

The end-to-end workflow audit is in [docs/ux-audit/UX_AUDIT.md](docs/ux-audit/UX_AUDIT.md); what changed is in [UX_IMPLEMENTATION_REPORT.md](docs/ux-audit/UX_IMPLEMENTATION_REPORT.md). It added §K and the naming table in §G, and brought §D, §E and §F in line with the code (dashboard gaps, launcher grid, 48 px dashboard search).

### Remaining issues (not changed)

- `components/ui/sidebar/*` and the `--sidebar-*` tokens are unused starter-kit code. They can be removed in a separate cleanup.
- Admin tables do not share one component. The table standard in §F is a pattern, not a component. Extract one if a fourth table appears.
- No formal WCAG audit with real screen readers or real devices has been done.
