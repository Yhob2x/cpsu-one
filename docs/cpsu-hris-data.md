# Connect Konekta to CPSU HRIS

**Goal:** only active CPSU employees can sign in to Konekta. HRIS holds the official list of employees, so Konekta asks HRIS before it signs anyone in.

```
1. The person signs in with Google in Konekta
2. Google confirms their email
3. Konekta asks HRIS: "May this email sign in?"
4. HRIS answers:  allowed = true   ->  Konekta signs them in
                  allowed = false  ->  Konekta shows why and does not sign them in
```

This file has three parts:

- **Part 1** is for the person setting it up.
- **Part 2** is a prompt to paste into your AI coding agent.
- **Part 3** is the API reference, for both.

---

## Part 1: What you need to do

1. **Get the token** from the HRIS administrator. Ask for it privately, not in a group chat or screenshot.
2. **Add these two lines to Konekta's `.env`**, on the server and on any computer you test from:

    ```
    HRIS_API_URL=https://hris.cpsu.edu.ph/api
    HRIS_V1_API_TOKEN="paste-the-token-here"
    ```

3. **Test the connection.** Replace the token and the email with real ones:

    ```bash
    curl -X POST https://hris.cpsu.edu.ph/api/v1/employees/check-email \
      -H "Authorization: Bearer PASTE_TOKEN_HERE" \
      -H "Accept: application/json" \
      -H "Content-Type: application/json" \
      -d '{"org_email": "your.name@cpsu.edu.ph"}'
    ```

    If the answer contains `"allowed": true`, the connection works.

4. **Copy this file into the Konekta project** as `docs/cpsu-hris-data.md`.
5. **Paste the prompt in Part 2** into your AI agent.
6. **Run `php artisan config:clear`** on the server after you deploy.

Never paste the token into the AI chat, the code or Git. It belongs only in `.env`.

---

## Part 2: Prompt for the AI agent

Copy everything in this box:

```text
Read docs/cpsu-hris-data.md first. Part 3 is the full API reference. Follow it exactly and do not invent endpoints or fields.

TASK
Before Konekta signs anyone in with Google, check their email with CPSU HRIS. Sign them in only if HRIS answers "allowed": true.

BEFORE YOU CODE
1. Find the Google sign-in callback, the users table, the User model and any other way to sign in.
2. Tell me briefly what you found and which files you will change.
3. If users can sign in another way, or some current users are not HRIS employees, ask me how to treat them. Do not lock them out or change those logins without asking.

BUILD
1. In config/services.php, ADD an "hris" entry with "url" from HRIS_API_URL and "token" from HRIS_V1_API_TOKEN. Keep all existing entries.
2. Add both names to .env.example with empty values.
3. Create app/Services/HrisEmployeeCheck.php using the code in Part 3.
4. In the Google callback, call it after Google returns the user and BEFORE Auth::login() and before any user is created or updated.
5. If it is not allowed, do not sign in. Go back to the login page with the message for that reason from Part 3.
6. If it is allowed, find or create the Konekta user:
   - Add a nullable, unique hris_employee_id column to users and store data.id in it.
   - Look for the user by hris_employee_id first. If there is none, look by email among users with no hris_employee_id, and link that user.
   - If the email belongs to a user linked to a different hris_employee_id, refuse the sign-in and log it.
   - Update the name and email from HRIS. Do not change the user's role or permissions.

RULES
- Use only the email Google confirmed. Never use an email from a form, URL or query string.
- If HRIS is down, slow or returns an error, refuse the sign-in. Never let someone in unchecked.
- Check "allowed", not only the HTTP status. A refused person also returns status 200.
- Call HRIS only from the server. Never send the token to the browser.
- Never print, log or commit the token. Do not ask me to paste it in chat.
- Read it with config('services.hris.token'), not env(), outside the config files.
- Do not replace or rewrite existing features. Make the smallest change that works.

TESTS
Use Http::fake(); do not call the real HRIS. Cover:
- an allowed employee is signed in and linked by hris_employee_id
- not_found, suspended and duplicate_email are refused and no user is created
- HRIS returning an error, or not reachable, is refused
- an existing user is linked, not duplicated, and keeps their role

WHEN DONE
Run the tests. Then list the files you changed, the test results, and anything I must do on the server.
```

---

## Part 3: API reference

### Basics

|          |                                                            |
| -------- | ---------------------------------------------------------- |
| Base URL | `https://hris.cpsu.edu.ph/api/v1`                          |
| Method   | `POST` for every endpoint, even when only reading          |
| Data     | Read-only; nothing in HRIS can be changed through this API |
| Token    | Expires one year after it is created                       |

Headers for every request:

```
Authorization: Bearer <token>
Accept: application/json
Content-Type: application/json
```

### Endpoints

| Endpoint                 | Body                           | What it returns                            |
| ------------------------ | ------------------------------ | ------------------------------------------ |
| `/employees/check-email` | `{"org_email": "..."}`         | Whether this person may sign in            |
| `/employees/list`        | `{"page": 1, "per_page": 100}` | All employees, page by page                |
| `/employees/{id}`        | none                           | One employee                               |
| `/offices/list`          | `{"page": 1, "per_page": 100}` | All offices with their heads, page by page |
| `/offices/{id}`          | none                           | One office                                 |

