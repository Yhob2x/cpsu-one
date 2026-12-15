# 15 – Development Roadmap

## Purpose

Shows the phased plan for CPSU ONE, what is done, and what each next phase depends on.

## Scope

Covers phases 1 to 6 of the master plan. Dates are not set: the schedule depends on staffing and on the institutional decisions in doc 17.

## Requirements served

All of doc 02. Every roadmap item maps to an FR or NFR there.

## Phases

```mermaid
flowchart LR
    P1["Phase 1<br/>Foundation & Architecture<br/>DONE"]:::done --> P2["Phase 2<br/>Core Employee Platform<br/>DONE (scoping partial)"]:::done
    P2 --> P3["Phase 3<br/>Communication & Services<br/>PARTIAL"]:::partial
    P3 --> P4["Phase 4<br/>Integration<br/>BLOCKED on decisions"]:::blocked
    P4 --> P5["Phase 5<br/>Advanced Services<br/>PLANNED"]:::planned
    P5 --> P6["Phase 6<br/>Testing & Deployment<br/>PLANNED"]:::planned
    P3 -.-> P6
    classDef done fill:#d1fae5,stroke:#047857
    classDef partial fill:#fef3c7,stroke:#b45309
    classDef blocked fill:#fee2e2,stroke:#b91c1c
    classDef planned fill:#e5e7eb,stroke:#4b5563
```

### Phase 1 – Foundation and Architecture: done

- Laravel 13 with the Vue starter kit, PHP 8.3 platform pin, MySQL configuration.
- PWA foundation: manifest, service worker, offline page.
- Authentication foundation: Fortify, no registration, active-account checks.
- Documentation set (this folder) and the core responsive layout.

### Phase 2 – Core Employee Platform: done, one item partial

- Done: employee accounts, employee profile, campuses and offices, RBAC, dashboard, application directory, application access assignments.
- **Partial:** scoped administration (campus or office scope on role assignments is stored but not enforced).

### Phase 3 – Communication and Services: partial

| Item                           | Status                                                                |
| ------------------------------ | --------------------------------------------------------------------- |
| Announcements                  | Done                                                                  |
| Favorites                      | Done                                                                  |
| Recently accessed applications | Done                                                                  |
| Notifications (in-app)         | Planned. Uses Laravel's database notifications.                       |
| Employee directory             | Planned. Needs a privacy decision on which fields colleagues may see. |
| Employee services directory    | Planned. Needs the list of services and owners.                       |

### Phase 4 – Integration: blocked

Each item needs the system owner's approval, a URL and API documentation (doc 11):

- the integration framework (connector contract)
- HRIS connector assessment
- CISS connector assessment
- Procurement connector assessment
- DocTrack connector assessment
- Supply Inventory connector assessment
- SSO (needs the IdP).

### Phase 5 – Advanced Services: planned

- Unified transaction center (read-only, from approved connectors).
- Helpdesk (service requests with assignment to offices).
- Reports and analytics (system usage from the launch logs; announcement reach).
- Web push notifications.
- Additional approved services.

### Phase 6 – Testing and Deployment: planned

- Security testing, performance testing, PWA testing on devices, UAT (doc 14).
- Documentation review.
- Production deployment (doc 13), plus backup and recovery validation.

## Next concrete steps (in order)

1. **Run the suite on PHP 8.3** (staging). It already passes on local MariaDB 10.11.
2. **Enforce scoped administration:** limit office administrators' announcement targets to their own office or campus, and add tests.
3. **Collect the confirmations in doc 17**, at minimum the mail relay, email domain, campuses and offices, and system URLs, so that staging can use real organization data.
4. **Staging deployment and Lighthouse PWA audit.**
5. **In-app notifications** (Phase 3), building on announcements.

## Dependencies

Institutional decisions (doc 17), a staging server, and testers from each user group.

## Pending decisions

- The phase priorities and pilot campus.
- Staffing.
- Target dates.
