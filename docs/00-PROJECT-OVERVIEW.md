# 00 – Project Overview

## Purpose

CPSU ONE is a single, secure entry point for Central Philippines State University (CPSU) employees. It brings their university systems, announcements and employee record together in one responsive web app that can be installed as a PWA.

This document is the starting point for the documentation set. It states what the platform is, what it is not, and where the rest of the documentation lives.

## Scope

- **In scope (MVP, implemented):**
    - local authentication for admin-provisioned accounts
    - employee profile (read-only for employees)
    - campus and office assignment
    - role-based access control (RBAC)
    - dashboard
    - university systems directory with launch, favorites and recently used
    - per-system access management
    - targeted announcements
    - audit logging
    - responsive UI
    - installable PWA
- **Planned:**
    - notifications
    - employee directory
    - helpdesk
    - unified transaction center
    - integrations with existing systems
    - institutional SSO
    - web push
    - reports
    - campus/office-scoped administration
- **Out of scope by design:**
    - modifying the databases of existing systems
    - scraping existing systems
    - storing other systems' passwords
    - public self-registration

## What CPSU ONE does today

| Capability                                                                                   | Status                                          | Where                                                  |
| -------------------------------------------------------------------------------------------- | ----------------------------------------------- | ------------------------------------------------------ |
| Sign-in for admin-provisioned employees, password reset, optional 2FA and passkeys           | Implemented                                     | Laravel Fortify                                        |
| Employee profile with campus, office, category and position                                  | Implemented                                     | `/settings/profile`                                    |
| Dashboard: favorites, recent systems, latest announcements, counts                           | Implemented                                     | `/dashboard`                                           |
| Systems directory: only systems the employee is authorized for                               | Implemented                                     | `/systems`                                             |
| Launch through CPSU ONE (authorized, logged, then redirected)                                | Implemented                                     | `/systems/{id}/launch`                                 |
| Announcements targeted university-wide, per campus or per office                             | Implemented                                     | `/announcements`                                       |
| Administration: employees, campuses and offices, system directory, announcements, audit logs | Implemented                                     | `/admin/*`                                             |
| Installable PWA with offline fallback page                                                   | Implemented (not yet validated with Lighthouse) | `public/manifest.webmanifest`, `public/sw.js`          |
| SSO, integrations, notifications, helpdesk                                                   | Planned or blocked                              | [15-DEVELOPMENT-ROADMAP.md](15-DEVELOPMENT-ROADMAP.md) |

## Key principles

1. **Registration, authorization and authentication are separate.**
    - Listing a system in the directory does not grant access to it.
    - Access is granted per system (all employees, or assigned employees only).
    - Signing in to the target system remains that system's own responsibility.
2. **No pretend integrations.**
    - CPSU ONE links to existing systems; it does not read or write their data.
    - The `integration_method` field records what is _planned_ for each system, not what is connected.
3. **Employee identity is never inferred.**
    - An institutional email address alone does not prove identity, and employee numbers are never secrets.
    - Accounts exist only when an administrator creates them.
4. **Pending institutional facts stay configurable.**
    - Examples: email domain, identity provider, campuses and offices, system URLs.
    - They are listed in [17-KNOWN-LIMITATIONS-AND-PENDING-DECISIONS.md](17-KNOWN-LIMITATIONS-AND-PENDING-DECISIONS.md).

## Documentation index

| #   | Document                                                                                 | Read it when you need…                                 |
| --- | ---------------------------------------------------------------------------------------- | ------------------------------------------------------ |
| 00  | Project Overview                                                                         | the big picture                                        |
| 01  | [Project Charter](01-PROJECT-CHARTER.md)                                                 | objectives, stakeholders, success criteria             |
| 02  | [System Requirements Specification](02-SYSTEM-REQUIREMENTS-SPECIFICATION.md)             | functional and non-functional requirements with status |
| 03  | [System Architecture](03-SYSTEM-ARCHITECTURE.md)                                         | layers, request flow, module boundaries                |
| 04  | [Application Structure](04-APPLICATION-STRUCTURE.md)                                     | where code lives and why                               |
| 05  | [Database Design](05-DATABASE-DESIGN.md)                                                 | tables, columns, constraints                           |
| 06  | [Entity Relationship Diagram](06-ENTITY-RELATIONSHIP-DIAGRAM.md)                         | the ERD                                                |
| 07  | [Authentication and Authorization](07-AUTHENTICATION-AND-AUTHORIZATION.md)               | sign-in, account states, gates, policies               |
| 08  | [User Roles and Permissions](08-USER-ROLES-AND-PERMISSIONS.md)                           | the role and permission matrix                         |
| 09  | [UI/UX Design Guidelines](09-UI-UX-DESIGN-GUIDELINES.md)                                 | layout, components, accessibility, branding status     |
| 10  | [PWA Implementation](10-PWA-IMPLEMENTATION.md)                                           | manifest, service worker, caching rules                |
| 11  | [API and Integration Specification](11-API-AND-INTEGRATION-SPECIFICATION.md)             | the integration contract and per-system status         |
| 12  | [Security and Data Privacy](12-SECURITY-AND-DATA-PRIVACY.md)                             | controls and RA 10173 considerations                   |
| 13  | [Deployment Guide](13-DEPLOYMENT-GUIDE.md)                                               | VPS, Nginx, PHP-FPM, MySQL, rollback                   |
| 14  | [Testing and UAT Plan](14-TESTING-AND-UAT-PLAN.md)                                       | automated tests and UAT scenarios                      |
| 15  | [Development Roadmap](15-DEVELOPMENT-ROADMAP.md)                                         | phases and what comes next                             |
| 16  | [Changelog](16-CHANGELOG.md)                                                             | what changed                                           |
| 17  | [Known Limitations and Pending Decisions](17-KNOWN-LIMITATIONS-AND-PENDING-DECISIONS.md) | what is not done and who must decide                   |
| 18  | [User Guide](18-USER-GUIDE.md)                                                           | how employees and administrators use the platform      |

## Dependencies

- Laravel 13 (PHP 8.3+), MySQL 8 or MariaDB 10.11+.
- Vue 3, Inertia 3, Tailwind CSS 4, Vite (through `vite-plus`).
- The official Laravel Vue starter kit, which is the basis for the authentication screens and the layout.

## Pending decisions

See [17-KNOWN-LIMITATIONS-AND-PENDING-DECISIONS.md](17-KNOWN-LIMITATIONS-AND-PENDING-DECISIONS.md). The most important ones:

- the identity provider for SSO
- the institutional email domain
- the official branding assets
- the actual system URLs and owners
- the production server's Linux distribution
