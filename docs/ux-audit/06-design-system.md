# 06 – CPSU ONE Design System

> **Superseded by [`design.md`](../../design.md)** (16 December 2026). Parts of this file are out of date (icons, sidebar, colours). Where they disagree, `design.md` wins.

The reference for anyone building a CPSU ONE screen, or a university system that should look like part of CPSU ONE. It records what is **in the code today** (`resources/css/app.css`, `resources/js/components`); [docs/09](../09-UI-UX-DESIGN-GUIDELINES.md) holds the rules and their reasons. When this file and the code disagree, the code wins and this file should be corrected.

Stack: Tailwind CSS 4 (tokens in `@theme inline`), reka-ui primitives in shadcn-vue form (`components/ui/*`), Phosphor icons, vue-sonner toasts.

## 1. Colour tokens

Use the Tailwind names (`bg-primary`, `text-muted-foreground`…). Never put hex values in components.

| Token                                         | Light                            | Dark                  | Use                                                                                                                |
| --------------------------------------------- | -------------------------------- | --------------------- | ------------------------------------------------------------------------------------------------------------------ |
| `background` / `foreground`                   | `#ffffff` / `#1c2a1e`            | `#121c14` / `#e6eee3` | Page and body text                                                                                                 |
| `card`                                        | `#ffffff`                        | `#1a271c`             | Raised surfaces                                                                                                    |
| `primary` / `primary-foreground`              | `#24442a` / `#f3f8f0`            | `#a8c3a0` / `#132015` | CPSU forest green: primary buttons, active nav, links, focus ring                                                  |
| `gold` / `gold-foreground`                    | `#f5c400` / `#2b2600`            | same                  | Institutional accent: "ONE" pill, "new" dots, favourite star, the avatar ring. **Never text on white** (1.64:1)    |
| `gold-strong`                                 | `#a07c00`                        | `#f5c400`             | Gold for small filled icons on light surfaces (the favourite star): 3.3:1 on the card tint. Not for text           |
| `brand-soft`                                  | `#e3ebdf`                        | `#1f3322`             | Pale green tint: hero, announcement tile, default shortcut circle                                                  |
| `muted` / `muted-foreground`                  | `#e9efe6` / `#4d5e4f`            | `#213124` / `#a2b39f` | Card tint (`bg-muted/60`), secondary text (≥ 4.6:1 on every light surface)                                         |
| `secondary`, `accent`                         | `#e3ebdf`                        | `#243527`             | Ghost and secondary button hovers                                                                                  |
| `border`                                      | `#dbe4d6`                        | `#2a3b2d`             | Dividers and table rules (decorative, so low contrast is fine)                                                     |
| `input`                                       | `#839580`                        | `#627a65`             | Form-field borders. ≥ 3:1 (WCAG 1.4.11); changed in this audit from `#cfdbc9` / `#33463a`                          |
| `ring`                                        | `#24442a`                        | `#a8c3a0`             | Focus rings                                                                                                        |
| `destructive`                                 | `oklch(0.56 0.19 27)`            | darker red            | Destructive buttons, sign-out text                                                                                 |
| `sidebar*`                                    | sage `#c5d8be`, accent `#b2c9aa` | `#16231a`             | Desktop sidebar only                                                                                               |
| `tint-sky/amber/rose/lilac` (+ `-foreground`) | `oklch(0.95 …)`                  | `oklch(0.3 …)`        | Wayfinding per system category, assigned by `lib/categoryTint.ts`. Never for status or actions, never the only cue |

**Status colours** live in `StatusBadge.vue`: emerald = active, amber = maintenance or advisory, red = inactive, retired, emergency or failed, muted = anything else. Use `StatusBadge`; do not invent new status colours.

## 2. Typography

| Role                                   | Class                                                                                      | Size          |
| -------------------------------------- | ------------------------------------------------------------------------------------------ | ------------- |
| Dashboard greeting (only display text) | `text-3xl font-bold`                                                                       | 30 px         |
| Page title (`Heading`, renders `h1`)   | `text-xl font-semibold tracking-tight`                                                     | 20 px         |
| Section title (`h2`)                   | `text-lg font-semibold md:text-xl`, or `Heading variant="small"` (`text-base font-medium`) | 18–20 / 16 px |
| Body                                   | `text-base`, `text-sm` in dense UI                                                         | 16 / 14 px    |
| Meta, captions                         | `text-xs text-muted-foreground`                                                            | 12 px         |
| Tab-bar and launcher labels only       | `text-2xs`                                                                                 | 11 px         |

Family: SF (Apple), else Inter Variable, with a metric-matched Arial fallback. Body text never goes below `text-xs`. Numbers in counts and dates use `tabular-nums`. Inputs are `text-base` on phones (prevents iOS zoom) and `md:text-sm`.

## 3. Spacing and layout

