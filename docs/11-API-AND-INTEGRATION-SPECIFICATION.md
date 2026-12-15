# 11 – API and Integration Specification

## Purpose

Defines how CPSU ONE connects to existing university systems, now and in later phases, and records the actual status of each integration, without overstating it.

## Scope

- The internal HTTP interface (Inertia routes).
- The current link-based integration.
- The contract every future connector must meet.
- Per-system status.

There is **no public REST API** yet.

## Requirements served

FR-32 and FR-33, FR-07 (SSO), FR-13 (HRIS sync) and FR-73 (transactions), doc 02. Project constraints: no direct database access to other systems, no scraping, no storage of their passwords, and no fake API responses presented as integrations.

## Current integration: secure link (implemented)

Every registered system is reached by a **server-side redirect** after authorization (doc 07). CPSU ONE does not call the target system and does not receive data from it.

```mermaid
sequenceDiagram
    actor E as Employee
    participant C1 as CPSU ONE
    participant T as Target system (e.g. HRIS)
    E->>C1: Open "HRIS"
    C1->>C1: Policy check + audit log + recent list
    C1-->>E: 302 Location: https://<hris-url>
    E->>T: GET (employee's browser)
    T-->>E: HRIS's own login / session
```

The URL of each system is configured by an administrator. The development seeder uses `https://<code>.cpsu-one.test` placeholders, which are **not real addresses**.

## Integration status per system

| System                  | Registered in seed data | Actual URL known | Integration method       | Status                                                    |
| ----------------------- | ----------------------- | ---------------- | ------------------------ | --------------------------------------------------------- |
| HRIS                    | Sample only             | No               | Link + API (`hris:sync`) | **Connector built:** waiting for the HRIS endpoints below |
| CISS                    | Sample only             | No               | Link                     | **Blocked:** same as above                                |
| Procurement             | Sample only             | No               | Link                     | **Blocked:** same as above                                |
| DocTrack                | Sample only             | No               | Link                     | **Blocked:** same as above                                |
| Supply Inventory        | Sample only             | No               | Link                     | **Blocked:** same as above                                |
| Institutional IdP (SSO) | —                       | —                | OIDC or SAML             | **Blocked:** IdP not confirmed (doc 07)                   |

The `integration_method` column (`link`, `oidc`, `saml`, `api`) records the _planned_ method chosen by an administrator. Only `link` behavior exists in code.

## Future integration flow

```mermaid
flowchart LR
    subgraph C1["CPSU ONE"]
        UI[Page / dashboard widget] --> SVC["Connector service<br/>app/Integrations/&lt;System&gt;"]
        SVC --> CACHE["Short-lived cache<br/>(non-sensitive only)"]
        SVC --> LOG[Integration log]
    end
    SVC -- "HTTPS + service credential<br/>(from .env / secret store)" --> API["Approved API of the<br/>existing system"]
    API --> DB2[("System's own DB<br/>never touched by CPSU ONE")]
```

## Connector contract (for every future integration)

Each connector must document and implement the following:

| Item                   | Requirement                                                                                                                             |
| ---------------------- | --------------------------------------------------------------------------------------------------------------------------------------- |
| Owner approval         | A written approval from the system owner office for the endpoints and data used                                                         |
| Authentication method  | Service credential (OAuth 2 client credentials, API key or mTLS) stored only in `.env` or a secret store, never in code or the frontend |
| Request validation     | Validate every input before sending, and every response against an expected schema                                                      |
| Timeout handling       | Connect timeout ≤ 5 s and total timeout ≤ 10 s (to be tuned). The UI degrades to "temporarily unavailable".                             |
| Error handling         | Map failures to typed exceptions. Never show raw upstream errors to employees.                                                          |
| Logging                | Log endpoint, status, duration and correlation ID. **Never** log tokens, passwords or full personal records.                            |
| Retry strategy         | Retry idempotent GETs only, at most twice, with exponential backoff. No retries for writes.                                             |
| Response normalization | Map responses to CPSU ONE data objects, so pages do not depend on upstream formats                                                      |
| Connection testing     | An artisan command or admin action that checks reachability without fetching personal data                                              |
| Data minimization      | Fetch only fields displayed to the employee. Do not persist copies of another system's records unless approved.                         |
| Mocks                  | Allowed only in tests and local development, clearly named `Fake<System>Connector`, and never enabled in production                     |