Konekta needs only `/employees/check-email` for sign-in. The others are there if you need them.

### Check an email

Request body:

```json
{ "org_email": "juan.delacruz@cpsu.edu.ph" }
```

Answer when the person may sign in:

```json
{
    "allowed": true,
    "reason": null,
    "data": {
        "id": 123,
        "fullname": "JUAN SANTOS DELA CRUZ",
        "campus": "CPSU Main",
        "office": "REGISTRAR",
        "account_status": "Active",
        "org_email": "juan.delacruz@cpsu.edu.ph",
        "gender": "Male"
    }
}
```

Answer when the person may not sign in:

```json
{ "allowed": false, "reason": "suspended", "data": null }
```

| `reason`          | Meaning                                                                          | Message to show                                                |
| ----------------- | -------------------------------------------------------------------------------- | -------------------------------------------------------------- |
| `not_found`       | No employee has this email                                                       | Your email is not registered in HRIS. Please contact HR.       |
| `suspended`       | The HRIS account is suspended                                                    | Your HRIS account is suspended. Please contact HR.             |
| `duplicate_email` | More than one employee has this email                                            | Your email is on more than one HRIS record. Please contact HR. |
| `unavailable`     | HRIS could not be reached. This comes from the Konekta code below, not from HRIS | HRIS cannot be reached right now. Please try again.            |

Upper and lower case in the email do not matter.

### Employee fields

| Field            | Type           | Notes                                                                |
| ---------------- | -------------- | -------------------------------------------------------------------- |
| `id`             | number         | The employee's permanent ID. Use this to match people, not the email |
| `fullname`       | text           | First, middle and last name, then suffix                             |
| `campus`         | text or `null` |                                                                      |
| `office`         | text or `null` |                                                                      |
| `account_status` | text           | `Active` or `Suspended`                                              |
| `org_email`      | text or `null` | Some employees share an email                                        |
| `gender`         | text or `null` | `Male` or `Female`                                                   |

### Lists

`/employees/list` and `/offices/list` return the records in `data`, and the page numbers in `meta`:

```json
{
    "data": [],
    "meta": {
        "current_page": 1,
        "last_page": 14,
        "per_page": 100,
        "total": 1303
    }
}
```

- `per_page` is 25 if you leave it out, and 100 at most.
- To get everyone, request page 1 up to `last_page`.
- The employee list includes suspended employees.

`/employees/{id}` and `/offices/{id}` return one record inside `data`.

### Office fields

```json
{
    "id": 45,
    "name": "REGISTRAR",
    "head": { "name": "MARIA REYES SANTOS", "designation": "Registrar III" }
}
```

`head` is `null` when no head is assigned. `designation` is the head's own position, and can also be `null`.

### Errors

| Status | Meaning                                              | What to do                                        |
| ------ | ---------------------------------------------------- | ------------------------------------------------- |
| 401    | The token is missing, wrong or expired               | Check `.env`, then run `php artisan config:clear` |
| 403    | No permission, or the request did not use `https://` | Check the URL, or ask the HRIS administrator      |
| 404    | Wrong address, or no record has that ID              | Check the URL                                     |
| 405    | The request was not sent as `POST`                   | Use `POST`                                        |
| 422    | A value is missing or invalid                        | Check the body                                    |
| 429    | Too many requests                                    | Wait a minute and try again                       |

Limits per minute: 600 for `/employees/check-email`, and 60 for all the other endpoints together.

### Laravel code

`config/services.php`, added inside the returned array:

```php
'hris' => [
    'url' => env('HRIS_API_URL'),
    'token' => env('HRIS_V1_API_TOKEN'),
],
```

`app/Services/HrisEmployeeCheck.php`:

```php
<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class HrisEmployeeCheck
{
    // Returns ['allowed' => bool, 'reason' => ?string, 'data' => ?array].
    public function check(string $email): array
    {
        try {
            $result = Http::withToken(config('services.hris.token'))
                ->acceptJson()
                ->timeout(10)
                ->post(config('services.hris.url').'/v1/employees/check-email', ['org_email' => $email])
                ->throw()
                ->json();
        } catch (\Throwable $e) {
            report($e);

            // HRIS can't be reached: never let the person in unchecked.
            return ['allowed' => false, 'reason' => 'unavailable', 'data' => null];
        }

        return ($result['allowed'] ?? false) === true
            ? $result
            : ['allowed' => false, 'reason' => $result['reason'] ?? 'unavailable', 'data' => null];
    }
}
```

In the Google callback, before `Auth::login()`. Change `$googleUser` and `/login` to match the project:

```php
$check = app(\App\Services\HrisEmployeeCheck::class)->check($googleUser->getEmail());

if (! $check['allowed']) {
    return redirect('/login')->with('error', match ($check['reason']) {
        'suspended' => 'Your HRIS account is suspended. Please contact HR.',
        'duplicate_email' => 'Your email is on more than one HRIS record. Please contact HR.',
        'unavailable' => 'HRIS cannot be reached right now. Please try again.',
        default => 'Your email is not registered in HRIS. Please contact HR.',
    });
}

$employee = $check['data']; // find or create the Konekta user with $employee['id']
```

The names, emails and IDs in this file are examples, not real records.
