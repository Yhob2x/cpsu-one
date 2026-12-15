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
