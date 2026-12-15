# 07 – Improvement Roadmap

Part of the [UX/UI audit](01-ux-audit-report.md). Everything P1 and P2 found in the audit is fixed (see [08](08-implementation-summary.md)), except the screen-reader test below. This is what is left, in the order it should be done. Effort: S = under half a day, M = 1–2 days, L = more than 2 days.

## Next: accessibility and decisions (P2)

| #   | Item                                               | Effort | Notes                                                                                                               |
| --- | -------------------------------------------------- | ------ | ------------------------------------------------------------------------------------------------------------------- |
| 1   | Screen-reader test with NVDA + Chrome and TalkBack | S      | Sign in, open a system, read an announcement, create an employee account. Do this first: it checks everything below |

## Then: navigation and content (P2, needs product input)

| #   | Item                        | Effort | Notes                                                                                                                                                 |
| --- | --------------------------- | ------ | ----------------------------------------------------------------------------------------------------------------------------------------------------- |
| 2   | Confirm the support contact | S      | Set `CPSU_SUPPORT_CONTACT` (for example "the MIS Office, local 123") so Profile and Help name a real contact instead of "your CPSU ONE administrator" |
| 3   | Task words in search        | M      | Let administrators add keywords to a system ("payslip", "leave") so search finds services by task, the way eGovPH search does                         |

## Later: features the brief listed that do not exist yet

These are roadmap features (docs/15), not UX fixes. Each should follow [06](06-design-system.md) from the start.

| Feature                               | Notes                                                                                                                         |
| ------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------- |
| In-app notifications (docs/17 L8)     | Then restore a "Notifications" entry, separate from announcements                                                             |
| Administrative dashboard              | Counts that lead somewhere: accounts pending setup, systems under maintenance, failed sign-ins today. Avoid decorative charts |
| Native HRIS screens (payslips, leave) | Use the page skeleton in the project UI skill                                                                                 |

## Housekeeping (P3)

Done: all P3 items and the CI failures are fixed (see [08](08-implementation-summary.md#round-3-p3-and-ci)). `composer ci:check` passes.

## How to check progress

Re-run the measurements in 04 and 05 (headings, targets, overflow at 360/390/768/1366/1440 px) and the Impeccable audit (`/impeccable audit`). The aim for the next pass is 17/20 on the Impeccable health score (needs the screen-reader pass) and no module below 7.5 in [01](01-ux-audit-report.md).
