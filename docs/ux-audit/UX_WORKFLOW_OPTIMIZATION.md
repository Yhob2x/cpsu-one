# CPSU ONE: Workflow Optimization

16 December 2026. Before-and-after journeys for the findings in [UX_AUDIT.md](UX_AUDIT.md). The rules that come out of this are in [design.md](../../design.md) §K.

## Current journeys (already short)

These were checked and left as they are. They are listed so future changes do not add steps to them.

| Journey            | Steps                                                                               | What keeps it short                                                                 |
| ------------------ | ----------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------- |
| Access and sign-in | 1. Open CPSU ONE · 2. Sign in with Google · 3. Pick the CPSU account                | `hd` narrows Google's chooser; `redirect()->intended` returns to the page asked for |
| First-time use     | Same 3 steps                                                                        | HRIS creates the account; no registration, no profile form                          |
| Stay signed in     | 0                                                                                   | Remembered session; signing out is explicit                                         |
| Open a system      | 1. Tap it on the dashboard, in Services or in search results                        | No detail page in between; signed one-click link, so no second sign-in              |
| Switch systems     | 1. Tap another tab in the viewer, or open another system from the top or bottom bar | Viewer keeps every opened system loaded; no trip back to the dashboard              |
| Return to CPSU ONE | 1. Top bar, bottom bar or Back to Services                                          | Shell is on every page; linked systems open in a new tab, so CPSU ONE stays open    |
| Star a favorite    | 1. Tap the star                                                                     | No confirmation; double taps are ignored while saving                               |
| Sign out           | 2. Account menu → Sign out (phone: Account → Sign out)                              | No confirmation dialog                                                              |

## Optimized journeys

### 1. Reaching Security settings after Google sign-in (H-1)

| Item                   | Detail                                                                                                                                                                                                                 |
| ---------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Current process        | Account → Security → "Confirm password" page (no app navigation) → stuck: no password, no passkey, no explanation, no link back. Only the browser's Back button leaves                                                 |
| Problem                | Dead end for the largest group of users. It looks like an error                                                                                                                                                        |
| Proposed process       | Account → Security → "Confirm password" page that says: signed in with Google, you have no CPSU ONE password and do not need these settings → **Back to my account**                                                   |
| Steps eliminated       | The dead end: the user always has a visible next step                                                                                                                                                                  |
| Expected benefit       | No confusion or support calls about "what password?"                                                                                                                                                                   |
| Functional dependency  | None. Copy and a link on `auth/ConfirmPassword.vue`                                                                                                                                                                    |
| Security consideration | **Unchanged.** `RequirePassword` stays on the route, and the page is still required before 2FA and passkey changes. Removing it or accepting Google re-authentication is a policy decision (UX_AUDIT recommendation 1) |

### 2. Coming back to an embedded system (H-2)

| Item                   | Detail                                                                                                                                                                       |
| ---------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Current process        | Open system A, open system B, select A's tab. Refresh, bookmark or share → **B** opens. The user must find and select A again                                                |
| Problem                | The address did not follow the selected tab                                                                                                                                  |
| Proposed process       | Selecting a tab replaces the address with `/systems/{id}/view` (client-side, no reload, no extra history entry). Refresh, bookmark and share open the selected system        |
| Steps eliminated       | 1 re-selection after every refresh; wrong-system bookmarks                                                                                                                   |
| Expected benefit       | Employees can bookmark the exact system they use daily                                                                                                                       |
| Functional dependency  | Inertia v3 `router.replace` with `preserveState`, so the open tabs and loaded frames stay as they are. The iframe, launch route and tab storage are untouched (design.md §I) |
| Security consideration | None. Opening `/systems/{id}/view` still checks access on the server, and every frame load still goes through the audited launch route                                       |

### 3. Finding all services from the dashboard (M-2)

| Item                   | Detail                                                                                                                    |
| ---------------------- | ------------------------------------------------------------------------------------------------------------------------- |
| Current process        | Services section shows "View all" and a "More" tile, both opening Services, even when every system is already in the grid |
| Problem                | Two entry points to one place in one section; "More" suggests there is more when there is not                             |
| Proposed process       | "View all" always; "More" only when the employee has more than 7 systems                                                  |
| Steps eliminated       | A tap on "More" that shows nothing new                                                                                    |
| Expected benefit       | The grid tells the truth: what you see is everything you have                                                             |
| Functional dependency  | None                                                                                                                      |
| Security consideration | None                                                                                                                      |

### 4. Recognising where you are (M-1, M-3, M-4)

| Item                   | Detail                                                                                                                                                                                                           |
| ---------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Current process        | Tap "Account" → page says "Settings". Menu "Manage announcements" → page "Announcements", tab "Manage Announcements". Search label "Search systems" on a page called Services                                    |
| Problem                | The user must check whether they reached the place they meant                                                                                                                                                    |
| Proposed process       | One name per place in the nav, the `h1`, the breadcrumb and the browser tab (design.md §G table). Account heading describes what is really there: "Your HRIS details, sign-in security and display preferences." |
| Steps eliminated       | The second look ("is this the right page?")                                                                                                                                                                      |
| Expected benefit       | Faster recognition, especially for occasional administrators and screen-reader users                                                                                                                             |
| Functional dependency  | None. Routes and permissions unchanged                                                                                                                                                                           |
| Security consideration | None                                                                                                                                                                                                             |

### 5. No services yet (M-5)

| Item             | Detail                                                                                                                                  |
| ---------------- | --------------------------------------------------------------------------------------------------------------------------------------- |
| Current process  | Dashboard: "No services assigned yet. Systems you are authorized to use will appear here." The employee waits, or goes looking for help |
| Proposed process | "...appear here once they are assigned to you. Ask your CPSU ONE administrator if you need access." Same advice as the Services page    |
| Benefit          | The next step is on screen                                                                                                              |

## Before and after

| Journey                         | Before                                       | After                                    |
| ------------------------------- | -------------------------------------------- | ---------------------------------------- |
| Google user opens Security      | Dead end; browser Back only                  | Explanation + one-tap way back           |
| Refresh inside the viewer       | Wrong system after switching tabs            | The selected system                      |
| Bookmark a system in the viewer | Bookmarks whichever system was opened last   | Bookmarks the selected system            |
| Dashboard with ≤ 7 systems      | "View all" + "More" (same place)             | "View all" only                          |
| Account area names              | Account / Settings / My Profile / My profile | Account; My profile for the profile page |
| Admin page names                | Two spellings each, Title Case               | One name each, sentence case             |

## Security and approval considerations

- **No security step was removed.** Password confirmation, two-factor confirmation, the confirmation before deleting or deactivating, server-side access checks and the audit log all behave as before.
- **No backend, route, permission, database or integration change.** Every change is in Vue templates, one composable's labels, and documentation.
- **Needs approval before changing:** how Google-only employees confirm their identity for Security (UX_AUDIT recommendation 1), and the meaning of "New" (recommendation 2). Both touch backend behaviour.
