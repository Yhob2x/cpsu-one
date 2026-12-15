# CPSU ONE

CPSU ONE is the employee digital services platform of Central Philippines State University. In one installable web app, employees can:

- sign in once to an employee account
- open the university systems they are authorized for
- read announcements for their campus or office
- view their employee record.

Administrators manage accounts, campuses and offices, the system directory, system access and announcements. Every change is audited.

> Status: **MVP foundation**.
>
> - Integrations with existing systems, SSO and several modules are planned or blocked pending institutional decisions. See [docs/17](docs/17-KNOWN-LIMITATIONS-AND-PENDING-DECISIONS.md).
> - The branding is a placeholder until official assets are provided.

## Technology stack

| Layer          | Technology                                                                     |
| -------------- | ------------------------------------------------------------------------------ |
| Backend        | Laravel 13 (modular monolith), PHP 8.3+                                        |
| Authentication | Laravel Fortify (password, reset, 2FA, passkeys); public registration disabled |
| Database       | MySQL 8 / MariaDB 10.11+ (`cpsu_one`); SQLite for local trials and tests       |
| Frontend       | Vue 3 + TypeScript, Inertia 3, Tailwind CSS 4, reka-ui, Wayfinder              |
| Build          | Vite (via `vite-plus`)                                                         |
| PWA            | Web app manifest, a hand-written service worker (`public/sw.js`), offline page |
| Quality        | PHPUnit, Pint, Larastan (level 7), oxlint/oxfmt (`vp check`), vue-tsc          |

## Prerequisites

- PHP 8.3 or newer, with the extensions listed in [docs/13](docs/13-DEPLOYMENT-GUIDE.md#2-packages)
- Composer 2
- Node.js 22+ and npm
- MySQL 8 or MariaDB 10.11+ (optional for a quick local trial: SQLite works)

## Installation

```bash
git clone <repository-url> cpsu-one && cd cpsu-one
composer install
cp .env.example .env
php artisan key:generate
npm install
```

## Environment configuration

Edit `.env`. The CPSU-specific settings, also documented in `config/cpsu.php`:

| Variable            | Meaning                                                                                |
| ------------------- | -------------------------------------------------------------------------------------- |
| `CPSU_EMAIL_DOMAIN` | If set, administrators can only provision emails on this domain (pending confirmation) |
| `CPSU_LOCAL_LOGIN`  | `true` allows password sign-in for provisioned accounts                                |
| `CPSU_SSO_*`        | Google Workspace sign-in (docs/07). Needs `CPSU_EMAIL_DOMAIN`.                         |

- Never commit `.env`.
- Production values (`APP_DEBUG=false`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, mail relay) are covered in [docs/13](docs/13-DEPLOYMENT-GUIDE.md).

## Database setup

**MySQL:**

```sql
CREATE DATABASE cpsu_one CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'cpsu_one'@'127.0.0.1' IDENTIFIED BY '<password>';
GRANT ALL PRIVILEGES ON cpsu_one.* TO 'cpsu_one'@'127.0.0.1';
```

Set the `DB_*` values in `.env`, then:

```bash
php artisan migrate --seed     # roles & permissions; plus sample data in local/testing
```

**Quick local trial with SQLite:** set `DB_CONNECTION=sqlite`, remove the other `DB_*` lines, then run `php artisan migrate --seed`.

The **sample data** (local and testing only) includes campuses, offices, five placeholder systems at `*.cpsu-one.test` and these accounts, all with the password `password`:

| Email                       | Role                      |
| --------------------------- | ------------------------- |
| `superadmin@cpsu-one.test`  | Super Administrator       |
| `sysadmin@cpsu-one.test`    | System Administrator      |
| `officeadmin@cpsu-one.test` | Office Administrator      |
| `gmarpalma@cpsu.edu.ph`     | Faculty                   |
| `employee@cpsu-one.test`    | Employee (non-teaching)   |
| `inactive@cpsu-one.test`    | Inactive (cannot sign in) |

These are fictional development accounts. Never seed them in production. To reseed, run `php artisan migrate:fresh --seed`.

## Development commands

```bash
composer dev          # runs `php artisan dev`: server, queue, logs and Vite together
npm run dev           # Vite only
php artisan route:list --except-vendor
```

## Testing commands

```bash
php artisan test                                       # feature tests (in-memory SQLite)
vendor/bin/pint --test                                 # PHP style
vendor/bin/phpstan analyse --memory-limit=1G           # static analysis
npm run check                                          # JS/Vue lint + format
npm run types:check                                    # TypeScript / Vue types
composer ci:check                                      # lint, types and tests together
```

The latest results are in [docs/14](docs/14-TESTING-AND-UAT-PLAN.md).

## Build

```bash
npm run build          # outputs public/build; required for production and for the PWA
```

The service worker is registered only in production builds.

## Deployment

See the [Deployment Guide](docs/13-DEPLOYMENT-GUIDE.md): Nginx, PHP-FPM, MySQL, TLS, queue, scheduler, backups and rollback. The Linux distribution is still to be confirmed.

## Documentation index

| #   | Document                                                                                      |
| --- | --------------------------------------------------------------------------------------------- |
| 00  | [Project Overview](docs/00-PROJECT-OVERVIEW.md)                                               |
| 01  | [Project Charter](docs/01-PROJECT-CHARTER.md)                                                 |
| 02  | [System Requirements Specification](docs/02-SYSTEM-REQUIREMENTS-SPECIFICATION.md)             |
| 03  | [System Architecture](docs/03-SYSTEM-ARCHITECTURE.md)                                         |
| 04  | [Application Structure](docs/04-APPLICATION-STRUCTURE.md)                                     |
| 05  | [Database Design](docs/05-DATABASE-DESIGN.md)                                                 |
| 06  | [Entity Relationship Diagram](docs/06-ENTITY-RELATIONSHIP-DIAGRAM.md)                         |
| 07  | [Authentication and Authorization](docs/07-AUTHENTICATION-AND-AUTHORIZATION.md)               |
| 08  | [User Roles and Permissions](docs/08-USER-ROLES-AND-PERMISSIONS.md)                           |
| 09  | [UI/UX Design Guidelines](docs/09-UI-UX-DESIGN-GUIDELINES.md)                                 |
| 10  | [PWA Implementation](docs/10-PWA-IMPLEMENTATION.md)                                           |
| 11  | [API and Integration Specification](docs/11-API-AND-INTEGRATION-SPECIFICATION.md)             |
| 12  | [Security and Data Privacy](docs/12-SECURITY-AND-DATA-PRIVACY.md)                             |
| 13  | [Deployment Guide](docs/13-DEPLOYMENT-GUIDE.md)                                               |
| 14  | [Testing and UAT Plan](docs/14-TESTING-AND-UAT-PLAN.md)                                       |
| 15  | [Development Roadmap](docs/15-DEVELOPMENT-ROADMAP.md)                                         |
| 16  | [Changelog](docs/16-CHANGELOG.md)                                                             |
| 17  | [Known Limitations and Pending Decisions](docs/17-KNOWN-LIMITATIONS-AND-PENDING-DECISIONS.md) |
| 18  | [User Guide](docs/18-USER-GUIDE.md)                                                           |

Contributing: see [CONTRIBUTING.md](CONTRIBUTING.md).
