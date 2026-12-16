# CPSU ONE: End-to-End UX Audit

Audit date: 16 December 2026. Builds on the accessibility and visual audit of 14 December ([01-ux-audit-report.md](01-ux-audit-report.md)), whose P1 to P3 findings are fixed. This pass looks at **whole journeys**: steps, repetition, dead ends, names, and the hand-off between CPSU ONE and the systems it embeds.

Companion documents: [UX_WORKFLOW_OPTIMIZATION.md](UX_WORKFLOW_OPTIMIZATION.md) (before/after journeys) · [design.md](../../design.md) (design system) · [UX_IMPLEMENTATION_REPORT.md](UX_IMPLEMENTATION_REPORT.md) (what changed, test results).

## Method

1. Read every route (`routes/web.php`, `routes/settings.php`), the app shell (`AppHeaderLayout`, `AppHeader`, `MobileBottomNav`, `useAdminNav`, settings layout), every employee page, the admin pages' titles and navigation, and the controllers behind sign-in (`GoogleLoginController`), launching (`SystemDirectoryController`) and settings.
2. Walked each journey below and counted the steps.
3. Checked the running app in Chrome at 1366 × 768 and 390 × 844 as an administrator account (details in the implementation report).

## What the app is made of

| Layer                     | What it contains                                                                                                                   | Audit scope                                     |
| ------------------------- | ---------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------- |
| CPSU ONE shell            | Top bar (all sizes; replaced by the dashboard's own header on phones), bottom bar (phones), account menu, Admin menu by permission | Full                                            |
| CPSU ONE pages            | Dashboard, Services, in-app viewer, Updates, Help, Account (Profile, Security, Appearance), sign-in pages, 4 admin areas           | Full                                            |
| Embedded systems (iframe) | "CPSU ONE sign-in" systems open in the in-app viewer through the audited `/systems/{id}/launch` route with a signed one-click link | Frame only. Contents and launch route protected |
| Linked systems (new tab)  | Other systems open in a new browser tab through the same launch route                                                              | Entry point only                                |
| Backend                   | Google + HRIS sign-in, SSO signing, access rules, audit log                                                                        | Read only. Not changed                          |

## Journey summary

Steps are what the employee does, counted from the start of the journey.

| #   | Journey                      | Steps today                                                     | Verdict                                                                                                   |
| --- | ---------------------------- | --------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------- |
| 1   | Accessing CPSU ONE           | Open the address → dashboard (or sign-in)                       | Good. `/` goes straight to the dashboard                                                                  |
| 2   | Google sign-in               | Sign in with Google → pick account → back on the page asked for | Good. `hd` limits Google's chooser to CPSU accounts; `redirect()->intended`; the session is remembered    |
| 3   | First-time use               | Same as 2: HRIS creates the account at first sign-in            | Good. No registration form, no profile to fill in                                                         |
| 4   | Dashboard orientation        | Read greeting, services grid, updates                           | Good, with a repeated link (M-2) and an unhelpful empty state (M-5)                                       |
| 5   | Discovering systems          | Dashboard search or Services → filter chips or search           | Good. Labels mixed "services" and "systems" (M-4)                                                         |
| 6   | Moving between modules       | Top bar / bottom bar on every page                              | Good. Admin labels differ from their pages (M-1)                                                          |
| 7   | Opening an embedded system   | One tap → viewer, signed in by one-click link                   | Good. **Refresh or bookmark reopened the wrong system** (H-2)                                             |
| 8   | Returning to CPSU ONE        | Top bar, bottom bar or Back to Services; tabs stay open         | Good                                                                                                      |
| 9   | Profile and account settings | Avatar → My profile; phone: Account                             | **Dead end at Security for Google sign-in** (H-1); three names for one place (M-1); misleading copy (M-3) |
| 10  | Signing out                  | Account menu → Sign out (one click, no confirmation)            | Good                                                                                                      |

## Findings

Severity: **Critical** blocks a task · **High** creates work or confusion · **Medium** reduces usability or consistency · **Low** minor.

### Critical

None. Every journey can be completed.

### High

| ID  | Journey | Finding                                                                                                                                                                                                                                                                                                                                                                                                    | Status                                                                                             |
| --- | ------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------- |
| H-1 | 9       | **Dead end at Account → Security.** The route requires a recent password confirmation (`RequirePassword`). Employees who signed in with Google, which is nearly everyone, have a random password nobody knows and no passkey (passkeys are added on the Security page itself). The confirm page is in the auth layout, with no top bar or bottom bar, and it did not say why it was asking or how to leave | Fixed: plain explanation and "Back to my account" link. Policy question open (see Recommendations) |
| H-2 | 7       | **The viewer's address did not follow the selected tab.** With two systems open, picking the first left the address on the second, so refresh, a bookmark or a shared link reopened the wrong system. The code carried a `shortcut:` note about it                                                                                                                                                         | Fixed                                                                                              |

### Medium

| ID  | Journey | Finding                                                                                                                                                                                                                                                                                                                                           | Status                                     |
| --- | ------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------ |
| M-1 | 6, 9    | **One place, several names.** Admin menu "Manage announcements" opened a page titled "Announcements" with the tab "Manage Announcements"; "System Directory" / "System directory"; "Audit Logs" / "Audit logs". The account area was "Account" (bottom bar), "Settings" (page heading) and "My Profile" / "My profile"                            | Fixed: one name per place, sentence case   |
| M-2 | 4       | **Dashboard "More" repeated "View all".** Both open Services. When the employee has 7 systems or fewer, every system is already in the grid and "More" adds nothing                                                                                                                                                                               | Fixed: "More" only when systems are hidden |
| M-3 | 9       | The account heading said "Manage your profile and account settings", but the profile is read-only (HRIS maintains it)                                                                                                                                                                                                                             | Fixed                                      |
| M-4 | 5       | Services page: visible title "Services" but screen-reader labels "Search systems", "Filter systems", "No systems found"; the dashboard search says "Search services". Description "Click one to go straight in" is wrong on touch screens                                                                                                         | Fixed                                      |
| M-5 | 3, 4    | Dashboard empty state "No services assigned yet. Systems you are authorized to use will appear here." did not say what to do. The Services page did                                                                                                                                                                                               | Fixed: names the administrator             |
| M-6 | all     | **Design rules and code disagreed.** Dashboard section gaps 40/56 px (off the spacing scale; design.md said 32), dashboard search 44 px (below the 48 px touch rule; design.md said 56), a launcher grid and a "service rows" grid that no longer exist. docs/20 still described a sidebar, a menu button, a favorites row and removed components | Fixed (code and docs)                      |

### Low

| ID  | Finding                                                                                                                                             | Status                                                                   |
| --- | --------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------ |
| L-1 | Account menu "My profile" used a gear (settings) icon                                                                                               | Fixed: user icon                                                         |
| L-2 | On phones the welcome card's "Office and campus are not on record yet. Contact your CPSU ONE administrator." is cut at two lines                    | Open                                                                     |
| L-3 | "New" shows on every system created in the last 14 days, so a new directory shows a badge on almost every tile and the badge stops meaning anything | Open: needs a product decision (e.g. "not opened yet")                   |
| L-4 | On phones the viewer stacks the top bar, its own toolbar and the bottom bar: about 160 px of 844 px before the system starts                        | Open: a viewer-specific layout is a larger change next to protected code |

## Redundancy review

Every repeated element was checked and given one of the decisions the brief asks for.

| Redundancy                                                         | Decision         | Why                                                                                                     |
| ------------------------------------------------------------------ | ---------------- | ------------------------------------------------------------------------------------------------------- |
| Dashboard "More" tile and "View all" both open Services            | **Simplified**   | "More" appears only when the grid had to leave systems out                                              |
| Phone dashboard bell and bottom-bar Updates both open Updates      | **Retained**     | The bell carries the unread dot; the bottom bar does not                                                |
| Dashboard search and Services search                               | **Retained**     | Same search; the dashboard one hands off to Services with the query, so nothing is typed twice          |
| Three names for the account area; two spellings of each admin page | **Consolidated** | One name per place (design.md §G table)                                                                 |
| Top bar "Dashboard" and seal both go home                          | **Retained**     | Standard pattern; the seal is the expected home link                                                    |
| Password confirmation before Security, 2FA and passkey changes     | **Retained**     | Security requirement; the page now explains itself and has a way back                                   |
| Confirmation before deleting an announcement or deactivating       | **Retained**     | Destructive or wide-reaching                                                                            |
| Sign-out, favorites, filters                                       | Already minimal  | No confirmation dialogs; one click each                                                                 |
| Profile data entry                                                 | Already removed  | Name, email, office and campus come from HRIS; employees never type them                                |
| Repeated sign-in to university systems                             | Already removed  | Signed one-click links from the launch route; the Google session covers systems that use Google sign-in |
| Returning to the dashboard to switch systems                       | Already removed  | Top and bottom bars on every page; the viewer keeps several systems open as tabs                        |

## Visual consistency

Covered in depth by the 14 December audit ([02](02-visual-design-audit.md)). This pass found only the spacing and size drift in M-6 and the icon in L-1. Cards, buttons, inputs, radii and colours follow design.md.

## Recommendations

1. **Decide how Google-only employees confirm their identity** (H-1; backend change, needs approval). Options: (a) let them re-confirm with Google instead of a password; (b) hide Security for accounts that have never set a password; (c) leave as is, since password, 2FA and passkeys only protect the administrators' password sign-in. Today's fix makes (c) understandable; it does not change the policy.
2. **Decide what "New" means** (L-3): "added in the last 14 days and not opened by you" would keep the badge meaningful.
3. **Set `CPSU_SUPPORT_CONTACT`** so Profile and Help name a real office instead of "your CPSU ONE administrator" (carried over from [07](07-improvement-roadmap.md)).
4. **Screen-reader pass** with NVDA and TalkBack (carried over from 07).
5. Consider a full-height phone viewer (L-4) once the viewer's protected rules allow a layout option.
