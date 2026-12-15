# 16 – Changelog

## Purpose

Records notable changes to CPSU ONE, newest first, so administrators and developers know what changed in each version.

## Scope

Covers application code, database schema, configuration and documentation. The format follows [Keep a Changelog](https://keepachangelog.com/). Versions follow semantic versioning once releases are tagged.

## Procedure

Add an entry under **Unreleased** with every merged change. When tagging a release, rename **Unreleased** to the version and date, then start a new **Unreleased** section.

## [Unreleased]

### Changed (UX/UI audit, 2026-12-14)

Frontend only; details and remaining issues in [docs/ux-audit](ux-audit/01-ux-audit-report.md).

- **Navigation:** the sidebar now shows at exactly 768 px (iPad portrait), where neither it nor the bottom bar used to appear. The bottom bar's "Notifications" is now "Updates" (there is no notifications module yet). On phones, pages with a single breadcrumb no longer show a header that repeats the title.
- **Accessibility:** one `h1` per page (`Heading`), a "Skip to main content" link, natural tab order on the sign-in page, field errors announced to screen readers, form-field borders at 3:1 contrast, success messages at full contrast, theme switcher exposes its selected option.
- **Dashboard:** launcher labels stay on one line inside their column; the category filter is a button group; "Your services" rows use the standard card tint.
- **Wording:** "Sign in" / "Sign out" everywhere.
- **Forms and admin:** inputs, selects, pagination and admin row links are 40 px; deactivating a campus asks for confirmation; the favourite button ignores a second tap while saving.

### Changed (UX/UI audit round 2, 2026-12-14)

- **Names:** the systems page is **Services** and the announcements page is **Updates** everywhere (sidebar, bottom bar, titles, breadcrumbs, dashboard).
- **Help:** new `/help` page built from docs/18 (administrator part only for administrators), linked in the sidebar and the phone Account page.
- **Profile:** names who to contact for corrections, from the new optional `CPSU_SUPPORT_CONTACT` setting.
- **Dashboard:** "All services" tile removed; news banner shorter on laptops.
- **Accessibility:** field errors are tied to their fields (`aria-invalid`, `aria-describedby`); required fields say "(required)" in admin forms; darker gold for the favourite star; arrow keys move between tabs in the in-app viewer.
- **Admin:** tables hide secondary columns on phones; integration methods show readable names; list pages match the employee layout width; buttons are 40 px high.

### Changed (UX/UI audit round 3, 2026-12-14)

- **Clean-up:** unused starter-kit layout files removed; admin selects share one `NativeSelect` component; carousel dots are easier to see.
- **CI:** `composer ci:check` passes again (PHPStan type fixes in the news reader and demo accounts, one lint warning, formatter ignores the generated `skills-lock.json`). No behaviour change.

### Added (initial foundation, 2026-12-10)

- **Project:** Laravel 13 project from the official Vue starter kit (Inertia 3, Vue 3, Tailwind 4, Fortify, Wayfinder). Composer is pinned to the PHP 8.3 platform.
- **Database:** six migrations:
    - campuses, offices
    - employee profiles plus user status and last login
    - roles, permissions, user roles, role permissions
    - system categories, systems, system access, favorites, recent systems
    - announcements, targets, reads
    - activity logs, login logs.
- **Authentication:** inactive-account rejection at login and sign-out on the next request; the `CPSU_LOCAL_LOGIN` switch; login, logout and failed-attempt logging.
- **RBAC:** permission-based gates, `can:` route middleware, permissions shared with the UI for navigation, and an escalation guard on role assignment.
- **Employee screens:**
    - dashboard (favorites, recent, announcements, counts)
    - University Systems directory (search, category filter, favorites, launch through a server redirect)
    - announcements (list, read receipts)
    - read-only profile.
- **Administration:** employees (create, edit, roles, status, password-setup email), campuses and offices, system directory (with access grants and revocations), announcements (targeting by campus or office), audit and login logs.
- **PWA:** manifest, privacy-preserving service worker, offline page, placeholder icons, mobile bottom navigation.
- **Seeders:** roles and permissions (all environments); clearly labeled sample data (local and testing only).
- **Tests:** 55 passing feature tests (account access, directory, announcement visibility, administration, starter-kit authentication).
- **Documentation:** docs 00–18, README, CONTRIBUTING, `.env.example` for MySQL and the CPSU settings.

### Changed (from the starter kit)

- Public registration removed, along with the register page, `CreateNewUser` and the welcome page.
- Self-service profile edit and account deletion removed. Employee identity is maintained by administrators.
- Laravel branding links removed from the sidebar; navy placeholder theme applied.

### Security

- System URLs are never sent in directory data; launches are authorized and audited.
- Announcement visibility fix (found by tests before release): users without a campus no longer see campus-targeted announcements.

## Dependencies

None.

## Pending decisions

The version numbering scheme for the first tagged release.
