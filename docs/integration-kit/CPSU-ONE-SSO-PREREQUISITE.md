# CPSU ONE in-app prerequisite: open CPSU systems inside CPSU ONE

For the developer of any CPSU system (all are Laravel, and users log in with the email HRIS has). After **Part A**, employees open the system inside CPSU ONE's in-app tab and log in there with the system's own login. **No secret is needed.**

**Part B is optional:** one-click sign-in, so employees skip the system's login form. It also needs **no secret**: the system fetches CPSU ONE's **public key** from `https://one.cpsu.edu.ph/sso/public-key.pem`, which can check CPSU ONE's links but cannot make them. The only setting is the system's code.

## Before you start (people, not the agent)

- [ ] The system is served over **HTTPS** under `cpsu.edu.ph`.
- [ ] The system is registered in CPSU ONE → Admin → System Directory, and you know its **code** (e.g. `CISS`).

## How to start

1. Copy this file into the system's repository as `docs/CPSU-ONE-SSO-PREREQUISITE.md`.
2. Open `CPSU-ONE-SSO-PROMPTS.md` (next to this file) and send its prompts to your AI coding agent in that repository: **Prompt 1** collects the system's details and changes nothing; **Prompt 2** does Part A. **Prompt 3** (Part B) only if one-click sign-in is wanted. Change only the System, Domain and Code lines.

The **code must match** the system's code in CPSU ONE → Admin → System Directory.

**Alternative** (the agent cannot read files, e.g. a chat window): replace the placeholders below yourself and paste everything below the line.

| Placeholder     | Meaning                                 | Example                           |
| --------------- | --------------------------------------- | --------------------------------- |
| `<SYSTEM_NAME>` | The system's name                       | CISS (Faculty Information System) |
| `<SYSTEM_CODE>` | Its code in CPSU ONE's System Directory | `CISS`                            |
| `<SYSTEM_URL>`  | Its address                             | `https://ciss.snow.cpsu.edu.ph`   |

The code below is copied from `docs/integration-kit/laravel/`; if that kit changes, update this file too.

---

You are working in the codebase of **<SYSTEM_NAME>**, a Laravel app served at `<SYSTEM_URL>`. Its users log in with the email recorded for them in CPSU HRIS. Let CPSU ONE (`https://one.cpsu.edu.ph`) show this system inside its in-app tab. Do **Part A** only, unless I ask for Part B.

## How it works

- **Part A (in-app):** CPSU ONE opens the system's normal address inside a frame. Today the browser refuses because the system (or its web server) sends `X-Frame-Options: SAMEORIGIN`. Part A replaces that, for this app's responses only, with `Content-Security-Policy: frame-ancestors 'self' <CPSU ONE>`, so CPSU ONE may frame it and no other site may. The employee logs in inside the frame with the system's own login. CPSU ONE and the system are both on `cpsu.edu.ph` (same site), so the login cookie works in the frame with Laravel's default `SameSite=Lax`.
- **Part B (optional, one-click):** CPSU ONE adds `?email=<lowercased email>&timestamp=<unix seconds>&aud=<this system's code>&cpsu_sig=<signature>` to the address. The signature is RSA-SHA256 over `email|timestamp|CODE`, made with CPSU ONE's private key, which never leaves CPSU ONE. The system checks it with CPSU ONE's public key (fetched over HTTPS, cached, and the last good copy kept if CPSU ONE is briefly down), refuses links made for another system's code, older than 60 seconds or used before, and logs in the **existing** account with that email.

## Step 0: check before you write anything

- The system is Laravel and its users log in with their HRIS email; do not check that. Note the Laravel version (`bootstrap/app.php` for 11+, `app/Http/Kernel.php` for 10 or older).
- Find where `X-Frame-Options` or `Content-Security-Policy` is sent: Laravel middleware, a package, or the web server config (`.htaccess`, Apache vhost, nginx). If it comes from the web server, say so and give me the exact line to change, because the middleware below cannot remove a header the web server adds after Laravel.
- If several apps share one domain (e.g. `is.cpsu.edu.ph/fdt` and `is.cpsu.edu.ph/doctrack`), the change must apply to this app only.
- For Part B only: the user model and email column (assumed `App\Models\User` and `email`), the login route name (assumed `login`), an active/disabled flag, and a working cache store (shared store if several servers).
- Do not change existing login, CSRF or session behavior beyond what is listed here.

