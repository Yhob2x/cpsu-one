# 02 – Visual Design Audit

Part of the [UX/UI audit](01-ux-audit-report.md). Findings come from the source and from screenshots at 360, 390, 768 and 1366 px.

## Overall

CPSU ONE looks like an institutional service platform, not a generic admin template. The official seal, forest green, a restrained gold and soft category tints give it a clear identity. On employee pages decoration rarely competes with content. The main visual weakness is that the employee side and the administration side speak two slightly different visual dialects (see "Consistency").

## Typography

| Item               | Finding                                                                                                                                                                    |
| ------------------ | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Family             | SF on Apple devices, Inter Variable elsewhere, with an Arial fallback matched to Inter's metrics so text does not jump while the font loads. Appropriate for a product UI. |
| Scale              | Tailwind's fixed rem scale: `text-2xs` (11 px, tab-bar labels only), `xs`, `sm`, `base`, `lg`, `xl`, `3xl`. No fluid type, which is right for a task UI.                   |
| Page titles        | `text-xl font-semibold` through `Heading`. Before this audit they were `h2` elements; now `h1` (see 04).                                                                   |
| Dashboard greeting | `text-3xl font-bold text-primary`, the only display-size text. It is the one moment of warmth and earns it.                                                                |
| Weights            | 400 body, 500 labels and buttons, 600 headings, 700–800 for the greeting and the CPSU ONE wordmark. Consistent.                                                            |
| Wrapping           | `text-wrap: balance` on h1–h3 and `pretty` on paragraphs, set globally. Good.                                                                                              |
| Issue              | Admin table headers use `uppercase text-xs`, a style used nowhere else. Minor.                                                                                             |

## Colour and contrast

Measured ratios (WCAG 2.x):

| Pair                                                        | Ratio              | Verdict                                                 |
| ----------------------------------------------------------- | ------------------ | ------------------------------------------------------- |
| `muted-foreground` on white / muted / brand-soft            | 6.93 / 5.93 / 5.68 | Pass                                                    |
| `muted-foreground` on the sage sidebar                      | 4.60               | Pass, narrowly                                          |
| `primary` on `brand-soft`                                   | 8.90               | Pass                                                    |
| `primary-foreground` on `primary` (buttons)                 | 10.07              | Pass                                                    |
| `gold-foreground` on `gold` ("ONE" pill)                    | 9.26               | Pass                                                    |
| `text-green-600` success messages                           | **3.30**           | **Fail**; fixed, now `text-primary` (10:1+)             |
| Field border `--input` on white                             | **1.44**           | **Fail** (1.4.11); fixed, `#839580` = 3.19              |
| Field border, dark theme                                    | ~1.6               | **Fail**; fixed, `#627a65` = 3.74                       |
| Theme switcher, unselected (`neutral-500` on `neutral-100`) | **4.35**           | **Fail**; fixed with tokens                             |
| Filled favourite star (gold) on card tint                   | 1.49               | Fail for a state indicator; remaining (P2-13)           |
| Carousel inactive dot (`primary/25`)                        | 1.58               | Weak; width also marks the active dot. Remaining (P3-3) |
| Dark-theme `muted-foreground` on background / card          | 7.89 / 7.02        | Pass                                                    |

Gold is never used as text on white, as docs/09 requires. Hard-coded colours remain in `StatusBadge` (emerald/amber/red, deliberate semantic tones that pass contrast), one amber warning on the dashboard, and `InputError` (`red-600`, 4.83:1, passes).

## Spacing, radius, elevation

- **Spacing** follows Tailwind's 4 px scale. Page padding is `p-4 md:p-6` everywhere; section gaps `gap-6`/`gap-8`; card padding `p-4`/`p-5`. Consistent.
- **Radius**: five values in use: `rounded-md` (inputs, buttons), `rounded-xl` (admin panels, tables), `rounded-2xl` (employee cards), `rounded-3xl` (dashboard hero and tiles), `rounded-full` (chips, avatars, shortcuts). Each has a role, but `xl` versus `2xl` splits admin from employee pages for no functional reason.
- **Elevation** is almost flat: shadows only on the login card, the mobile bottom bar and the raised Services button. That matches the "functionality over decoration" brief. The login card's `shadow-xl shadow-primary/5` is the one soft decorative shadow and is acceptable on a single-purpose page.

## Icons

Phosphor throughout, regular weight for navigation, `duotone` on dashboard tiles and system icons, `fill` for active bottom-bar items and the favourite star. Consistent. Decorative icons carry `aria-hidden`. The brief's Lucide suggestion was not adopted; see the decisions section in 01.

## Hierarchy and density

- **Dashboard (phone):** clear. Greeting, context strip, search, launcher, news, tiles, list. Density is comfortable.
- **Dashboard (1366 × 768):** the hero card (about 190 px), context strip, search, launcher and a 3:1 news banner (about 350 px) push "Your services", the list most people act on, to about 1,250 px from the top. Opening a service is still one tap away through the launcher row, so this is a P2 cost, not a blocker. The order is deliberate (docs/20).
- **Systems directory:** strong. Icon, name, category and code, description, one primary "Open" button per card.
- **Admin pages:** tables with a heading, a one-line explanation and one primary action. Information-dense, which suits administrators.

## Consistency

| Pattern          | Employee pages                          | Admin pages                                                    |
| ---------------- | --------------------------------------- | -------------------------------------------------------------- |
| Cards and panels | Borderless `bg-muted/60`, `rounded-2xl` | Bordered, `rounded-xl`                                         |
| Content width    | `max-w-6xl` centred                     | Full width, so tables stretch on wide screens                  |
| Selects          | n/a                                     | Native `<select>` with one class string copied into four pages |
| Primary action   | Rounded-full green pill ("Open")        | Default `Button` (rounded-md)                                  |

Fixed in this pass: the dashboard's "Your services" rows were the only bordered white boxes on the employee side; they now use the borderless tint like every other card. The admin/employee split is documented as P2-19 in the [roadmap](07-improvement-roadmap.md).

## Decorative elements

`HeroIllustration.vue` (a neutral campus scene, labelled in code as not official artwork) shows only at `lg` and up and is `aria-hidden`. It is the only illustration. No gradients apart from the login background wash and the photo scrim on news slides, which is functional: it keeps white text readable on any photo. No glassmorphism apart from `backdrop-blur` on the bottom bar and the sticky phone header, where it keeps content legible as it scrolls underneath.
