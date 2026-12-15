# CPSU ONE in-app: prompts to copy

Prompts for the AI coding agent (Claude Code, Cursor, Copilot) opened in **the other system's repository**. Send them in order, in the same chat. **No secret is needed** for Prompts 1 and 2: the system opens inside CPSU ONE with its own login. Prompt 3 (one-click sign-in, also no secret) is optional.

**Before you send anything**

1. Copy `CPSU-ONE-SSO-PREREQUISITE.md` (next to this file) into that repository as `docs/CPSU-ONE-SSO-PREREQUISITE.md`.
2. In each prompt, change only the three lines under `System`, `Domain` and `Code in CPSU ONE`. The code must match the system's code in CPSU ONE → Admin → System Directory exactly.

| System example | Domain example                  | Code example |
| -------------- | ------------------------------- | ------------ |
| CISS           | `https://ciss.snow.cpsu.edu.ph` | `CISS`       |
| FDT            | `https://is.cpsu.edu.ph/fdt`    | `FDT`        |

---

## Prompt 1: prerequisite check (reads only, changes nothing)

```text
Prepare this Laravel system so CPSU ONE can show it inside its in-app tab. Read only: no file edits,
no new files, no migrations, no installs, no database writes.

System: System Name
Domain: https://domain.cpsu.edu.ph
Code in CPSU ONE: SYSTEMCODE

Known facts, do not check them: this is a Laravel app, and users log in with their CPSU email,
the same one HRIS holds. CPSU ONE (https://one.cpsu.edu.ph) will open this system's normal
address inside a frame; the employee logs in there with this system's own login.

Find and list, with the file and line for each:
1. Laravel version, and whether middleware is registered in bootstrap/app.php (11+) or app/Http/Kernel.php (10 or older).
2. Where X-Frame-Options or Content-Security-Policy is sent today: Laravel middleware, a package,
   or the web server config in this repo (.htaccess, Apache, nginx). Also run
   curl -sI <the domain above> and show those two headers.
3. Whether other apps share this domain (e.g. /fdt and /doctrack on one host), so the change must apply to this app only.
4. The login route name, and SESSION_SAME_SITE / SESSION_SECURE_COOKIE in .env.example.
5. Anything named cpsu-one, cpsu_one or konekta that already exists.

Never show secrets from .env (APP_KEY, passwords, tokens).
End with one line: what Prompt 2 must change, including any web server line I must edit myself.
```

---

## Prompt 2: in-app setup (required, no secret)

```text
Do Part A of docs/CPSU-ONE-SSO-PREREQUISITE.md (everything below its first --- line):
let CPSU ONE show this system in its in-app tab. Do NOT do Part B. If the file is not in this
repository, stop and ask me for it.

System: System Name
Domain: https://domain.cpsu.edu.ph
Code in CPSU ONE: SYSTEMCODE

Use what the check above found: Laravel version, where X-Frame-Options comes from, the login
route name, and any existing Content-Security-Policy (append to it, do not replace it).
Use the domain for <SYSTEM_URL>, the code for <SYSTEM_CODE> and the system name for <SYSTEM_NAME>.

Rules:
- Allow framing only by CPSU_ONE_FRAME_ANCESTORS, never *. Apply it to this app only.
- Leave SESSION_SAME_SITE at lax. Do not change the normal login.
- If X-Frame-Options comes from the web server, do not edit server files outside this repo:
  tell me the exact line to change.
- Do not commit or push.

When done, report:
1. Files added and files changed, one line each.
2. Where X-Frame-Options came from and how it is now handled.
3. The real output of php artisan test --filter=CpsuOneFrameTest and the full test suite.
4. What a person must still do (Part A of "After the agent is done" in the file).
```

---

## Prompt 3: one-click sign-in (optional, no secret)

Only if the system's owner wants employees to skip the system's login form. Send it after Prompt 2 works.

```text
Now do Part B of docs/CPSU-ONE-SSO-PREREQUISITE.md: one-click sign-in from CPSU ONE.

System: System Name
Domain: https://domain.cpsu.edu.ph
Code in CPSU ONE: SYSTEMCODE

First find the user model and email column, any active/disabled flag, and the cache store
(it must be shared if several servers run the app); adapt the kit's code to them.
Do not change the sign-in protocol, the 60-second window, the one-time check or the failure
report to CPSU ONE (keep its reason names; report the system's own account checks as no_account),
and never create accounts. CPSU ONE signs each link with its private key; this system only verifies it
with CPSU ONE's public key, which the kit fetches from https://one.cpsu.edu.ph/sso/public-key.pem
and caches, so there is no shared secret. Add CPSU_ONE_SYSTEM_CODE=<the code above>, an empty CPSU_ONE_URL= and
an empty CPSU_ONE_PUBLIC_KEY= to .env.example. Check that this server can reach that URL over HTTPS
and that guzzlehttp/guzzle is installed. Do not commit or push.

Report the files added and changed, every adaptation and why, and the real output of
php artisan route:list --name=cpsu-one-sso, php artisan test --filter=CpsuOneSsoTest
and the full test suite.
```

---

## After the prompts

Follow "After the agent is done" at the end of `CPSU-ONE-SSO-PREREQUISITE.md`. For Part A: deploy with `CPSU_ONE_FRAME_ANCESTORS="https://one.cpsu.edu.ph"`, set the system to **CPSU ONE sign-in** in the System Directory, and open it from CPSU ONE. Part B adds only `CPSU_ONE_SYSTEM_CODE=<the system's code in CPSU ONE>` in the system's `.env`, then `php artisan config:clear` there. The public key is fetched from CPSU ONE automatically; no secret and no key is copied. (Copy `CPSU_ONE_PUBLIC_KEY` from the admin page only if the system's server cannot reach `https://one.cpsu.edu.ph`, or for local testing.)