## Part A: in-app (required, no secret)

### A1. Create this file

### `app/Http/Middleware/AllowCpsuOneFrame.php`

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Lets CPSU ONE show this system inside its in-app tabs, and no other site.
 * Allowed parents come from CPSU_ONE_FRAME_ANCESTORS (space-separated).
 */
class AllowCpsuOneFrame
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        $ancestors = trim((string) config('services.cpsu_one.frame_ancestors'));

        if ($ancestors !== '') {
            $response->headers->remove('X-Frame-Options'); // the old header cannot list several sites; CSP replaces it
            $response->headers->set('Content-Security-Policy', "frame-ancestors 'self' {$ancestors}");
        }

        return $response;
    }
}
```

If the system already sends its own `Content-Security-Policy`, append `frame-ancestors 'self' <ancestors>` to that policy instead of replacing it.

If the system already sends its own `Content-Security-Policy`, append `frame-ancestors 'self' <ancestors>` to that policy instead of replacing it.

### A2. Register the middleware

Laravel 11 or newer, in `bootstrap/app.php` inside `->withMiddleware(function (Middleware $middleware) {`:

```php
$middleware->web(append: [
    \App\Http\Middleware\AllowCpsuOneFrame::class,
]);
```

Laravel 10 or older: add it at the end of the `'web'` group in `app/Http/Kernel.php`.

### A3. Config and `.env`

In `config/services.php`, inside the returned array (merge into an existing `cpsu_one` entry if there is one):

```php
'cpsu_one' => [
    'frame_ancestors' => env('CPSU_ONE_FRAME_ANCESTORS'),
],
```

In `.env.example` (key only) and the real `.env`:

```dotenv
# Sites allowed to show this system in a frame (space-separated)
CPSU_ONE_FRAME_ANCESTORS="https://one.cpsu.edu.ph"
```

Add `https://local.cpsu.edu.ph` (space-separated) only where a developer tests CPSU ONE locally. Leave `SESSION_SAME_SITE` at Laravel's default `lax`: CPSU ONE is on the same site, and `lax` keeps cross-site form protection stronger.

### A4. Test: `tests/Feature/CpsuOneFrameTest.php`

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;

class CpsuOneFrameTest extends TestCase
{
    public function test_cpsu_one_may_frame_pages_and_no_other_site_may()
    {
        config(['services.cpsu_one.frame_ancestors' => 'https://one.cpsu.edu.ph']);

        $this->get(route('login'))
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'self' https://one.cpsu.edu.ph")
            ->assertHeaderMissing('X-Frame-Options');
    }
}
```

Change `route('login')` if the login route has another name.

### A5. Verify

```bash
php artisan config:clear
php artisan test --filter=CpsuOneFrameTest
php artisan test
```

All tests must pass, including the system's existing ones. Report the files you added and changed, where `X-Frame-Options` came from, any web server change I must make, and the real test results.

## Part B: one-click sign-in (optional, no secret)

Do this only when I ask for it, after Part A.

### B1. Create these files

### `app/Http/Controllers/CpsuOneSsoController.php`

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * CPSU ONE one-click sign-in. CPSU ONE signs "email|timestamp|CODE" with its private key (RSA-SHA256);
 * this system checks it with CPSU ONE's PUBLIC key, fetched from CPSU ONE over HTTPS. No secret is kept here.
 * Link: ?email=<lowercased email>&timestamp=<unix seconds>&aud=<this system's code>&cpsu_sig=<base64url signature>
 * A refused link is logged here and reported to CPSU ONE (reason only), so its admins see why.
 */
class CpsuOneSsoController extends Controller
{
    private const KEY_CACHE = 'cpsu-one-sso:public-key';

    private const KEY_REFRESH_SECONDS = 600; // a replaced CPSU ONE key reaches this system within 10 minutes

    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'timestamp' => ['required', 'integer'],
            'aud' => ['required', 'string', 'max:50'],
            'cpsu_sig' => ['required', 'string', 'max:1024'],
        ]);

        $email = Str::lower($data['email']);
        $reason = $this->rejectReason($data, $email);

        // Existing accounts only. Add this system's own "active" check here if it has one.
        $user = $reason === null ? User::where('email', $email)->first() : null;
        $reason ??= $user ? null : 'no_account';

        if ($reason !== null) {
            Log::warning('cpsu-one-sso.rejected', ['reason' => $reason, 'ip' => $request->ip()]); // never log the link
            $this->reportToCpsuOne($reason, $data['cpsu_sig']);

            return redirect()->route('login')->withErrors([
                'email' => 'This sign-in link has expired or your account is not registered here. Open the system again from CPSU ONE.',
            ]);
        }

        // Someone else signed in on this browser: switch to the CPSU ONE user.
        if (Auth::check() && Auth::id() !== $user->getKey()) {
            Auth::logout();
            $request->session()->invalidate();
        }

        Auth::login($user);
        $request->session()->regenerate();
        Log::info('cpsu-one-sso.login', ['user_id' => $user->getKey()]);

        return redirect()->intended('/'); // the redirect also removes the link from the address bar
    }

    /** Null when the link is genuine, fresh, for this system and unused; otherwise why not. Cheap checks first. */
    private function rejectReason(array $data, string $email): ?string
    {
        $code = Str::upper((string) config('services.cpsu_one.code'));

        if ($code === '' || ! hash_equals($code, Str::upper($data['aud']))) {
            return 'other_system'; // made for another system, or CPSU_ONE_SYSTEM_CODE is not set
        }
        if (abs(now()->timestamp - (int) $data['timestamp']) > 60) {
            return 'expired';
        }
        if (($publicKey = $this->publicKey()) === null) {
            return 'no_key';
        }
        $signature = (string) base64_decode(strtr($data['cpsu_sig'], '-_', '+/'));
        if (openssl_verify("{$email}|{$data['timestamp']}|{$code}", $signature, $publicKey, OPENSSL_ALGO_SHA256) !== 1) {
            return 'bad_signature';
        }
        if (! Cache::add('cpsu-one-sso:'.hash('sha256', $data['cpsu_sig']), true, now()->addMinutes(2))) {
            return 'already_used';
        }

        return null;
    }

    /**
     * Tells CPSU ONE why, after the response is sent (the employee never waits). Sends only this system's code,
     * the reason and a sha256 of the signature, which CPSU ONE matches to the click; never the email or the link.
     */
    private function reportToCpsuOne(string $reason, string $cpsuSig): void
    {
        $url = rtrim((string) config('services.cpsu_one.url'), '/').'/sso/report';
        $payload = ['aud' => Str::upper((string) config('services.cpsu_one.code')), 'reason' => $reason, 'link' => hash('sha256', $cpsuSig)];

        dispatch(function () use ($url, $payload) {
            try {
                Http::timeout(5)->post($url, $payload);
            } catch (Throwable) {
                // Reporting is best effort: CPSU ONE down must never affect this system.
            }
        })->afterResponse();
    }

    /**
     * CPSU ONE's public key: CPSU_ONE_PUBLIC_KEY if set (local testing, or a server with no outbound access),
     * otherwise fetched from CPSU ONE and cached. If CPSU ONE cannot be reached, the last good key keeps working.
     */
    private function publicKey(): ?\OpenSSLAsymmetricKey
    {
        if ($override = config('services.cpsu_one.public_key')) {
            return openssl_pkey_get_public((string) base64_decode((string) $override)) ?: null;
        }

        $cached = Cache::get(self::KEY_CACHE);
        if (is_array($cached) && now()->timestamp - $cached['at'] < self::KEY_REFRESH_SECONDS) {
            return openssl_pkey_get_public($cached['pem']) ?: null;
        }

        try {
            // Fixed address from config over verified HTTPS, never from the request.
            $pem = Http::timeout(5)->get(rtrim((string) config('services.cpsu_one.url'), '/').'/sso/public-key.pem')->throw()->body();
            if (openssl_pkey_get_public($pem)) {
                Cache::forever(self::KEY_CACHE, ['pem' => $pem, 'at' => now()->timestamp]);

                return openssl_pkey_get_public($pem);
            }
        } catch (Throwable $e) {
            Log::warning('cpsu-one-sso.key-fetch-failed', ['error' => $e->getMessage()]);
        }

        if (is_array($cached)) {
            Cache::forever(self::KEY_CACHE, ['pem' => $cached['pem'], 'at' => now()->timestamp]); // retry in 10 min, not on every click

            return openssl_pkey_get_public($cached['pem']) ?: null;
        }

        return null;
    }
}
```

### `app/Http/Middleware/ForwardCpsuOneLogin.php`

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Any page opened from CPSU ONE with a sign-in link (e.g. /login?email=…&cpsu_sig=…) goes to the cpsu-one-sso route first. */
class ForwardCpsuOneLogin
{
    private const PARAMS = ['email', 'timestamp', 'aud', 'cpsu_sig'];

    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('GET')
            && $request->filled(self::PARAMS)
            && ! $request->routeIs('cpsu-one-sso')) {
            return redirect()->route('cpsu-one-sso', $request->only(self::PARAMS));
        }

        return $next($request);
    }
}
```

### `routes/cpsu-one.php`

```php
<?php