## HRIS connector

CPSU ONE side: `app/Integrations/Hris/HrisClient.php` and `php artisan hris:sync` (`--ping`, `--dry-run`, scheduled hourly), tested in `tests/Feature/HrisSyncTest.php`. HRIS serves its own v1 API (`POST /v1/employees/list`, docs/cpsu-hris-data.md) rather than this contract. Configured by `HRIS_API_URL` and `HRIS_V1_API_TOKEN`, shared with the sign-in check. Employees suspended in HRIS are deactivated.

What the sync does:

- It updates existing employee profiles matched by `employee_number`.
- It never creates, deactivates or deletes accounts.
- Every change is audited as `employee_profile.hris_synced`.
- The whole run is one transaction: if any page fails, nothing is saved.

**HRIS side (to be added by the HRIS maintainers).** Both endpoints are read-only and require `Authorization: Bearer <token>`, where the token is a service token issued to CPSU ONE. Answer `401` without a valid token. Serve them over HTTPS and, ideally, only to the CPSU ONE server's IP.

`GET /api/cpsu-one/health` returns `200 {"ok": true}` without reading personal data.

`GET /api/cpsu-one/employees?page=N` returns active employees, paginated (e.g. 200 per page):

```json
{
    "data": [
        {
            "employee_number": "2019-0042",
            "employee_category": "faculty",
            "employment_status": "Permanent",
            "position_title": "Instructor I",
            "official_phone": "(034) 000-0000",
            "campus_code": "MAIN",
            "office_code": "CAS"
        }
    ],
    "meta": { "last_page": 3 }
}
```

| Field               | Rule                                                                                                |
| ------------------- | --------------------------------------------------------------------------------------------------- |
| `employee_number`   | Required; must equal the number entered in CPSU ONE                                                 |
| `employee_category` | `faculty` or `non_teaching`                                                                         |
| `campus_code`       | Must match a campus code in CPSU ONE. `office_code` must match an office code within that campus    |
| Other fields        | Optional. A field that is left out is not changed; `null` clears it                                 |
| Anything else       | Do **not** send it (no salary, birth date, address or government IDs): CPSU ONE has no use for them |

## Employee record pages (removed)

The My Leaves, My DTR and My Classes pages were removed on 2026-12-14. Those systems have no data connection to CPSU ONE; employees open them from the directory and sign in with their CPSU Google account. The only remaining data connection is the HRIS profile sync above.

## Internal HTTP interface (Inertia)

All endpoints require a session, CSRF protection (for non-GET requests), and the `auth`, `verified` and active-account middleware.

| Method & path                                                                                                                                  | Purpose                                     | Authorization                        |
| ---------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------- | ------------------------------------ |
| GET `/dashboard`                                                                                                                               | Dashboard                                   | signed-in                            |
| GET `/systems`                                                                                                                                 | Directory (`?search=&category=&favorites=`) | signed-in; filtered by access        |
| GET `/systems/{id}/launch`                                                                                                                     | Authorize, log and redirect                 | policy `launch`                      |
| POST `/systems/{id}/favorite`                                                                                                                  | Toggle favorite                             | policy `view`                        |
| GET `/announcements`, `/announcements/{id}`                                                                                                    | List and read                               | audience check (404 if not visible)  |
| GET `/settings/profile`                                                                                                                        | Own profile                                 | signed-in                            |
| `/admin/users*`, `/admin/organization`, `/admin/campuses*`, `/admin/offices*`, `/admin/systems*`, `/admin/announcements*`, `/admin/audit-logs` | Administration                              | `can:` permission per group (doc 08) |

Run `php artisan route:list --except-vendor` for the authoritative list.

## Dependencies

The system owners' approval and documentation, a network path from the CPSU ONE server to each system, and service credentials.

## Pending decisions

For each system:

- the production URL
- the owner office
- whether an API exists and its documentation
- the data that may be shown
- the service-account process.

For SSO: the IdP and protocol.
