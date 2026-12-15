# Contributing to CPSU ONE

This guide is for developers working on CPSU ONE. Read [docs/03](docs/03-SYSTEM-ARCHITECTURE.md), [docs/04](docs/04-APPLICATION-STRUCTURE.md) and [docs/12](docs/12-SECURITY-AND-DATA-PRIVACY.md) before your first change.

## Ground rules

These come from the project mandate and are not optional:

1. **No changes to other systems' databases, no scraping, no storing their passwords.** Integrations use approved APIs or SSO only ([docs/11](docs/11-API-AND-INTEGRATION-SPECIFICATION.md)).
2. **No fake integrations.** Mocks are for tests and local development only, are named `Fake…`, and are never enabled in production.
3. **Do not invent institutional facts:** policies, URLs, organization data, logos. Make them configurable and add them to [docs/17](docs/17-KNOWN-LIMITATIONS-AND-PENDING-DECISIONS.md).
4. **Authorization is enforced on the server**, for every route, with a test for the denied case. Hiding a button is not security.
5. **Never log or cache** passwords, tokens or unnecessary personal data. Never pass whole models to Inertia.
6. **No secrets in code or in `VITE_*` variables.**
7. **No public registration.** Employee numbers are never credentials. An email address alone never proves identity.
8. **Do not mark something done or tested unless it is.** Update [docs/14](docs/14-TESTING-AND-UAT-PLAN.md) with real results.

## Workflow

1. Branch from `main`: `feature/<short-name>` or `fix/<short-name>`.
2. Make the smallest change that fully solves the task, reusing existing helpers (`Audit::log()`, Form Requests, `StatusBadge`, `EmptyState`, …).
3. Add or update tests in `tests/Feature`.
4. Run the full check locally:
    ```bash
    vendor/bin/pint && npm run check:fix
    php artisan test
    vendor/bin/phpstan analyse --memory-limit=1G
    npm run types:check && npm run build
    ```
5. Update the docs affected by your change: always [docs/16 (changelog)](docs/16-CHANGELOG.md), plus the requirement status in docs/02, and the schema docs (05 and 06) if you changed a migration.
6. Open a merge request describing what changed, why, how it was tested, and any new pending decisions.

## Code conventions

- **PHP:** Laravel conventions and Pint's default preset. Use typed properties and returns, and PHPDoc generics on relations (Larastan level 7 must pass without ignores or baselines).
- **Validation:** in `app/Http/Requests`, never inline in controllers.
- **Authorization:** use `can:<permission>` middleware on route groups, and policies for per-record rules.
- **Audit:** call `Audit::log('<module>.<verb>', $subject, [safe details])` after every state change.
- **Migrations:** every migration has a working `down()`. Never edit a migration that has run in production; add a new one.
- **Vue:** use `<script setup lang="ts">`, reuse components from `resources/js/components`, type props, and use `usePermissions()` only for showing or hiding UI.
- **Commits:** imperative, short subject (for example `Add office scope to announcement targets`).

## Reporting security issues

Do not open a public issue. Report privately to the CPSU ONE maintainers (contact to be confirmed by CPSU MIS, see docs/17 D16).