use App\Http\Controllers\CpsuOneSsoController;
use Illuminate\Support\Facades\Route;

// CPSU ONE sign-in. Loaded from routes/web.php: require __DIR__.'/cpsu-one.php';
Route::get('sso/cpsu-one', CpsuOneSsoController::class)
    ->middleware('throttle:20,1')
    ->name('cpsu-one-sso');
```

### `tests/Feature/CpsuOneSsoTest.php`

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CpsuOneSsoTest extends TestCase
{
    use RefreshDatabase;

    // TEST-ONLY key pair, never used anywhere else. The real public key is fetched from CPSU ONE.
    private const PRIVATE_KEY = <<<'PEM'
-----BEGIN PRIVATE KEY-----
MIIEvQIBADANBgkqhkiG9w0BAQEFAASCBKcwggSjAgEAAoIBAQDMDhrQN/zPPRXT
G4ivf5EJY1q74dctXjGL2BmWbePkDNdETQhc2sPgUaxlp9VXf3Q8Tr1kRp9D0nmP
fSCQvofl8njo0LkertUGH0Q9K+M62nDbQt8djvTuy/ywlLidZdbr7/i2rdxkqJre
h/gUV0Udvb6zrLL0uolKAudcnVNRFrIHxCT6KFqUsPsv/KzK/KP6znc2ayiGEKGg
jvvn243UvgV8Pv5/6ScgC+f4Rz+jUCq7eyREiXN4XZHGZ6x38THnW+2G0CIBorpu
JbjCTV9hTveb6HMvGZhofkGG5tQ8aoj06GHCN/3b0C/6t6HgKN0b5/iTLyzAfJDp
8ml/veAhAgMBAAECggEAD/hHoBr4THDTroYLDG8lAabWtk8ZGSoezGV2hTJ8VtVW
xffrFbdNBAHoW+axeKEB5BQRLadQS3gjaY00WVesCPKmhKlh35VKbemlsc2SQawl
unyb5nM710eRiHFZ7H7zUzD2AQ1k1bTotU36EVTOKjh208GKRO3SFP/arcHQquRs
6uEdXBO/20z7T9WYUfAprFlnGXV8nrcxVotvFXCTwAyT9hRwKEwVaXmfOXkMxJFN
w9qAjX2WLOykhgfl1zjEuxoyf29qNYbZl4vOjdCaKxATnie/OfjqJAhQm7Fe1VS7
DpdmI88TP1zrvKiVZZ9ETzSwoAtWhT5JmvZsh8YyFQKBgQD+1ntHPiRwgyOTnGcI
RSCR/m6aEhD5kDftTZNJzDAeHrqC+jQmeQhuM/kGdakLzh/DmyMNAYNS1ddYcSoM
xQ3OVMaeRRlfe4IrU4d5/sCbio/KxxXUu+0IJ5efyvjUMCrrocnu2cAZVM4NYfOn
GMKfETZRa/oPjYFm3TJbBM5mTQKBgQDM/FXV2fCo/ncTegBSGLzIXrigJyfObge3
4pgOyIerY/WkaBfqyTZxci8jMGAK2X+picTKS2gA/Y4kRR58SOiGHRUxwr9oe4Bc
vX0JXXGsF/PCoyakeEyyWH6eG1hF2OcuY4NMz6SuZbeiFmF+Q7drHgnxN+eaPWsD
2uVB8QbzJQKBgQCQiq7ZtdGNT5R6QRffhPX4WMv674xZQQe3vWxxSzNvohY//BJg
T/4MI8Z3d30uiPdTR0cWNWl7Lnc6XtVu8MXn5gXR93dwxOkMEhChjXFJx8nPRiSH
yR+kpHBH3iRMlhWCGP4kT7W5qHRG+uvsNwsMlgKtJAVtlOF0qrnJDmzTcQKBgCBw
MhkkYvwrQKa5YMGdHorKyoa1i4wUR25nEk8MlsOdjurUeixyaQYs3p6/8gLlhllK
7vRgWHYHqe29bmSWmQ1YHtmACxA6swZ6CgZoXiuwoqeDcAMI8oIqlObqRt7Ow07I
+qc2GMZsXFHvHsB/cNAnscUVZrY2z++NPUhhHwttAoGAKP24/1EHB4i1mhkXs2+H
r7KQe3FP9touOFMl0EWPtCwU3HYkwMM+q5SHrHOVdUmsdtwdNdCDs8TRJzn+IkYZ
DzmoO3D66hbL3z0rGCYbiwts8JJPhiCidZFbeGzoozJethG1GfdNhx0i6kxstaE6
cO7mTkOx6Hos2HJ8Y2NS5Ew=
-----END PRIVATE KEY-----
PEM;

    private const PUBLIC_KEY = <<<'PEM'
-----BEGIN PUBLIC KEY-----
MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEAzA4a0Df8zz0V0xuIr3+R
CWNau+HXLV4xi9gZlm3j5AzXRE0IXNrD4FGsZafVV390PE69ZEafQ9J5j30gkL6H
5fJ46NC5Hq7VBh9EPSvjOtpw20LfHY707sv8sJS4nWXW6+/4tq3cZKia3of4FFdF
Hb2+s6yy9LqJSgLnXJ1TURayB8Qk+ihalLD7L/ysyvyj+s53NmsohhChoI7759uN
1L4FfD7+f+knIAvn+Ec/o1Aqu3skRIlzeF2Rxmesd/Ex51vthtAiAaK6biW4wk1f
YU73m+hzLxmYaH5BhubUPGqI9Ohhwjf929Av+reh4CjdG+f4ky8swHyQ6fJpf73g
IQIDAQAB
-----END PUBLIC KEY-----
PEM;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.cpsu_one.url' => 'https://one.cpsu.edu.ph',
            'services.cpsu_one.code' => 'TESTSYS',
            'services.cpsu_one.public_key' => base64_encode(self::PUBLIC_KEY), // override; the fetch tests clear it
            'services.cpsu_one.frame_ancestors' => 'https://one.cpsu.edu.ph',
        ]);
    }

    /** A link exactly as CPSU ONE builds it. */
    private function link(string $email, ?int $time = null, string $aud = 'TESTSYS'): array
    {
        $time ??= now()->timestamp;
        openssl_sign(strtolower($email).'|'.$time.'|'.$aud, $signature, self::PRIVATE_KEY, OPENSSL_ALGO_SHA256);

        return ['email' => $email, 'timestamp' => $time, 'aud' => $aud,
            'cpsu_sig' => rtrim(strtr(base64_encode($signature), '+/', '-_'), '=')];
    }

    public function test_a_signed_link_logs_the_employee_in_once()
    {
        $user = User::factory()->create(['email' => 'juan@cpsu.edu.ph']);
        $link = $this->link('Juan@cpsu.edu.ph');

        $this->get(route('cpsu-one-sso', $link))->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        auth()->logout();
        $this->get(route('cpsu-one-sso', $link))->assertRedirect(route('login')); // replay refused
        $this->assertGuest();
    }

    public function test_tampered_expired_other_system_or_unknown_links_are_refused()
    {
        User::factory()->create(['email' => 'juan@cpsu.edu.ph']);

        $tampered = $this->link('juan@cpsu.edu.ph');
        $tampered['email'] = 'pedro@cpsu.edu.ph';

        foreach ([
            $tampered,                                                 // email changed after signing
            $this->link('juan@cpsu.edu.ph', now()->timestamp - 300),  // expired
            $this->link('juan@cpsu.edu.ph', aud: 'OTHERSYS'),         // made for another system
            $this->link('nobody@cpsu.edu.ph'),                         // not registered here
        ] as $link) {
            $this->get(route('cpsu-one-sso', $link))->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_the_public_key_is_fetched_from_cpsu_one_and_cached()
    {
        config(['services.cpsu_one.public_key' => null]);
        Http::fake(['one.cpsu.edu.ph/sso/public-key.pem' => Http::response(self::PUBLIC_KEY)]);
        $user = User::factory()->create(['email' => 'juan@cpsu.edu.ph']);

        $this->get(route('cpsu-one-sso', $this->link('juan@cpsu.edu.ph')))->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        auth()->logout();
        $this->get(route('cpsu-one-sso', $this->link('juan@cpsu.edu.ph', now()->timestamp - 1)))->assertRedirect('/');
        Http::assertSentCount(1); // the second sign-in used the cached key
    }

    public function test_the_last_good_key_keeps_working_when_cpsu_one_is_unreachable()
    {
        config(['services.cpsu_one.public_key' => null]);
        Http::fake(['one.cpsu.edu.ph/sso/public-key.pem' => Http::response(self::PUBLIC_KEY)]);
        User::factory()->create(['email' => 'juan@cpsu.edu.ph']);
        $this->get(route('cpsu-one-sso', $this->link('juan@cpsu.edu.ph')))->assertRedirect('/');
        auth()->logout();

        $this->travel(11)->minutes(); // cached key is due for a refresh
        Http::fake(['*' => Http::response('down', 503)]);
        $this->get(route('cpsu-one-sso', $this->link('juan@cpsu.edu.ph')))->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_without_any_key_nobody_is_signed_in()
    {
        config(['services.cpsu_one.public_key' => null]);
        Http::fake(['*' => Http::response('down', 503)]);
        User::factory()->create(['email' => 'juan@cpsu.edu.ph']);

        $this->get(route('cpsu-one-sso', $this->link('juan@cpsu.edu.ph')))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_a_refused_link_is_reported_to_cpsu_one_with_the_reason_only()
    {
        Http::fake(['one.cpsu.edu.ph/sso/report' => Http::response('', 204)]);
        User::factory()->create(['email' => 'juan@cpsu.edu.ph']);

        $tampered = $this->link('juan@cpsu.edu.ph');
        $tampered['email'] = 'pedro@cpsu.edu.ph';
        $this->get(route('cpsu-one-sso', $tampered))->assertRedirect(route('login'));
        $this->get(route('cpsu-one-sso', $this->link('nobody@cpsu.edu.ph')))->assertRedirect(route('login'));

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/sso/report') && $r['reason'] === 'bad_signature'
            && $r['aud'] === 'TESTSYS' && $r['link'] === hash('sha256', $tampered['cpsu_sig']) && ! str_contains($r->body(), 'cpsu.edu.ph'));
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/sso/report') && $r['reason'] === 'no_account');
    }

    public function test_login_page_forwards_signed_links_and_cpsu_one_may_frame_pages()
    {
        $link = $this->link('juan@cpsu.edu.ph');

        $this->get(route('login', $link))->assertRedirect(route('cpsu-one-sso', $link));
        $this->get(route('login'))->assertHeader('Content-Security-Policy', "frame-ancestors 'self' https://one.cpsu.edu.ph");
    }
}
```

