# 08 – User Roles and Permissions

## Purpose

Defines the roles and permissions that ship with CPSU ONE, what each one allows, and how to change them safely.

## Scope

Covers the roles and permissions seeded by `database/seeders/RolesAndPermissionsSeeder.php`, which is safe to run in every environment and idempotent (`updateOrCreate` + `sync`). Access to individual university systems is a separate mechanism, described at the end of this document.

## Requirements served

FR-20 to FR-23 and FR-41 (doc 02).

## Permissions

| Slug                   | Grants                                                        | Routes                                                         |
| ---------------------- | ------------------------------------------------------------- | -------------------------------------------------------------- |
| `users.manage`         | Create and edit employee accounts, profiles, roles and status | `/admin/users/*`                                               |
| `organization.manage`  | Create and edit campuses and offices                          | `/admin/organization`, `/admin/campuses/*`, `/admin/offices/*` |
| `systems.manage`       | Register and edit systems; grant and revoke system access     | `/admin/systems/*`                                             |
| `announcements.manage` | Create, edit, publish and delete announcements                | `/admin/announcements/*`                                       |
| `audit.view`           | Read activity and sign-in logs                                | `/admin/audit-logs`                                            |

Every employee with an active, verified account can use the dashboard, the directory (only the systems they are authorized for), announcements (only those for their audience) and their own profile. These need no permission.

## Roles

| Role (slug)                             | Purpose                                                                                     |     users     | organization | systems | announcements | audit |
| --------------------------------------- | ------------------------------------------------------------------------------------------- | :-----------: | :----------: | :-----: | :-----------: | :---: |
| Employee (`employee`)                   | Baseline employee access                                                                    |               |              |         |               |       |
| Faculty (`faculty`)                     | Teaching personnel (label for targeting and reporting)                                      |               |              |         |               |       |
| Non-Teaching Personnel (`non-teaching`) | Administrative and support personnel                                                        |               |              |         |               |       |
| Office Administrator (`office-admin`)   | Publishes announcements                                                                     |               |              |         |       ✔       |       |
| System Administrator (`system-admin`)   | Operates the platform                                                                       |       ✔       |      ✔       |    ✔    |       ✔       |   ✔   |
| Super Administrator (`super-admin`)     | Full access, including assigning administrator roles and editing other super administrators | all (in code) |     all      |   all   |      all      |  all  |

Notes:

- `super-admin` has no rows in `role_permissions`. It passes every gate through `Gate::before`, so new permissions are covered automatically.
- `faculty` and `non-teaching` are labels without permissions. The employee category on the profile (`faculty`/`non_teaching`) is the authoritative classification. The roles exist so that future modules can grant permissions by category.

## Rules enforced in code

1. An administrator can assign only roles whose permissions are a subset of their own. A system administrator therefore cannot create a super administrator.
2. Only a super administrator can edit a super administrator's account.
3. Nobody can deactivate their own account.
4. Every role change is audited as `user.roles_changed`, with the before and after role slugs.

## System access (per system, separate from roles)

| `access_type`        | Who can see and launch the system                                                           |
| -------------------- | ------------------------------------------------------------------------------------------- |
| `all_employees`      | Every active employee                                                                       |
| `assigned` (default) | Only employees with a `system_access` row, granted on **Admin → System Directory → Manage** |

Grants and revocations are audited (`system.access_granted`, `system.access_revoked`). Super administrators can see every visible system.

## Procedure: adding a permission

1. Add it to `PERMISSIONS` in `RolesAndPermissionsSeeder` and to the relevant roles.
2. Protect the route with `can:<slug>`, and add the navigation item with `permission: '<slug>'` in `AppSidebar.vue`.
3. Run `php artisan db:seed --class=RolesAndPermissionsSeeder --force` in every environment.
4. Add a feature test for both the allowed and the denied case, and update this document.

## Dependencies

Laravel Gate and the `roles`, `permissions`, `user_roles` and `role_permissions` tables (doc 05).

## Pending decisions

- **Final role catalogue** (CPSU MIS and HR): for example, do deans or campus directors need their own roles?
- **Scoped administration:** should office administrators be limited to their own office or campus? The schema supports it and enforcement is planned.
- **Who approves system access:** the system owner office, or MIS?
