# 06 – Entity Relationship Diagram

## Purpose

Gives a visual model of the CPSU ONE database, so the relationships between employees, organization, access, systems, announcements and audit records can be reviewed at a glance.

## Scope

Covers all CPSU ONE tables and the `users` table. Laravel's infrastructure tables (sessions, cache, jobs, password reset tokens, passkeys) are omitted. Column details are in doc 05.

## Diagram

```mermaid
erDiagram
    USERS ||--o| EMPLOYEE_PROFILES : "has"
    CAMPUSES ||--o{ OFFICES : "contains"
    CAMPUSES ||--o{ EMPLOYEE_PROFILES : "assigned to"
    OFFICES ||--o{ EMPLOYEE_PROFILES : "assigned to"

    USERS ||--o{ USER_ROLES : "holds"
    ROLES ||--o{ USER_ROLES : "granted via"
    CAMPUSES |o--o{ USER_ROLES : "scope (future)"
    OFFICES |o--o{ USER_ROLES : "scope (future)"
    ROLES ||--o{ ROLE_PERMISSIONS : "bundles"
    PERMISSIONS ||--o{ ROLE_PERMISSIONS : "included in"

    SYSTEM_CATEGORIES |o--o{ SYSTEMS : "groups"
    OFFICES |o--o{ SYSTEMS : "responsible for"
    SYSTEMS ||--o{ SYSTEM_ACCESS : "authorizes"
    USERS ||--o{ SYSTEM_ACCESS : "is granted"
    USERS ||--o{ USER_FAVORITES : "marks"
    SYSTEMS ||--o{ USER_FAVORITES : "favorited"
    USERS ||--o{ USER_RECENT_SYSTEMS : "launched"
    SYSTEMS ||--o{ USER_RECENT_SYSTEMS : "launched by"

    USERS |o--o{ ANNOUNCEMENTS : "creates"
    ANNOUNCEMENTS ||--o{ ANNOUNCEMENT_TARGETS : "targets"
    CAMPUSES |o--o{ ANNOUNCEMENT_TARGETS : "audience"
    OFFICES |o--o{ ANNOUNCEMENT_TARGETS : "audience"
    ANNOUNCEMENTS ||--o{ ANNOUNCEMENT_READS : "read receipts"
    USERS ||--o{ ANNOUNCEMENT_READS : "has read"

    USERS ||..o{ ACTIVITY_LOGS : "actor (no FK)"
    USERS ||..o{ LOGIN_LOGS : "subject (no FK)"

    USERS {
        bigint id PK
        string name
        string email UK
        string status "active | inactive"
        timestamp last_login_at
    }
    EMPLOYEE_PROFILES {
        bigint id PK
        bigint user_id FK,UK
        string employee_number UK
        bigint campus_id FK
        bigint office_id FK
        string employee_category "faculty | non_teaching"
        string employment_status
        string position_title
        string official_phone
    }
    CAMPUSES {
        bigint id PK
        string code UK
        string name
        bool is_active
    }
    OFFICES {
        bigint id PK
        bigint campus_id FK
        string code "unique per campus"
        string name
        bool is_active
    }
    ROLES {
        bigint id PK
        string slug UK
        string name
    }
    PERMISSIONS {
        bigint id PK
        string slug UK
        string name
    }
    USER_ROLES {
        bigint user_id FK
        bigint role_id FK
        bigint campus_id FK "nullable"
        bigint office_id FK "nullable"
    }
    ROLE_PERMISSIONS {
        bigint role_id PK,FK
        bigint permission_id PK,FK
    }
    SYSTEM_CATEGORIES {
        bigint id PK
        string name UK
        int sort_order
    }
    SYSTEMS {
        bigint id PK
        string code UK
        string name
        string url "server-side only"
        string access_type "all_employees | assigned"
        string status "active | maintenance | retired"
        string integration_method "planned: link | oidc | saml | api"
        bool is_visible
    }
    SYSTEM_ACCESS {
        bigint system_id FK
        bigint user_id FK
        bigint granted_by FK
    }
    USER_FAVORITES {
        bigint user_id PK,FK
        bigint system_id PK,FK
    }
    USER_RECENT_SYSTEMS {
        bigint user_id PK,FK
        bigint system_id PK,FK
        timestamp last_accessed_at
        int access_count
    }
    ANNOUNCEMENTS {
        bigint id PK
        string title
        text body
        string category
        timestamp published_at "null = draft"
        timestamp expires_at
        bigint created_by FK
    }
    ANNOUNCEMENT_TARGETS {
        bigint announcement_id FK
        bigint campus_id FK
        bigint office_id FK
    }
    ANNOUNCEMENT_READS {
        bigint announcement_id PK,FK
        bigint user_id PK,FK
        timestamp read_at
    }
    ACTIVITY_LOGS {
        bigint id PK
        bigint user_id "no FK"
        string action
        string subject_type
        bigint subject_id
        json properties
        string ip_address
    }
    LOGIN_LOGS {
        bigint id PK
        bigint user_id "no FK"
        string email
        string event "login | logout | failed"
        string ip_address
        string user_agent
    }
```

## How to read the access rules

- An employee **sees a system** when all of these hold:
    - `systems.is_visible` is true
    - the status is not `retired`
    - either `access_type = all_employees`, or a `system_access` row exists for the employee.
- An employee **sees an announcement** when all of these hold:
    - `published_at <= now`, and `expires_at` is null or in the future
    - there are no target rows, or a target matches their campus (with no office) or their office.

## Dependencies

Mermaid rendering (GitHub, GitLab and most Markdown viewers support it).

## Pending decisions

None specific to the model. Data-source questions are in doc 05.