The test's key pair is for the test only. Adjust the factory fields if the system's user factory needs more (for example an `active` flag), and the redirect target if `redirect()->intended('/')` is not the system's home. The controller uses Laravel's `Http` client: if `guzzlehttp/guzzle` is not installed, run `composer require guzzlehttp/guzzle`.

When a link is refused, the controller logs the reason here (`cpsu-one-sso.rejected`) and reports it to CPSU ONE (`POST /sso/report`: this system's code, the reason and a sha256 of the signature, never the email or the link), after the response, so CPSU ONE's admins see why on the system's page. Keep the reason names: other_system, expired, no_key, bad_signature, already_used, no_account. If the system has its own account checks (for example inactive employees), report them as no_account.

### B2. Wire them in

1. At the end of `routes/web.php`: `require __DIR__.'/cpsu-one.php';`
2. Register `\App\Http\Middleware\ForwardCpsuOneLogin::class` in the `web` group, next to `AllowCpsuOneFrame` (same place as A2).
3. In `config/services.php`, add to the `cpsu_one` entry:

    ```php
    'url' => env('CPSU_ONE_URL', 'https://one.cpsu.edu.ph'),
    'code' => env('CPSU_ONE_SYSTEM_CODE'),
    'public_key' => env('CPSU_ONE_PUBLIC_KEY'), // optional override; normally left empty
    ```

4. In `.env.example` and the real `.env`:

    ```dotenv
    # This system's code in CPSU ONE (links made for other systems are refused)
    CPSU_ONE_SYSTEM_CODE=<SYSTEM_CODE>
    # Leave empty: the key is fetched from CPSU ONE. Set it only for local testing or a server
    # that cannot reach CPSU ONE (copy from CPSU ONE → Admin → System Directory → this system).
    CPSU_ONE_PUBLIC_KEY=
    ```

### B3. Verify

```bash
php artisan config:clear
php artisan route:list --name=cpsu-one-sso
php artisan test --filter=CpsuOneSsoTest
php artisan test
curl -s https://one.cpsu.edu.ph/sso/public-key.pem | head -1   # from this server: should print -----BEGIN PUBLIC KEY-----
```

## Rules

- Do not change the system's normal login; it must keep working for people who do not come from CPSU ONE.
- Allow framing only by the sites in `CPSU_ONE_FRAME_ANCESTORS`, never `*`.
- Part B: never log the full link or the signature. Do not create accounts from the link, and do not weaken the code (aud) check, the 60-second window or the one-time check. The server clock must be correct (NTP).
- Do not commit or push.

---

## After the agent is done (people, not the agent)

**Part A:**

1. Deploy the system with `CPSU_ONE_FRAME_ANCESTORS="https://one.cpsu.edu.ph"` in its `.env`, run `php artisan config:clear`, and make any web server change the agent reported.
2. **CPSU ONE → Admin → System Directory → the system:** URL `<SYSTEM_URL>`, Integration method **CPSU ONE sign-in**, status Active. No secret is needed: it opens in-app with the system's own login.
3. **Try it:** sign in to CPSU ONE and open the system. Its login page should appear inside CPSU ONE. If the frame is blank or refused, the system still sends `X-Frame-Options`: check with `curl -sI <SYSTEM_URL> | grep -i frame`.

**Part B (only if done):**

1. Put `CPSU_ONE_SYSTEM_CODE=<SYSTEM_CODE>` in the system's `.env` (the code shown in CPSU ONE → Admin → System Directory), deploy, run `php artisan config:clear`. Nothing else to copy: the public key is fetched from CPSU ONE.
2. The system's server must be able to reach `https://one.cpsu.edu.ph` (outbound HTTPS). If it cannot, copy `CPSU_ONE_PUBLIC_KEY` from the admin page into its `.env` instead.
3. Open the system from CPSU ONE: you should land in it already logged in. If you get "This sign-in link has expired…", check the code matches, both server clocks are right, and your CPSU email exists as an account in the system.

## Systems

Track each system here as it is connected.

| System   | Code       | Address                           | In-app (Part A)                         | One-click (Part B, optional) | Tested |
| -------- | ---------- | --------------------------------- | --------------------------------------- | ---------------------------- | ------ |
| CISS     | `CISS`     | `https://ciss.snow.cpsu.edu.ph`   | ☐                                       | ☐                            | ☐      |
| FDT      | `FDT`      | `https://is.cpsu.edu.ph/fdt`      | ☐ (sends `X-Frame-Options: SAMEORIGIN`) | ☐                            | ☐      |
| DocTrack | `DOCTRACK` | `https://is.cpsu.edu.ph/doctrack` | ☐                                       | Has `/sso/konekta` already   | ☐      |