- 4 px scale. Page padding `p-4 md:p-6`. Section gap `gap-6` (`md:gap-8` on the dashboard). Card padding `p-4`, `p-5` for directory cards.
- Content width: dashboards and directories `mx-auto max-w-6xl`; forms and reading text `max-w-3xl`; settings panels `max-w-xl`.
- Breakpoints: `md` 768 px switches bottom bar ↔ sidebar (the sidebar's JS breakpoint is now `max-width: 767px` to match); `lg` 1024 px for two-column lists and the hero illustration.
- Fixed bottom elements on phones: only `MobileBottomNav`. Content already has `pb-20`. Use `env(safe-area-inset-*)` for anything fixed.

## 4. Radius and elevation

| Radius         | Use                                                         |
| -------------- | ----------------------------------------------------------- |
| `rounded-md`   | Inputs, selects, buttons, table action links                |
| `rounded-xl`   | Admin panels and table wrappers                             |
| `rounded-2xl`  | Employee cards, search fields, empty states                 |
| `rounded-3xl`  | Dashboard hero, tiles, news banner                          |
| `rounded-full` | Chips, avatars, launcher circles, "Open" pill, icon buttons |

Elevation is flat. Cards are tinted, not shadowed. Shadows only for things that float: the bottom bar, the raised Services button, popovers and dialogs, the login card.

## 5. Icons

Phosphor only: `import { PhStar as Star } from '@phosphor-icons/vue'`. `regular` weight by default, `fill` for active and selected states, `duotone` for large tile and system icons. Size `size-4` inline, `size-5`/`size-6` in buttons and lists, `size-7` in the launcher, `size-10` on tiles. Decorative icons get `aria-hidden="true"`. Administrator-chosen system icons go through `systemIcon()` in `lib/systemIcons.ts`.

## 6. Components

Reuse these before writing new markup.

| Need                              | Component                                                                                                          | Notes                                                                                                                                                                   |
| --------------------------------- | ------------------------------------------------------------------------------------------------------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Page title + one-line description | `Heading`                                                                                                          | Default variant is the page `h1`; `variant="small"` is an `h2` section                                                                                                  |
| Button                            | `ui/button`                                                                                                        | Variants `default`, `outline`, `secondary`, `ghost`, `destructive`, `link`. Default 40 px; 48 px on touch screens (`pointer-coarse`); `lg` 48 px; presses scale to 0.96 |
| Text input                        | `ui/input`                                                                                                         | 40 px, `text-base md:text-sm`, border `input`                                                                                                                           |
| Select                            | `NativeSelect`                                                                                                     | Native `<select>` styled like `ui/input` (40 px, 16 px text on phones); `v-model` and attributes pass through                                                           |
| Label                             | `ui/label`                                                                                                         | Every field has one                                                                                                                                                     |
| Field error                       | `InputError`                                                                                                       | `<p role="alert">`; pass `for="field-id"` to set `aria-invalid` + `aria-describedby` on the field                                                                       |
| Checkbox                          | `ui/checkbox`                                                                                                      |                                                                                                                                                                         |
| Card for a system                 | `ApplicationCard`                                                                                                  | Favourite toggle (pending-safe) + one "Open" action                                                                                                                     |
| Launcher icon                     | `ServiceShortcut`                                                                                                  | Round tile, single-line label with ellipsis, "new" dot or count badge                                                                                                   |
| List of announcements             | `AnnouncementCard`                                                                                                 | Unread dot, category badge, date                                                                                                                                        |
| Status or category value          | `StatusBadge`                                                                                                      | See §1                                                                                                                                                                  |
| Empty list                        | `EmptyState`                                                                                                       | Always say why it is empty and what to do                                                                                                                               |
| Confirmation                      | `ConfirmAction`                                                                                                    | Wrap the trigger button; emits `confirm(done)`. Use for destructive or wide-reaching actions                                                                            |
| Dialog                            | `ui/dialog`                                                                                                        | Prefer inline UI; dialogs for confirmation and focused setup (2FA)                                                                                                      |
| Toast                             | vue-sonner via `lib/flashToast.ts`                                                                                 | Server flashes `toast: { type, message }`; never build toasts by hand                                                                                                   |
| Loading                           | `ui/spinner` in buttons while `processing`; `ui/skeleton` or an `animate-pulse` block for deferred content         | Disable the button while submitting                                                                                                                                     |
| Pagination                        | `Pager`                                                                                                            | 40 px links, focus ring, total count                                                                                                                                    |
| Filter chips                      | Pattern in `systems/Index.vue`                                                                                     | `role="group"` + `aria-label`, `aria-pressed` buttons, `h-10 rounded-full`                                                                                              |
| Alerts                            | `ui/alert`, `AlertError`                                                                                           |                                                                                                                                                                         |
| Navigation                        | `AppSidebar` + `NavMain` (desktop), `MobileBottomNav` (phone), `useAdminNav()` for permission-filtered admin links |                                                                                                                                                                         |

## 7. Interaction states

Every interactive element needs:

- **Hover**: tint change (`hover:bg-muted`, `hover:bg-primary/90`).
- **Focus**: `focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none` (inset ring inside scrolling strips).
- **Active**: `active:scale-95` on tappable tiles and pills.
- **Disabled**: `disabled:opacity-50`/`60` and `pointer-events-none`; disabled tiles render as `div` with `aria-disabled`.
- **Selected**: `aria-pressed` or `aria-current`, never colour alone.

## 8. Writing

- One verb pair for authentication: **Sign in / Sign out**.
- One name per place: **Services** (where systems are listed), **Updates** (where announcements are read), **Help**.
- Mark required fields by adding `data-mark-required` to the `<form>`; labels of required controls get " (required)".
- Buttons name their action ("Create account", "Register system", "Open").
- Say what a setting does **not** do when users might assume it does.
- Empty states explain the cause and the next step.
- Never put employee data, permissions or system URLs in frontend files; they come from the server as Inertia props.

## 9. For future university systems

A university system that wants to look like part of CPSU ONE should copy §1 tokens (light and dark), the type roles in §2, the radius roles in §4 and Phosphor icons. It must not copy the CPSU ONE seal treatment or call itself CPSU ONE. Systems opened in the in-app viewer get the CPSU ONE frame for free; their own pages only need to avoid clashing colours.
