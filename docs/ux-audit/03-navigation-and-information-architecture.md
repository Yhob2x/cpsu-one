# 03 – Navigation and Information Architecture

Part of the [UX/UI audit](01-ux-audit-report.md).

## Current structure

Navigation is permission-aware: admin links come from `composables/useAdminNav.ts`, filtered by `usePermissions().can()`; the server enforces the same permissions. The systems an employee sees are filtered on the server by authorization.

**Desktop and tablet (≥ 768 px): sidebar**

```
CPSU ONE (seal + name)            → Dashboard
Employee
  Dashboard                        /dashboard
  University Systems               /systems
  Announcements                    /announcements
  My Profile                       /settings/profile
Administration (only with permission)
  Employees                        /admin/users          users.manage
  Campuses & Offices               /admin/organization   organization.manage
  System Directory                 /admin/systems        systems.manage
  Manage announcements             /admin/announcements  announcements.manage
  Audit Logs                       /admin/audit-logs     audit.view
Footer: user menu → Settings, Sign out
```

**Phones (< 768 px): bottom bar**

```
Home  ·  Favorites  ·  (Services, raised)  ·  Updates  ·  Account
/dashboard  /systems?favorites=1  /systems  /announcements  /settings/profile
```

On phones the Account page carries the Settings links, the permission-filtered admin links and Sign out, so administrators can reach everything without a sidebar.

## Compared with the brief's suggested structure

| Brief                                                           | CPSU ONE                                                       | Assessment                                                                                                                                                                                         |
| --------------------------------------------------------------- | -------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Dashboard                                                       | Dashboard / Home                                               | Matches                                                                                                                                                                                            |
| My Services                                                     | University Systems / Services                                  | Matches in function; the naming is split (see below)                                                                                                                                               |
| My Profile                                                      | My Profile (sidebar) / Account (phone)                         | Matches                                                                                                                                                                                            |
| Notifications                                                   | Announcements                                                  | No notifications module exists (docs/17 L8). The bottom bar called the page "Notifications"; now "Updates"                                                                                         |
| University Services: HR, Faculty, Procurement, DocTrack, Supply | One directory of registered systems with category filter chips | Better than fixed nav entries: categories come from data, and employees see only what they may open. Hard-coding five service links into the nav would show services to people who cannot use them |
| Settings                                                        | Settings (user menu, Account page)                             | Matches                                                                                                                                                                                            |
| Help and Support                                                | Missing                                                        | Gap (P2-22). Not added, because there is no help content or helpdesk to link to; inventing one would be a dead end                                                                                 |
| Sign Out                                                        | User menu (desktop), Account page (phone)                      | Matches; wording unified to "Sign out"                                                                                                                                                             |

## eGovPH principles, translated

| eGovPH principle                | How CPSU ONE applies it                                                                                      | Gap                                                                                                                                                 |
| ------------------------------- | ------------------------------------------------------------------------------------------------------------ | --------------------------------------------------------------------------------------------------------------------------------------------------- |
| One front door to many services | Single sign-in; every system opens through the audited launch route, in-app or in a new tab                  | —                                                                                                                                                   |
| Service discovery first         | Search on the dashboard and directory; launcher row of 4 systems plus "More"; category chips                 | Search matches a system's name, code and description; a task word ("payslip", "leave") finds a system only if its description happens to contain it |
| Simple navigation               | Five-item bottom bar with a raised centre "Services" action; four employee sidebar links                     | Naming split (below)                                                                                                                                |
| Clear hierarchy                 | One page title per page (`h1`, fixed in this pass), short description, one primary action                    | —                                                                                                                                                   |
| Mobile-first                    | The phone dashboard has its own header and layout; safe-area handling                                        | Admin tables are not phone-first (P2-16)                                                                                                            |
| Trust                           | Official seal, "Official CPSU Employee Platform", plain statements of what each setting does and does not do | —                                                                                                                                                   |

## Findings

### Fixed

1. **No navigation at 768 px (P1-1).** The sidebar's phone mode used `max-width: 768px` while the bottom bar hides from 768 px up. On an iPad in portrait both disappeared, leaving only a small menu icon. One-character fix in `components/ui/sidebar/SidebarProvider.vue` (`767px`).
2. **"Notifications" label (P2-3).** It promised a feature that does not exist. Now "Updates", matching the dashboard tile ("Unread updates").
3. **Phone header duplicating the page title (P2-2).** With one breadcrumb the phone header showed only that crumb, a non-link that repeats the page `h1`. It is now hidden on phones when there is a single crumb. Deeper pages (two or more crumbs) keep it.
4. **Category filter announced as tabs (P2-1).** Now a labelled group of pressed buttons, matching the directory's filter chips.
5. **Sign-in vocabulary (P2-4).** One verb pair throughout: "Sign in" / "Sign out".

### Fixed in round 2

1. **One name per place (P2-14, P2-15).** The place where systems are listed is **Services** everywhere (sidebar, page title, breadcrumbs, viewer back button, dashboard "More"). Where employees read announcements is **Updates** everywhere (sidebar, bottom bar, page title, breadcrumbs, dashboard section). The items are still called announcements, and administrators keep "Manage announcements". Lowercase "university systems" stays in descriptive text.
2. **Dashboard redundancy (P2-23).** The "All services" tile is gone; the two remaining tiles (Updates, Favorites) sit side by side. The news banner is 4:1 from `lg`, so "Your services" rises on laptops. docs/20 updated.
3. **Help (P2-22).** A Help page (`/help`) renders docs/18: Part A for everyone, Part B only for users with an administration permission. Linked from the sidebar and from the phone Account page.

### Remaining

1. **No administrative overview.** Admin landing is a list of five pages. An admin dashboard is a feature, not a UX fix; listed in the roadmap.
