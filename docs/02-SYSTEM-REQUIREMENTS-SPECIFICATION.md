# 02 – System Requirements Specification

## Purpose

Lists the functional and non-functional requirements of CPSU ONE with their implementation status, so developers, testers and approvers share one reference.

## Scope

Covers the MVP and the planned modules. Status values:

- **Implemented**: built and covered by automated tests.
- **Partial**: built, but incomplete or not yet validated.
- **Planned**: not built.
- **Blocked**: cannot proceed until the university provides a decision or information.

## Functional requirements

### Authentication and accounts

| ID    | Requirement                                                                                      | Status                             |
| ----- | ------------------------------------------------------------------------------------------------ | ---------------------------------- |
| FR-01 | Employees sign in with email and password; failed attempts are rate-limited                      | Implemented                        |
| FR-02 | There is no public self-registration; accounts are created by administrators                     | Implemented                        |
| FR-03 | New accounts receive a password-setup (reset) link; administrators never see or set the password | Implemented                        |
| FR-04 | Inactive accounts cannot sign in, and active sessions end on the next request after deactivation | Implemented                        |
| FR-05 | Optional two-factor authentication (TOTP) and passkeys per user                                  | Implemented (from the starter kit) |
| FR-06 | Local password login can be switched off by configuration (`CPSU_LOCAL_LOGIN`)                   | Implemented                        |
| FR-07 | Sign-in through the institutional identity provider (OIDC or SAML)                               | Blocked: the IdP is not confirmed  |

### Employee profile and organization

| ID    | Requirement                                                                                                                                     | Status                                             |
| ----- | ----------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------- |
| FR-10 | Each employee has a profile: employee number, campus, office, category (faculty or non-teaching), employment status, position, official phone   | Implemented                                        |
| FR-11 | Employees can view their profile; identity fields are changed only by administrators                                                            | Implemented                                        |
| FR-12 | Administrators manage campuses and offices (create, activate or deactivate; renaming is supported by the update endpoint but has no screen yet) | Implemented                                        |
| FR-13 | Employee records are synchronized from HRIS                                                                                                     | Planned (blocked by the HRIS integration decision) |

### RBAC

| ID    | Requirement                                                                                    | Status                                          |
| ----- | ---------------------------------------------------------------------------------------------- | ----------------------------------------------- |
| FR-20 | Roles bundle permissions; users can hold several roles                                         | Implemented                                     |
| FR-21 | Administrative routes are protected server-side by permissions                                 | Implemented                                     |
| FR-22 | Administrators cannot grant permissions they do not hold, and cannot edit super administrators | Implemented                                     |
| FR-23 | A role assignment can be limited to a campus or office (scoped administration)                 | Partial: the columns exist but are not enforced |

### Dashboard and systems directory

| ID    | Requirement                                                                                            | Status      |
| ----- | ------------------------------------------------------------------------------------------------------ | ----------- |
| FR-30 | The dashboard shows profile summary, favorites, recently used systems, latest announcements and counts | Implemented |
| FR-31 | The directory lists only systems the employee is authorized for, with search and category filter       | Implemented |
| FR-32 | Launching a system goes through CPSU ONE, which checks authorization, records the visit and redirects  | Implemented |
| FR-33 | Target URLs are not exposed in directory data sent to the browser                                      | Implemented |
| FR-34 | Systems under maintenance are listed but cannot be launched; retired or hidden systems are not listed  | Implemented |
| FR-35 | Employees can mark favorites                                                                           | Implemented |

### System access management

| ID    | Requirement                                                                                                                | Status      |
| ----- | -------------------------------------------------------------------------------------------------------------------------- | ----------- |
| FR-40 | Administrators register systems (code, name, category, URL, owner office, access type, status, planned integration method) | Implemented |
| FR-41 | Access type is "all employees" or "assigned employees only"; administrators grant and revoke per employee                  | Implemented |
| FR-42 | Access requests from employees with approval workflow                                                                      | Planned     |

### Announcements

| ID    | Requirement                                                                                 | Status      |
| ----- | ------------------------------------------------------------------------------------------- | ----------- |
| FR-50 | Administrators create announcements with category, publish date and optional expiry         | Implemented |
| FR-51 | Targeting is university-wide (no targets), by campus or by office                           | Implemented |
| FR-52 | Employees see only published, unexpired announcements for their audience; others return 404 | Implemented |
| FR-53 | Opening an announcement marks it read; unread count on the dashboard                        | Implemented |

### Audit

| ID    | Requirement                                                                     | Status                             |
| ----- | ------------------------------------------------------------------------------- | ---------------------------------- |
| FR-60 | Administrative actions are recorded with actor, action, subject, details and IP | Implemented                        |
| FR-61 | Sign-ins, sign-outs and failed attempts are recorded, without passwords         | Implemented                        |
| FR-62 | Authorized staff can search the audit logs                                      | Implemented                        |
| FR-63 | A retention and archival policy for logs                                        | Blocked: the policy is not defined |

### Planned modules

| ID    | Requirement                                                          | Status                            |
| ----- | -------------------------------------------------------------------- | --------------------------------- |
| FR-70 | In-app notifications                                                 | Planned                           |
| FR-71 | Employee directory (with privacy controls)                           | Planned                           |
| FR-72 | Helpdesk / service requests                                          | Planned                           |
| FR-73 | Unified transaction center (read-only views from integrated systems) | Planned (depends on integrations) |
| FR-74 | Reports and analytics                                                | Planned                           |
| FR-75 | Web push notifications                                               | Planned                           |

## Non-functional requirements

| ID     | Requirement                                                                                                            | Status                                                                                |
| ------ | ---------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------- |
| NFR-01 | Responsive from 360 px phones to desktop; bottom navigation on mobile                                                  | Implemented                                                                           |
| NFR-02 | Installable PWA; no caching of authenticated pages, tokens or personal data                                            | Partial: implemented, Lighthouse validation pending                                   |
| NFR-03 | Server-side authorization on every protected route (no reliance on hidden UI)                                          | Implemented                                                                           |
| NFR-04 | Secrets only in `.env`; nothing sensitive exposed to the frontend                                                      | Implemented                                                                           |
| NFR-05 | Accessible: keyboard navigation, labels, visible focus                                                                 | Partial: components are accessible by default, but no formal WCAG audit has been done |
| NFR-06 | Static analysis (PHPStan level 7), code style (Pint, oxlint/oxfmt via `vp check`) and type checking (vue-tsc) all pass | Implemented                                                                           |
| NFR-07 | Compliance with RA 10173 (lawful processing, least data, security, retention)                                          | Partial: technical controls are in place; policy items are pending                    |
| NFR-08 | Performance targets (concurrent users, response times)                                                                 | Blocked: expected load is not known                                                   |

## Dependencies

- Laravel Fortify for authentication.
- A mail relay for password setup and reset.
- Decisions from CPSU MIS, HR, system owners and management (doc 17).

## Pending decisions

FR-07, FR-13, FR-23, FR-63 and NFR-08 depend on information listed in doc 17.
