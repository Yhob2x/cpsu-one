# 05 – Database Design

## Purpose

Documents every CPSU ONE table: its columns, keys and deletion behavior, and the reasons for them.

## Scope

- **Covered in detail:** the six CPSU ONE migrations (`database/migrations/2026_12_10_000001` to `000006`).
- **Listed only:** the starter-kit tables:
    - `users` (extended by CPSU ONE)
    - `password_reset_tokens`
    - `sessions`
    - `cache`
    - `jobs`
    - `passkeys`
    - the two-factor columns.

## Requirements served

FR-10 to FR-63 in doc 02. The ERD is in doc 06.

## Engine and conventions

- **Target:** MySQL 8 (or MariaDB 10.11+), database `cpsu_one`, `utf8mb4`. Local development and the test suite also run on SQLite.
- **Keys:** surrogate `id` (BIGINT unsigned) on entity tables. Pure link tables use composite primary keys.
- **Status columns:** status and type columns are short strings validated in application code (constants on the model), not database enums. Adding a value therefore needs no ALTER TABLE.
- **Foreign key deletion behavior:**
    - `cascadeOnDelete` for data owned by the parent (profile, pivots).
    - `nullOnDelete` for optional references (an office on a profile).
    - `restrictOnDelete` where deleting would orphan structure (a campus that still has offices).

## Tables

### Organization (`000001`)

| Table      | Columns                                                                         | Notes                                                                            |
| ---------- | ------------------------------------------------------------------------------- | -------------------------------------------------------------------------------- |
| `campuses` | id, code (20, unique), name, is_active, timestamps                              | Campuses are deactivated, never deleted, by the UI.                              |
| `offices`  | id, campus_id → campuses (**restrict**), code (30), name, is_active, timestamps | `unique(campus_id, code)`: the same office code can exist on different campuses. |

### Employees (`000002`)

| Table               | Columns                                                                                                                                                                                                                                      | Notes                                                                                                                                     |
| ------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------- |
| `users` (altered)   | + status (20, default `active`, indexed), + last_login_at                                                                                                                                                                                    | `status` is `active` or `inactive`. Accounts are deactivated, not deleted, to keep history.                                               |
| `employee_profiles` | id, user_id (unique, cascade), employee_number (50, unique), campus_id (null on delete), office_id (null on delete), employee_category (`faculty`/`non_teaching`), employment_status, position_title, official_phone, photo_path, timestamps | One profile per user. `employee_number` is an identifier only, never a credential. `photo_path` is reserved; uploads are not implemented. |

### Access control (`000003`)

| Table              | Columns                                                                                                           | Notes                                                                                   |
| ------------------ | ----------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------- |
| `roles`            | id, slug (50, unique), name, description, timestamps                                                              |                                                                                         |
| `permissions`      | id, slug (100, unique), name, timestamps                                                                          |                                                                                         |
| `user_roles`       | id, user_id (cascade), role_id (cascade), campus_id, office_id (nullable), timestamps; `unique(user_id, role_id)` | Scope columns are stored for future scoped administration and are **not yet enforced**. |
| `role_permissions` | role_id, permission_id; primary key on both                                                                       |                                                                                         |

### Application directory (`000004`)

| Table                 | Columns                                                                                                                                                                                                                                                                                                                  | Notes                                                                                                      |
| --------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ---------------------------------------------------------------------------------------------------------- |
| `system_categories`   | id, name (unique), sort_order, timestamps                                                                                                                                                                                                                                                                                | Created on demand when a system is saved with a new category name.                                         |
| `systems`             | id, system_category_id (null on delete), responsible_office_id → offices (null on delete), code (30, unique), name, description, url (2048), icon, access_type (`all_employees`/`assigned`), status (`active`/`maintenance`/`retired`, indexed), integration_method (`link`/`oidc`/`saml`/`api`), is_visible, timestamps | `integration_method` records the planned method only; see doc 11. `url` is never sent to the directory UI. |
| `system_access`       | id, system_id (cascade), user_id (cascade), granted_by → users (null on delete), timestamps; `unique(system_id, user_id)`                                                                                                                                                                                                | Used only when `access_type = assigned`.                                                                   |
| `user_favorites`      | user_id, system_id, created_at; primary key on both                                                                                                                                                                                                                                                                      |                                                                                                            |
| `user_recent_systems` | user_id, system_id, last_accessed_at (indexed), access_count; primary key on both                                                                                                                                                                                                                                        | Upserted on every launch.                                                                                  |

### Announcements (`000005`)

| Table                  | Columns                                                                                                                                                                            | Notes                                                                                                                     |
| ---------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------- |
| `announcements`        | id, title, body (text), category (`general`/`advisory`/`emergency`/`event`), published_at (nullable = draft, indexed), expires_at, created_by → users (null on delete), timestamps |                                                                                                                           |
| `announcement_targets` | id, announcement_id (cascade), campus_id (cascade), office_id (cascade)                                                                                                            | No rows means university-wide. A row with campus only targets the whole campus. A row with an office targets that office. |
| `announcement_reads`   | announcement_id, user_id, read_at; primary key on both                                                                                                                             |                                                                                                                           |

### Audit (`000006`)

| Table           | Columns                                                                                                                                          | Notes                                                                                                                        |
| --------------- | ------------------------------------------------------------------------------------------------------------------------------------------------ | ---------------------------------------------------------------------------------------------------------------------------- |
| `activity_logs` | id, user_id (no foreign key), action (indexed), subject_type, subject_id (indexed together), properties (JSON), ip_address, created_at (indexed) | No foreign keys, so history survives deletions. `properties` must never hold passwords, tokens or unnecessary personal data. |
| `login_logs`    | id, user_id (no foreign key), email, event (`login`/`logout`/`failed`), ip_address, user_agent (512), created_at                                 | For failed attempts only the typed email is stored, never the password.                                                      |

## Procedures

- **Fresh development database:** `php artisan migrate:fresh --seed`. The development seeder is not idempotent, so always re-seed from a fresh database.
- **Production:** `php artisan migrate --force`, then `php artisan db:seed --class=RolesAndPermissionsSeeder --force`. `DatabaseSeeder` calls the development seeder only in `local` and `testing`. Never run `--class=DevelopmentSeeder` in production: it creates sample accounts whose password is `password`.
- **Rollback:** every migration has a working `down()`. Rolling back all six was tested on SQLite (doc 14).

## Dependencies

Laravel schema builder, plus MySQL 8 or MariaDB 10.11+ (JSON column support).

## Pending decisions

- The retention period for `activity_logs` and `login_logs` (RA 10173 proportionality).
- The authoritative source of campuses, offices and employee numbers (HR or HRIS).
- Whether employee photos will be stored (consent and storage location).
