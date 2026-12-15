# 12 – Security and Data Privacy

## Purpose

Records the security controls built into CPSU ONE, the personal data it processes, and how the design supports the Philippine Data Privacy Act of 2012 (RA 10173). It also lists what still needs institutional policy.

## Scope

Covers application security, personal data inventory, logging, caching and secrets. Server hardening is in doc 13.

This document does **not** state any CPSU privacy policy, retention period or official procedure: none has been provided. Those items are listed as pending.

## Requirements served

NFR-03, NFR-04 and NFR-07, plus FR-60 to FR-63 (doc 02).

## Personal data inventory

| Data                                                                                   | Where               | Purpose                                            | Shown to                                                |
| -------------------------------------------------------------------------------------- | ------------------- | -------------------------------------------------- | ------------------------------------------------------- |
| Name, email                                                                            | `users`             | Sign-in, identification                            | The employee; administrators with `users.manage`        |
| Employee number, campus, office, category, employment status, position, official phone | `employee_profiles` | Targeting announcements, access decisions, profile | The employee; administrators with `users.manage`        |
| Password hash, 2FA secret, recovery codes, passkeys                                    | `users`, `passkeys` | Authentication                                     | Nobody (hashed or encrypted; hidden from serialization) |
| Sign-in events: email, IP, user agent                                                  | `login_logs`        | Security monitoring                                | `audit.view`                                            |
| Administrative actions and system launches                                             | `activity_logs`     | Accountability                                     | `audit.view`                                            |
| Favorites, recent systems, announcement reads                                          | pivot tables        | Convenience features                               | The employee only                                       |

CPSU ONE does **not** store payroll, leave, grades, transactions or any record from another system.

## Controls

| Area             | Control                                                                                                                                                         | Where                                     |
| ---------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------- |
| Account creation | No public registration; admin provisioning; employee sets own password through an emailed link                                                                  | doc 07                                    |
| Passwords        | bcrypt (`BCRYPT_ROUNDS=12`); Fortify password rules; never logged or displayed                                                                                  | Fortify, `Audit`                          |
| Brute force      | 5 login attempts per minute per email+IP; 2FA challenge rate-limited                                                                                            | `FortifyServiceProvider`                  |
| Session          | Database sessions, regenerated on login, invalidated on logout or deactivation; CSRF on all non-GET requests                                                    | Laravel defaults, `EnsureAccountIsActive` |
| Authorization    | Server-side `can:` middleware and policies on every protected route; escalation guard on role assignment                                                        | doc 08                                    |
| Data exposure    | Explicit arrays to the frontend (no raw models); system URLs never in directory payloads; hidden user attributes; announcements outside the audience return 404 | controllers, `toCard()`                   |
| Input validation | Form Requests for every admin write; system URL must be `http`/`https` (blocks `javascript:` URLs)                                                              | `app/Http/Requests/Admin`                 |
| Output encoding  | Vue escapes interpolations. Announcement bodies are rendered as text with line breaks, not as HTML.                                                             | pages                                     |
| Secrets          | Only in `.env` (git-ignored). Only `VITE_APP_NAME` is exposed to the frontend. SSO placeholders are empty in `.env.example`.                                    | `.env.example`                            |
| Caching          | The service worker never caches pages, Inertia data, auth responses or admin routes                                                                             | doc 10                                    |
| Audit            | Admin actions, role changes, access grants and revocations, launches, logins, logouts and failures. Passwords and tokens are never written.                     | `Audit::log()`, login listeners           |
| Audit integrity  | Logs have no foreign keys, so they survive record deletion. There is no UI to edit or delete logs.                                                              | migration `000006`                        |
| Other systems    | No database connections, no scraping, no stored credentials for other systems                                                                                   | doc 11                                    |

## Rules for developers

1. Never put passwords, tokens, session IDs, full request bodies or unneeded personal data in `Audit::log()` properties or application logs.
2. Never pass Eloquent models directly to Inertia. Pick the fields.
3. Never read `env()` outside `config/*`. Never add `VITE_` variables that contain secrets.
4. Every new route needs server-side authorization, plus a test for the denied case.
5. Any new personal data field needs a stated purpose, an entry in the table above, and DPO review.

## RA 10173 considerations

| Principle           | How the design supports it                                 | Still needed (institutional)                                                                          |
| ------------------- | ---------------------------------------------------------- | ----------------------------------------------------------------------------------------------------- |
| Transparency        | Employees can see their own profile data                   | A privacy notice shown in the app (text from the DPO)                                                 |
| Legitimate purpose  | Data is used only for access, targeting and accountability | A documented processing purpose and lawful basis                                                      |
| Proportionality     | Minimal fields; no copies of other systems' records        | A retention period for logs and inactive accounts                                                     |
| Security            | The controls above                                         | Server hardening, backups and encryption at rest (doc 13); incident and breach-notification procedure |
| Data subject rights | Profile view; administrators can correct data              | A request procedure (access, correction, erasure) owned by the DPO                                    |

## Dependencies

Laravel's security defaults, Fortify, HTTPS (doc 13), and the DPO and management for policy items.

## Pending decisions

- The privacy notice text.
- The retention periods (activity logs, login logs, deactivated accounts).
- Whether 2FA is mandatory for administrators.
- The incident response contacts.
- Who may view audit logs.
- Whether a privacy impact assessment is required before go-live.
