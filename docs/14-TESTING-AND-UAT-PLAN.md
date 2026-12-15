# 14 – Testing and UAT Plan

## Purpose

Describes how CPSU ONE is tested, records the latest actual results, and defines the user acceptance scenarios.

## Scope

Covers automated tests (PHPUnit feature tests), static checks, manual and browser checks, security checks and UAT. Only checks that were actually executed are marked as passed.

## Requirements served

All FR and NFR items in doc 02, each with its testing status.

## Commands

| Check                                  | Command                                        |
| -------------------------------------- | ---------------------------------------------- |
| PHP tests                              | `php artisan test`                             |
| PHP code style                         | `vendor/bin/pint --test`                       |
| PHP static analysis (Larastan level 7) | `vendor/bin/phpstan analyse --memory-limit=1G` |
| Frontend lint and format               | `npm run check`                                |
| TypeScript and Vue types               | `npm run types:check`                          |
| Production build                       | `npm run build`                                |
| Everything (CI)                        | `composer ci:check`                            |

The tests use an in-memory SQLite database (`phpunit.xml`).

## Latest results (2026-12-10, local Windows, PHP 8.5, SQLite)

| Check                                      | Result                                                                         |
| ------------------------------------------ | ------------------------------------------------------------------------------ |
| `php artisan test`                         | **55 passed, 0 failed (227 assertions)**                                       |
| Pint                                       | Passed (after auto-fix)                                                        |
| PHPStan level 7                            | Passed: 0 errors                                                               |
| `npm run check`                            | Passed                                                                         |
| `npm run types:check`                      | Passed                                                                         |
| `npm run build`                            | Passed                                                                         |
| Migrations up, down (6 steps) and up again | Passed on SQLite                                                               |
| Migrations on MySQL (MariaDB 10.11.16)     | Passed: fresh migrate + seed, rollback of 6 steps, re-migrate                  |
| `php artisan test` on MariaDB 10.11.16     | **55 passed, 0 failed** (separate `cpsu_one_test` database)                    |
| Lighthouse / PWA install / offline page    | **Not run**                                                                    |
| Tests on PHP 8.3 (the production target)   | **Not run.** Composer resolves for 8.3 (`platform.php`), but tests ran on 8.5. |

## Automated coverage

| Area                       | Test file                            | What is proven                                                                                                                                                                                                                                                                       |
| -------------------------- | ------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Account access             | `Feature/Auth/AccountAccessTest`     | Registration route absent; inactive accounts cannot log in; local login switch; login, failed and logout logged without passwords; deactivated user signed out on next request                                                                                                       |
| Starter-kit authentication | `Feature/Auth/*`                     | Login, logout, rate limiting, 2FA challenge, email verification, password reset and confirmation                                                                                                                                                                                     |
| Dashboard                  | `Feature/DashboardTest`              | Guests redirected; employees can view                                                                                                                                                                                                                                                |
| Profile                    | `Feature/Settings/ProfileUpdateTest` | Profile shows the employee record; employees cannot edit identity or delete the account (405)                                                                                                                                                                                        |
| Security settings          | `Feature/Settings/SecurityTest`      | Password update and 2FA settings                                                                                                                                                                                                                                                     |
| Directory and launch       | `Feature/SystemDirectoryTest`        | Unassigned systems hidden and unlaunchable; assigned launch recorded; maintenance listed but blocked; retired and hidden not listed; favorites; URL not exposed                                                                                                                      |
| Announcements              | `Feature/AnnouncementVisibilityTest` | Only published, unexpired, in-audience items visible (including users without a campus); read receipts; 404 for hidden items                                                                                                                                                         |
| Administration             | `Feature/Admin/AdministrationTest`   | Employees blocked from admin pages; office admin limited to announcements; provisioning creates profile, roles, audit entry and setup link; no escalation to super-admin; no self-deactivation; access grant and revoke audited; URL scheme validated; super admin reaches all areas |

## Gaps (to be built in later phases)

- **Unit tests:** there are no separate unit tests yet. The business rules are exercised through feature tests.
- **Integration tests:** not applicable until a connector exists (doc 11).
- **Security tests not yet automated:**
    - CSRF (relies on Laravel's middleware; not separately tested)
    - session fixation
    - file uploads (no upload feature yet)
    - a dependency audit (`composer audit`, `npm audit`).
- **Performance testing:** not started; the target load is unknown.
- **Accessibility:** no formal WCAG audit.
- **Browsers:** no end-to-end tests (Playwright or Dusk).

## UAT scenarios

Run on staging with sample data that represents the real campuses. Record pass or fail, tester and date for each scenario.

| #   | Role                 | Scenario                                                         | Expected result                                                                     |
| --- | -------------------- | ---------------------------------------------------------------- | ----------------------------------------------------------------------------------- |
| U1  | Employee             | Receive the account email, set a password, sign in               | Dashboard shows name, position, campus and office                                   |
| U2  | Employee             | Open **Services**; search; filter by category                    | Only authorized systems appear; search and filter narrow the list                   |
| U3  | Employee             | Open a system                                                    | It opens in a new tab at the system's own login; it appears under **Recently used** |
| U4  | Employee             | Star a system; return to the dashboard                           | It appears under **Favorites**                                                      |
| U5  | Employee             | Read an unread announcement                                      | The unread marker and dashboard count decrease                                      |
| U6  | Employee             | Install the app on a phone (Android and iPhone)                  | The icon is on the home screen; it opens to the dashboard                           |
| U7  | Faculty              | Check that an announcement for a different campus is not visible | Not listed; the direct link shows "Not Found"                                       |
| U8  | Non-teaching         | View **My Profile**                                              | Details correct; no edit controls; note about administrators                        |
| U9  | Office administrator | Publish an announcement for their office, with an expiry         | Visible to that office's staff only until expiry                                    |
| U10 | Office administrator | Try to open **Admin → Employees** by URL                         | 403 Forbidden                                                                       |
| U11 | System administrator | Create an employee account with campus, office and role          | The employee receives a setup email; the audit log shows `user.created`             |
| U12 | System administrator | Register a system as "Assigned only", grant one employee         | Only that employee sees it; grant appears in the audit log                          |
| U13 | System administrator | Set a system to "Under maintenance"                              | Employees see the badge; Open is disabled                                           |
| U14 | System administrator | Deactivate an employee who is signed in                          | Their next click signs them out; login is refused                                   |
| U15 | System administrator | Search the audit and login logs                                  | Entries show actor, action and time; no passwords anywhere                          |

## Dependencies

A staging server (doc 13), sample but realistic organization data from HR, and testers from each user group.

## Pending decisions

- The UAT participants and sign-off authority.
- Acceptance thresholds for performance.
- Whether an external security assessment is required before go-live.
