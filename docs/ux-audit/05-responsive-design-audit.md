# 05 – Responsive Design Audit

Part of the [UX/UI audit](01-ux-audit-report.md).

Tested in Chrome device emulation (touch enabled) at the brief's widths. Emulation proves layout, not real-device gestures; the carousel swipe and the in-app viewer were not tested on a physical phone.

## Layout model

| Width            | Navigation                                                                                | Content                                                      |
| ---------------- | ----------------------------------------------------------------------------------------- | ------------------------------------------------------------ |
| < 768 px         | Fixed bottom bar (5 items, raised centre "Services"); dashboard has its own sticky header | Single column, `p-4`, `pb-20` clears the bottom bar          |
| ≥ 768 px         | Collapsible inset sidebar (icon rail when collapsed)                                      | Employee pages `max-w-6xl` centred; admin pages full width   |
| ≥ 1024 px (`lg`) | Sidebar                                                                                   | Dashboard hero illustration appears; lists go to two columns |

## Results by viewport

| Viewport                     | Before                                                                                                                                            | After                                                                                                 |
| ---------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------- |
| **360 px** (small phone)     | No page-level horizontal scroll. Dashboard shortcut labels overflowed their columns (SNOWTICKETING 103 px in a ~62 px column; DOCTRACK 67 px)     | Labels fit or end in an ellipsis on one line; DOCTRACK fits at 11 px. No page-level horizontal scroll |
| **390 px** (phone)           | Shortcut labels ran together ("HRIS SNOWTICKETING More"). Every page except the dashboard opened with a 64 px header bar repeating the page title | Labels separated; the repeated header is gone when there is a single breadcrumb                       |
| **768 px** (tablet portrait) | **No visible navigation**: the sidebar switched to its hidden phone sheet at ≤ 768 px while the bottom bar hid at ≥ 768 px                        | Sidebar visible                                                                                       |
| **1366 px** (laptop)         | Works. "Your services" starts about 1,250 px down (hero, context strip, search, launcher, 3:1 news banner)                                        | Unchanged by design (docs/20); see P2-23                                                              |
| **1440 px** (desktop)        | Employee pages capped at `max-w-6xl`; admin tables stretch across the full width                                                                  | Unchanged; P2-19                                                                                      |

## Touch targets

Measured on the dashboard at 360 px: every interactive element is at least 24 × 24 px (WCAG 2.5.8). Below the project's own 40 px rule before this pass: inputs and native selects (36 px), pagination links (32 px), admin "Manage" links (text height), audit-log tabs (about 28 px), theme-switcher buttons (about 32 px), news "View all" and "View all services" links (36 px, with extra vertical hit area from negative margins).

Raised to 40 px in this pass: inputs, admin selects, pagination, admin "Manage" links, audit tabs, theme switcher. Buttons (`Button` default 36 px) are unchanged; see P2-20.

## Forms on phones

- The Systems search field was `text-sm` (14 px). iOS Safari zooms the page when focusing a field under 16 px. Now `text-base` on phones, `text-sm` from `md` up. Shared `Input` already used `text-base md:text-sm`.
- The login card is long on phones because of the demo-accounts panel, which appears **only in local development**. Production sign-in fits in about one and a half screens.

## Tables

| Table                 | Phone behaviour                                                                                                                                                          |
| --------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Employees             | Hides "Campus / Office" and "Roles" columns below `md` and shows the office under the name. Good pattern                                                                 |
| System directory      | Round 2: Owner office, Access and Integration hidden below `md`; access and integration shown under the name. Fits at 360 px                                             |
| Audit logs            | Round 2: Subject (shown under the action), Details, IP and Browser hidden below `md`; dates wrap. About 35 px of sideways scroll remains at 360 px for long action names |
| Announcements (admin) | Not measured at 360 px                                                                                                                                                   |

Horizontal scrolling inside a table container is acceptable for dense admin data (WCAG 1.4.10 exempts content that needs two-dimensional layout), but administrators who work from phones would be better served by the Employees pattern. Recorded as P2-16.

## Remaining

1. Test on real devices: one small Android phone (360 px), one iPhone, one iPad in portrait. Check the carousel swipe, the in-app viewer iframe height (`min-h-[70dvh]`) and safe-area insets on a notched phone.
