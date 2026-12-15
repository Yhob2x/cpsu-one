# 17 – Known Limitations and Pending Decisions

## Purpose

Lists everything that is not done, not validated, or waiting for an institutional decision, and who should decide each item. Nothing in CPSU ONE assumes the answers below. Each is a configurable setting, a placeholder or a blocked feature.

## Scope

Covers technical limitations of the current build, and decisions needed from CPSU MIS, HR, system owners, the Data Protection Officer and university management.

## Requirements served

Project rule: "When information is unavailable, identify it as a configurable requirement or pending confirmation."

## Known limitations of the current build

| #   | Limitation                                                                                                                                                      | Impact                                                  | Planned fix                                 |
| --- | --------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------- | ------------------------------------------- |
| L1  | Role scope (`user_roles.campus_id/office_id`) is not enforced                                                                                                   | An office administrator can target any campus or office | Phase 2 follow-up (doc 15, step 2)          |
| L2  | Google sign-in does not remove the "Sign in with Google" click inside other systems                                                                             | One click per system, no password                       | Needs a change in each system               |
| L3  | `CPSU_LOCAL_LOGIN=false` does not disable passkey sign-in                                                                                                       | Passkeys still work when passwords are off              | Gate the passkey routes too, when SSO lands |
| L4  | No integration with HRIS, CISS, Procurement, DocTrack or Supply. Links only, and seed URLs are fake (`*.cpsu-one.test`).                                        | Employees still sign in to each system separately       | Phase 4                                     |
| L5  | Not tested on PHP 8.3 (tested on PHP 8.5; MariaDB 10.11 and SQLite both pass)                                                                                   | Possible dialect or version differences                 | Staging run (doc 15, step 1)                |
| L6  | PWA not validated with Lighthouse or real devices                                                                                                               | Installability not proven                               | Staging (doc 10)                            |
| L7  | Placeholder branding ("C1" icon, navy theme)                                                                                                                    | Not the official identity                               | Replace when assets are provided (D7)       |
| L8  | No in-app notifications, employee directory, helpdesk, reports or web push                                                                                      | Features not available                                  | Phases 3 and 5                              |
| L9  | `DevelopmentSeeder` is not idempotent                                                                                                                           | Re-seeding requires `migrate:fresh --seed`              | Acceptable for development data             |
| L10 | No log retention or pruning job                                                                                                                                 | Logs grow without limit                                 | After D9                                    |
| L11 | Employee photo column exists, but there is no upload                                                                                                            | —                                                       | After the consent decision (D10)            |
| L12 | No e2e browser tests or formal accessibility audit                                                                                                              | UI regressions are caught only manually                 | Phase 6                                     |
| L13 | Resolved (2026-12-14): unused starter-kit files `AppHeader.vue`, `AppHeaderLayout.vue`, `AuthSplitLayout.vue`, `AuthCardLayout.vue` and `NavFooter.vue` deleted | —                                                       | —                                           |

## Pending decisions and confirmations

| #   | Decision / information needed                                                                                                                | From                        | Blocks                             |
| --- | -------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------- | ---------------------------------- |
| D1  | Institutional identity provider and protocol (OIDC or SAML); identifying claim; whether local login stays as fallback                        | CPSU MIS                    | SSO (FR-07)                        |
| D2  | Institutional email domain (`CPSU_EMAIL_DOMAIN`)                                                                                             | CPSU MIS                    | Domain restriction on provisioning |
| D3  | Official list of campuses and offices with codes                                                                                             | HR / management             | Real organization data             |
| D4  | Authoritative source of employee records (manual entry vs HRIS sync); employee categories and employment status values                       | HR, HRIS owner              | FR-13; data quality                |
| D5  | For each system (HRIS, CISS, Procurement, DocTrack, Supply): production URL, owner office, access policy, API availability and documentation | System owners               | Directory go-live; Phase 4         |
| D6  | Who approves access to each system, and how requests are made                                                                                | System owners / MIS         | FR-42                              |
| D7  | Official logo, colors and brand rules                                                                                                        | Management / public affairs | Branding (doc 09)                  |
| D8  | Production hosting: Linux distribution, VPS provider, hostname, mail relay, backup destination                                               | CPSU MIS                    | Deployment (doc 13)                |
| D9  | Retention periods for activity logs, login logs and deactivated accounts                                                                     | DPO / management            | L10; RA 10173 proportionality      |
| D10 | Whether employee photos are stored, and consent                                                                                              | DPO / HR                    | Photo upload                       |
| D11 | Privacy notice text; data-subject request procedure; whether a privacy impact assessment is required                                         | DPO                         | Go-live                            |
| D12 | Final role catalogue and whether office administrators are scoped                                                                            | MIS / management            | L1                                 |
| D13 | Whether 2FA is mandatory for administrators                                                                                                  | MIS                         | Security policy                    |
| D14 | Expected users and peak concurrency                                                                                                          | MIS / HR                    | Server sizing, performance tests   |
| D15 | Resolved: local MariaDB database `cpsu_one` created (2026-12-10)                                                                             | Developer / MIS             | MySQL test run (L5)                |
| D16 | Project sponsor, product owner, UAT participants and sign-off authority                                                                      | Management                  | UAT, go-live                       |

## Dependencies

The stakeholders listed in doc 01.

## Pending decisions

This whole document. Review it at every project meeting, and move resolved items into doc 16 (changelog) and the relevant technical doc.
