# 04 – Accessibility Audit (WCAG 2.2 AA)

Part of the [UX/UI audit](01-ux-audit-report.md). Target: WCAG 2.2 level AA.

Evidence: source review of every page and component; in-page scripts on the rendered app measuring headings, landmarks, accessible names, tab order and target sizes; computed contrast ratios. **Not tested:** a real screen reader (NVDA, VoiceOver, TalkBack), 200 % zoom and text-spacing overrides, Windows high-contrast mode. A pass with NVDA and TalkBack is the first item in the [roadmap](07-improvement-roadmap.md).

## Status by success criterion

| SC             | Criterion                | Before   | After   | Notes                                                                                                                                     |
| -------------- | ------------------------ | -------- | ------- | ----------------------------------------------------------------------------------------------------------------------------------------- |
| 1.1.1          | Non-text content         | Pass     | Pass    | Seal has alt text; decorative icons and art are `aria-hidden`; icon-only buttons have `aria-label`                                        |
| 1.3.1          | Info and relationships   | **Fail** | Pass    | No `h1` on 9 pages (fixed); forms use `<label>`, `fieldset`/`legend`                                                                      |
| 1.4.3          | Contrast (text)          | **Fail** | Pass    | Green success text 3.30:1 and theme-switcher labels 4.35:1 (fixed)                                                                        |
| 1.4.11         | Non-text contrast        | **Fail** | Partial | Field borders 1.44:1 → 3.19:1 (fixed). Filled favourite star 1.49:1 remains (P2-13)                                                       |
| 1.4.4 / 1.4.10 | Resize / reflow          | Partial  | Partial | Pages reflow to 360 px without horizontal scroll; admin tables scroll inside their own container (allowed for data tables)                |
| 2.1.1          | Keyboard                 | Pass     | Pass    | All controls are native buttons and links or reka-ui primitives                                                                           |
| 2.4.1          | Bypass blocks            | **Fail** | Pass    | "Skip to main content" added                                                                                                              |
| 2.4.3          | Focus order              | **Fail** | Pass    | Positive `tabindex` on login removed                                                                                                      |
| 2.4.6          | Headings and labels      | **Fail** | Pass    | See 1.3.1                                                                                                                                 |
| 2.4.7          | Focus visible            | Partial  | Pass    | Focus rings added to pagination, admin "Manage" links, audit tabs, theme switcher; most other controls already had `focus-visible:ring-2` |
| 2.4.11         | Focus not obscured (min) | Pass     | Pass    | Fixed bottom bar is 64 px; page bottoms are padded `pb-20`                                                                                |
| 2.5.8          | Target size (min 24 px)  | Pass     | Pass    | All measured targets ≥ 24 px; inputs, pagination and admin links raised to 40 px                                                          |
| 3.3.1          | Error identification     | Partial  | Partial | Errors are now announced (`role="alert"`); they are not yet linked to their field (P2-12)                                                 |
| 3.3.2          | Labels or instructions   | Partial  | Partial | Every field is labelled; required fields are not marked in admin forms (P2-18)                                                            |
| 4.1.2          | Name, role, value        | **Fail** | Pass    | Theme switcher state now `aria-pressed`; dashboard filter no longer misuses `role="tab"`                                                  |
| 4.1.3          | Status messages          | Partial  | Partial | Flash toasts via vue-sonner (announced); field errors announced; success text on login is plain text                                      |

## Fixes made

| Fix                                                                                                                                                               | File                                                             |
| ----------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------- |
| `Heading` renders `h1` for the page title and `h2` for sections. Settings pages drop their hidden `h1`s, so "Settings" is the page `h1` and each panel is an `h2` | `components/Heading.vue`, `pages/settings/*.vue`                 |
| Skip link, first in tab order; `<main id="main-content" tabindex="-1">`                                                                                           | `layouts/app/AppSidebarLayout.vue`                               |
| Removed `tabindex="1"`–`"5"` from login. Email is no longer auto-focused when Google sign-in is offered, so the primary method is not skipped                     | `pages/auth/Login.vue`                                           |
| Success messages `text-green-600` → `text-primary`                                                                                                                | Login, ForgotPassword, VerifyEmail, Profile, TwoFactorSetupModal |
| `--input` `#cfdbc9` → `#839580` (light, 3.19:1), `#33463a` → `#627a65` (dark, 3.74:1)                                                                             | `resources/css/app.css`                                          |
| `InputError` renders `<p role="alert">` only when there is a message                                                                                              | `components/InputError.vue`                                      |
| Theme switcher: `role="group"`, `aria-label="Theme"`, `aria-pressed`, tokens instead of neutral greys, 40 px targets, focus ring                                  | `components/AppearanceTabs.vue`                                  |
| Dashboard category filter: `role="group"` with `aria-pressed` buttons instead of tabs without panels                                                              | `pages/Dashboard.vue`                                            |
| Audit-log type links get `aria-current="page"`                                                                                                                    | `pages/admin/audit/Index.vue`                                    |

## Verified after the fixes

- Systems, Announcements, every admin page and Settings each have exactly one `h1`.
- The skip link is the first focusable element and targets `<main>`.
- Login: no positive `tabindex`; tab order is seal → Google sign-in → passkey → email → password.
- No console errors on the pages checked.

## Fixed in round 2

- **P2-12:** `InputError` takes a `for` prop. It gives the error an id and sets `aria-invalid` and `aria-describedby` on the field, and removes them when the error clears. Used on every field with an id (admin forms, auth pages, settings). Checked in the browser: an empty "Add campus" submit sets `aria-invalid="true"` and `aria-describedby="campus-code-error"`. Not linked: the 2FA code (the OTP widget has no single input), passkey errors (no field) and the role checkboxes.
- **P2-13:** new token `gold-strong` (`#a07c00` light, 3.3:1 on the card tint; `#f5c400` dark) for the filled favourite star.
- **P2-18:** forms with `data-mark-required` add " (required)" after the label of every required control (CSS in `app.css`). On all four admin forms.
- **P2-24:** in-app viewer tabs use a roving tabindex; Left/Right arrows, Home and End move between tabs.

## Remaining work

1. **Screen-reader pass.** NVDA + Chrome on Windows and TalkBack on Android, covering sign-in, opening a system, reading an announcement and creating an employee account.
