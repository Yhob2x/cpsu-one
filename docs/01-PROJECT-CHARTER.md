# 01 – Project Charter

## Purpose

This charter records why CPSU ONE exists, what it must achieve, and who is involved, so that scope decisions can be checked against it.

## Scope

It covers the employee digital services platform for CPSU's teaching and non-teaching personnel across all campuses. It does not replace existing university systems such as HRIS, CISS, procurement, document tracking or supply inventory. It gives employees one secure way to reach them, and can later integrate with them through approved methods.

## Problem statement

Employees use several separate university systems, each with its own address and sign-in. They also receive university notices through several channels. This makes it hard to:

- find the right system
- know which systems one is allowed to use
- see the announcements that apply to one's campus or office.

## Objectives

| #   | Objective                                                                 | Measured by                                                     |
| --- | ------------------------------------------------------------------------- | --------------------------------------------------------------- |
| O1  | Give each employee one entry point to the systems they are authorized for | Directory shows only authorized systems; launches are logged    |
| O2  | Deliver announcements to the right audience                               | Targeting by campus or office; read receipts                    |
| O3  | Keep control of access with administrators, not with self-service         | No public registration; admin-provisioned accounts; audit trail |
| O4  | Work well on phones                                                       | Responsive layout, bottom navigation, installable PWA           |
| O5  | Prepare for integration without coupling to other systems' databases      | Integration contract in doc 11; no direct database access       |

## Stakeholders

| Stakeholder                                                            | Interest                                         | Role in the project                       |
| ---------------------------------------------------------------------- | ------------------------------------------------ | ----------------------------------------- |
| Employees (faculty and non-teaching)                                   | Easy, secure access to their systems and notices | End users and UAT participants            |
| CPSU MIS                                                               | Operations, security, integrations, hosting      | Platform owner (pending confirmation)     |
| HR office                                                              | Accuracy of employee records and categories      | Source of employee data (pending)         |
| Owners of existing systems (HRIS, CISS, procurement, DocTrack, supply) | Control over their systems and data              | Approve the integration method per system |
| University management                                                  | Governance, policy, privacy compliance           | Approve scope, policies and go-live       |
| Data Protection Officer                                                | Compliance with RA 10173                         | Review the privacy controls (doc 12)      |

The named owners and approvers have not been confirmed. See doc 17.

## Success criteria for the MVP

1. An administrator can create an employee account with a campus, office and roles, and the employee sets their own password through an emailed link.
2. An employee sees only the systems they are authorized for, and every launch is recorded.
3. Announcements reach only their target audience.
4. Every administrative change and every sign-in is in the audit log, without passwords or tokens.
5. The app can be installed on a phone, and never caches authenticated pages or personal data.
6. All automated tests pass, and the UAT scenarios in doc 14 are accepted by representatives of each user group.

## Constraints

- Laravel modular monolith on PHP 8.3, with MySQL database `cpsu_one`. No microservices.
- Philippine Data Privacy Act of 2012 (RA 10173).
- No changes to the databases of existing systems, no scraping, and no storage of other systems' passwords.
- University policies, the identity provider, branding and the hosting platform must be confirmed by the university and cannot be assumed.

## Dependencies

- University infrastructure: a Linux VPS, a mail relay for password-reset messages, DNS and TLS certificates.
- Cooperation from system owners for later integration phases.

## Pending decisions

- The project sponsor, product owner and approvers.
- The go-live date and pilot group.
- The full list is in doc 17.
