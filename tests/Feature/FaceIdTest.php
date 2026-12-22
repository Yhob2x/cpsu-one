<?php

namespace Tests\Feature;

use App\Integrations\FaceId\FaceIdService;
use App\Models\FaceEnrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FaceIdTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'fid_test_not_a_real_key';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.faceid' => ['base_url' => 'https://faceid.test/v2', 'key' => self::KEY, 'timeout' => 15]]);
    }

    private function user(): User
    {
        $user = $this->employee();
        $user->update(['hris_employee_id' => 463]);

        return $user;
    }

    /** @param array<string, mixed> $data */
    private static function ok(array $data, int $status = 200): mixed
    {
        return Http::response(['success' => true, 'message' => 'OK', 'data' => $data, 'meta' => ['request_id' => 'req-ok', 'processing_ms' => 5]], $status);
    }

    /** @param array<string, string> $headers */
    private static function error(string $code, int $status, array $headers = []): mixed
    {
        return Http::response(['success' => false, 'message' => 'Failed', 'error' => ['code' => $code, 'message' => 'Failed'], 'meta' => ['request_id' => 'req-123', 'processing_ms' => 5]], $status, $headers);
    }

    /** @return list<UploadedFile> */
    private static function pictures(int $count = 3): array
    {
        return array_map(fn ($i) => UploadedFile::fake()->image("face$i.jpg", 640, 480), range(1, $count));
    }

    /** @return array<string, list<string>> multipart field name => values (pictures as "<file>") */
    private static function fields(Request $request): array
    {
        return collect($request->data())->groupBy('name')
            ->map(fn ($parts) => $parts->map(fn ($p) => isset($p['filename']) ? '<file>' : (string) $p['contents'])->all())
            ->all();
    }

    public function test_the_scan_page_says_whether_face_id_is_set_up_and_registered()
    {
        $user = $this->user();
        $this->actingAs($user)->get('/scan')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('scan/Index')
            ->where('face', ['enabled' => true, 'hasEmployeeId' => true, 'registered' => false, 'photoFallback' => false]));

        $user->faceEnrollment()->create(['person_id' => 'EMP0463', 'registered_at' => now()]);
        config(['services.faceid.key' => FaceIdService::PLACEHOLDER_KEY]);
        $this->actingAs($user->fresh())->get('/scan')->assertInertia(fn (Assert $page) => $page
            ->where('face', ['enabled' => false, 'hasEmployeeId' => true, 'registered' => true, 'photoFallback' => false]));
    }

    public function test_registration_records_consent_then_sends_the_pictures_with_consent_yes()
    {
        Http::fake(['faceid.test/v2/register' => self::ok(['person_id' => 'EMP0463', 'samples' => 3, 'quality' => []], 201)]);

        $this->actingAs($user = $this->user())
            ->post('/face/enroll', ['consent' => '1', 'images' => self::pictures(), 'poses' => ['front', 'left', 'right']], ['Accept' => 'application/json'])
            ->assertCreated()->assertJson(['registered' => true, 'samples' => 3]);

        $enrollment = $user->faceEnrollment()->firstOrFail();
        $this->assertSame('EMP0463', $enrollment->person_id);
        $this->assertSame(FaceEnrollment::CONSENT_METHOD, $enrollment->consent_method);
        $this->assertNotNull($enrollment->consented_at);
        $this->assertNotNull($enrollment->registered_at);

        Http::assertSent(function (Request $request) {
            $fields = self::fields($request);

            return $request->method() === 'POST'
                && $request->url() === 'https://faceid.test/v2/register'
                && $request->hasHeader('Authorization', 'Bearer '.self::KEY)
                && $fields['person_id'] === ['EMP0463']
                && $fields['consent'] === ['yes']
                && $fields['image'] === ['<file>', '<file>', '<file>']
                && $fields['pose'] === ['front', 'left', 'right'];
        });
    }

    public function test_registration_needs_consent_and_three_pictures()
    {
        Http::fake();

        $this->actingAs($this->user())
            ->post('/face/enroll', ['images' => self::pictures(2)], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors(['consent', 'images']);

        Http::assertNothingSent();
        $this->assertDatabaseCount('face_enrollments', 0);
    }

    public function test_a_leftover_face_under_another_id_is_replaced_by_the_new_registration()
    {
        Http::fake([
            'faceid.test/v2/register' => Http::sequence()
                ->push(['success' => false, 'message' => 'Failed', 'error' => ['code' => 'duplicate_face', 'message' => 'Duplicate'], 'meta' => ['request_id' => 'd']], 409)
                ->push(['success' => true, 'message' => 'OK', 'data' => ['person_id' => 'EMP0463', 'samples' => 3], 'meta' => ['request_id' => 'r']], 201),
            'faceid.test/v2/identify' => self::ok(['matched' => true, 'person_id' => '2026-001', 'score' => 0.9]),
            'faceid.test/v2/faces/2026-001' => self::ok(['deleted' => true]),
        ]);

        $this->actingAs($user = $this->user())
            ->post('/face/enroll', ['consent' => '1', 'images' => self::pictures()], ['Accept' => 'application/json'])
            ->assertCreated()->assertJson(['registered' => true]);

        $this->assertNotNull($user->faceEnrollment->registered_at);
        Http::assertSent(fn (Request $r) => $r->method() === 'DELETE' && str_ends_with($r->url(), '/faces/2026-001'));
        $this->assertDatabaseHas('activity_logs', ['action' => 'face.leftover_removed', 'user_id' => $user->id]);
    }

    public function test_another_employees_face_is_never_taken_over()
    {
        $other = $this->employee();
        $other->faceEnrollment()->create([
            'person_id' => 'EMP0999', 'consented_at' => now(), 'consent_method' => FaceEnrollment::CONSENT_METHOD, 'registered_at' => now(),
        ]);
        Http::fake([
            'faceid.test/v2/register' => self::error('duplicate_face', 409),
            'faceid.test/v2/identify' => self::ok(['matched' => true, 'person_id' => 'EMP0999', 'score' => 0.9]),
        ]);

        $this->actingAs($user = $this->user())
            ->post('/face/enroll', ['consent' => '1', 'images' => self::pictures()], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJson(['code' => 'duplicate_face']);

        $this->assertNull($user->faceEnrollment->registered_at);
        Http::assertNotSent(fn (Request $r) => $r->method() === 'DELETE');
    }

    public function test_registering_again_replaces_the_template()
    {
        Http::fake([
            'faceid.test/v2/register' => self::error('already_registered', 409),
            'faceid.test/v2/faces/EMP0463' => self::ok(['person_id' => 'EMP0463', 'samples' => 3, 'quality' => []]),
        ]);

        $this->actingAs($this->user())
            ->post('/face/enroll', ['consent' => '1', 'images' => self::pictures()], ['Accept' => 'application/json'])
            ->assertCreated();

        Http::assertSent(fn (Request $request) => $request->method() === 'PUT' && $request->url() === 'https://faceid.test/v2/faces/EMP0463');
    }

    public function test_verify_returns_a_match_and_a_non_match_is_not_an_error()
    {
        Http::fake(['faceid.test/v2/verify' => Http::sequence()
            ->push(['success' => true, 'message' => 'OK', 'data' => ['matched' => true, 'person_id' => 'EMP0463', 'score' => 0.82, 'threshold' => 0.55, 'frames' => 1, 'reason' => null], 'meta' => ['request_id' => 'a']])
            ->push(['success' => true, 'message' => 'OK', 'data' => ['matched' => false, 'person_id' => 'EMP0463', 'score' => 0.21, 'threshold' => 0.55, 'frames' => 1, 'reason' => 'below_threshold'], 'meta' => ['request_id' => 'b']]),
        ]);
        $this->actingAs($this->user());

        $this->post('/face/verify', ['image' => self::pictures(1)[0]], ['Accept' => 'application/json'])
            ->assertOk()->assertExactJson(['matched' => true, 'score' => 0.82, 'threshold' => 0.55, 'reason' => null]);
        $this->post('/face/verify', ['image' => self::pictures(1)[0]], ['Accept' => 'application/json'])
            ->assertOk()->assertJson(['matched' => false, 'reason' => 'below_threshold']);

        Http::assertSent(fn (Request $request) => self::fields($request)['person_id'] === ['EMP0463']);
    }

    public function test_no_face_in_the_picture_asks_for_a_retake()
    {
        Http::fake(['faceid.test/v2/verify' => self::error('face_not_detected', 422)]);

        $this->actingAs($this->user())
            ->post('/face/verify', ['image' => self::pictures(1)[0]], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJson(['code' => 'face_not_detected', 'retake' => true, 'request_id' => 'req-123'])
            ->assertJsonPath('message', 'No face found. Face the camera in good light and try again.');
    }

    public function test_a_rejected_key_is_a_configuration_error_and_the_key_never_reaches_the_browser()
    {
        Http::fake(['faceid.test/*' => self::error('unauthorized', 401)]);

        $response = $this->actingAs($this->user())
            ->post('/face/verify', ['image' => self::pictures(1)[0]], ['Accept' => 'application/json'])
            ->assertStatus(503)->assertJson(['code' => 'unauthorized', 'retake' => false]);

        $this->assertStringNotContainsString(self::KEY, (string) $response->getContent());
    }

    public function test_a_rate_limit_waits_for_retry_after_and_retries_once()
    {
        Sleep::fake();
        Http::fake(['faceid.test/v2/verify' => Http::sequence()
            ->pushResponse(self::error('rate_limit_exceeded', 429, ['Retry-After' => '2']))
            ->push(['success' => true, 'message' => 'OK', 'data' => ['matched' => true, 'score' => 0.9, 'threshold' => 0.55, 'reason' => null], 'meta' => ['request_id' => 'c']]),
        ]);

        $this->actingAs($this->user())
            ->post('/face/verify', ['image' => self::pictures(1)[0]], ['Accept' => 'application/json'])
            ->assertOk()->assertJson(['matched' => true]);

        Sleep::assertSleptTimes(1);
        Sleep::assertSequence([Sleep::for(2)->seconds()]);
        Http::assertSentCount(2);
    }

    public function test_a_second_rate_limit_is_passed_on()
    {
        Sleep::fake();
        Http::fake(['faceid.test/v2/verify' => self::error('rate_limit_exceeded', 429, ['Retry-After' => '1'])]);

        $this->actingAs($this->user())
            ->post('/face/verify', ['image' => self::pictures(1)[0]], ['Accept' => 'application/json'])
            ->assertStatus(429)->assertJson(['code' => 'rate_limit_exceeded']);

        Http::assertSentCount(2);
    }

    public function test_removing_the_face_deletes_the_template_and_records_the_withdrawal()
    {
        Http::fake(['faceid.test/v2/faces/EMP0463' => self::ok(['deleted' => true])]);
        $user = $this->user();
        $user->faceEnrollment()->create(['person_id' => 'EMP0463', 'consented_at' => now(), 'registered_at' => now(), 'samples' => 3]);

        $this->actingAs($user)->deleteJson('/face')->assertOk()->assertJson(['registered' => false]);

        $enrollment = $user->faceEnrollment()->firstOrFail();
        $this->assertNull($enrollment->registered_at);
        $this->assertNotNull($enrollment->withdrawn_at);
        $this->assertNotNull($enrollment->consented_at); // kept as the consent history
        Http::assertSent(fn (Request $request) => $request->method() === 'DELETE');
    }

    public function test_status_reports_an_unknown_person_as_not_registered()
    {
        Http::fake(['faceid.test/v2/faces/EMP0463/status' => self::error('person_not_found', 404)]);

        $this->actingAs($this->user())->getJson('/face/status')->assertOk()->assertJson(['registered' => false]);
    }

    public function test_quality_check_without_a_face_is_not_ok()
    {
        Http::fake(['faceid.test/v2/quality-check' => self::ok(['faces' => 0, 'quality' => null])]);

        $this->actingAs($this->user())
            ->post('/face/quality-check', ['image' => self::pictures(1)[0], 'pose' => 'front'], ['Accept' => 'application/json'])
            ->assertOk()->assertJson(['ok' => false, 'faces' => 0]);
    }

    public function test_accounts_without_an_employee_id_and_a_missing_key_send_nothing()
    {
        Http::fake();

        $this->actingAs($this->employee())
            ->post('/face/verify', ['image' => self::pictures(1)[0]], ['Accept' => 'application/json'])
            ->assertUnprocessable();

        config(['services.faceid.key' => FaceIdService::PLACEHOLDER_KEY]);
        $this->actingAs($this->user())
            ->post('/face/verify', ['image' => self::pictures(1)[0]], ['Accept' => 'application/json'])
            ->assertStatus(503)->assertJson(['code' => 'not_configured']);

        Http::assertNothingSent();
    }

    public function test_the_check_command_tests_health_and_an_authenticated_call()
    {
        Http::fake([
            'faceid.test/v2/health' => self::ok(['status' => 'ok']),
            'faceid.test/v2/faces/count' => self::ok(['count' => 4]),
        ]);
        $this->artisan('faceid:check')->expectsOutputToContain('4 face(s) registered')->assertSuccessful();
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/health') && ! $request->hasHeader('Authorization'));

        config(['services.faceid.key' => '']);
        $this->artisan('faceid:check')->expectsOutputToContain('Set FACEID_API_KEY in .env')->assertFailed();
    }

    public function test_guests_cannot_use_face_routes()
    {
        $this->getJson('/face/status')->assertUnauthorized();
        $this->postJson('/face/verify')->assertUnauthorized();
        $this->deleteJson('/face')->assertUnauthorized();
    }
}
