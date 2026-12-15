# 10 – PWA Implementation

## Purpose

Documents how CPSU ONE works as an installable Progressive Web App, and the caching rules that protect employee data.

## Scope

Covers the web app manifest, the service worker, the offline page, icons, registration, platform limits and validation. Push notifications are planned, not implemented.

## Requirements served

NFR-02 (installable PWA, no caching of sensitive data), doc 02.

## Components

| File                                                                                                                      | Role                                                                                                                          |
| ------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------- |
| `public/manifest.webmanifest`                                                                                             | Name "CPSU ONE", `start_url: /dashboard`, `scope: /`, `display: standalone`, theme `#004d07`, icons 192, 512 and 512 maskable |
| `public/sw.js`                                                                                                            | Service worker (plain JavaScript, no build step, no dependency)                                                               |
| `public/offline.html`                                                                                                     | Self-contained page shown when a navigation fails offline. It contains no employee data.                                      |
| `public/icons/icon-192.png`, `icon-512.png`, `icon-maskable-512.png`, `public/apple-touch-icon.png`, `public/favicon.png` | Icons generated from the official CPSU seal (doc 09)                                                                          |
| `resources/views/app.blade.php`                                                                                           | `<link rel="manifest">`, `theme-color`, Apple web-app meta tags                                                               |
| `resources/js/app.ts`                                                                                                     | Registers `/sw.js` **only in production builds** (`import.meta.env.PROD`), so development is never served stale assets        |

## Caching rules

```mermaid
flowchart TD
    R[Request from the app] --> M{GET and same origin?}
    M -- no --> N1[Not handled: browser default]
    M -- yes --> T{Type}
    T -- "page navigation" --> NET["Network only"] --> OK{online?}
    OK -- yes --> P[Fresh page]
    OK -- no --> OFF[offline.html]
    T -- "/build/* or /icons/*" --> CF["Cache first<br/>(content-hashed, public)"]
    T -- "anything else<br/>(Inertia JSON, /systems/*/launch, /admin/*, /settings/*)" --> N2["Not handled: network only"]
```

**Never cached:**

- HTML pages and Inertia JSON responses, which contain names, profiles, announcements and permissions;
- authentication responses, tokens, CSRF values and cookies;
- system launch redirects;
- anything under `/admin`.

This follows the project rule not to cache authentication tokens, passwords, payroll records, sensitive employee information, confidential transactions or administrative records.

**Updating:** change `VERSION` in `sw.js` when the precache list changes. The `activate` handler deletes every cache whose name does not match. Build assets are content-hashed, so new deployments are picked up without a version bump.

## Installing

- **Android (Chrome, Edge):** open CPSU ONE, then choose the browser's **Install app** prompt or menu item.
- **Desktop (Chrome, Edge):** use the install icon in the address bar.
- **iPhone and iPad (Safari):** tap **Share → Add to Home Screen**. See the limitations below.

## Platform limitations (iOS / iPadOS)

- There is no automatic install prompt; employees must use **Add to Home Screen**.
- Web push works only for installed PWAs on iOS 16.4+, and needs user permission (relevant once push is built).
- Storage for installed web apps can be cleared by the operating system when unused. CPSU ONE does not rely on local storage for data, so nothing is lost.
- Each installed PWA keeps a separate session from Safari, so employees may need to sign in again inside the installed app.

## Validation

| Check                                           | Status                                                                       |
| ----------------------------------------------- | ---------------------------------------------------------------------------- |
| Manifest is linked and served                   | Done: present in `app.blade.php`; files exist in `public/`                   |
| Service worker is registered only in production | Done: code review of `app.ts`                                                |
| Production build succeeds                       | Done: `npm run build`                                                        |
| Lighthouse PWA / installability audit           | **Not yet run.** It needs a production build served over HTTPS or localhost. |
| Manual install on Android, iOS and desktop      | **Not yet done.** Part of UAT (doc 14).                                      |
| Offline page shown when the network is off      | **Not yet verified in a browser.**                                           |

## Dependencies

HTTPS in production (service workers require a secure context), and the build output in `public/build`.

## Pending decisions

- Official icons.
- Whether web push is wanted, and which notifications are allowed under the privacy policy.
