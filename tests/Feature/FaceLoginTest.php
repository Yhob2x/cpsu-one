<?php

namespace Tests\Feature;

use App\Models\FaceEnrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FaceLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.faceid' => ['base_url' => 'https://faceid.test/v2', 'key' => 'fid_test_not_a_real_key', 'timeout' => 15],
            'cpsu.auth.face_login_enabled' => true,
            'services.hris.url' => 'https://hris.test/api',
            'services.hris.token' => 'secret',
        ]);
    }

    private function hris(bool $allowed, ?string $reason = null): void
    {
        Http::fake(['hris.test/api/v1/employees/check-email' => Http::response(['allowed' => $allowed, 'reason' => $reason, 'data' => $allowed ? ['id' => 463] : null])]);
    }

    /**
     * An employee whose face is registered in CPSU ONE as EMP0463.
     *
     * @param  list<string>  $roles
     */
    private function registered(array $roles = ['employee']): User
    {
        $user = $this->employee($roles);
        $user->update(['hris_employee_id' => 463]);
        $user->faceEnrollment()->create([
            'person_id' => 'EMP0463',
            'consented_at' => now(),
            'consent_method' => FaceEnrollment::CONSENT_METHOD,
            'registered_at' => now(),
            'samples' => 3,
        ]);

        return $user;
    }

    private function identifies(?string $personId): void
    {
        Http::fake(['faceid.test/v2/identify' => Http::response([
            'success' => true,
            'message' => 'OK',
            'data' => ['matched' => $personId !== null, 'person_id' => $personId, 'score' => 0.81, 'threshold' => 0.55],
            'meta' => ['request_id' => 'req-1', 'processing_ms' => 5],
        ])]);
    }

    private function attempt(): TestResponse
    {
        return $this->postJson(route('face.login'), ['image' => UploadedFile::fake()->image('frame.jpg', 640, 480)]);
    }

    public function test_a_recognized_employee_is_signed_in(): void
    {
        $user = $this->registered();
        $this->identifies('EMP0463');
        $this->hris(true);

        $this->attempt()->assertOk()->assertJson(['matched' => true, 'redirect' => route('dashboard')]);

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.face_login', 'user_id' => $user->id]);
    }

    public function test_an_unknown_face_is_not_signed_in(): void
    {
        $this->registered();
        $this->identifies(null);

        $this->attempt()->assertOk()->assertJson(['matched' => false]);

        $this->assertGuest();
    }

    public function test_administrators_can_sign_in_with_a_face(): void
    {
        $admin = $this->registered(['employee', 'super-admin']);
        $this->identifies('EMP0463');
        $this->hris(true);

        $this->attempt()->assertOk()->assertJson(['matched' => true]);

        $this->assertAuthenticatedAs($admin);
    }

    public function test_a_withdrawn_or_unregistered_face_is_refused(): void
    {
        $user = $this->registered();
        $user->faceEnrollment->update(['withdrawn_at' => now()]);
        $this->identifies('EMP0463');

        $this->attempt()->assertForbidden();
        $this->assertGuest();

        $this->identifies('EMP9999'); // known to FaceID, never registered here
        $this->attempt()->assertForbidden();
        $this->assertGuest();
    }

    public function test_a_registration_whose_answer_was_lost_still_signs_in_and_is_completed(): void
    {
        $user = $this->registered();
        $user->faceEnrollment->update(['registered_at' => null]); // consent saved, FaceID answer timed out
        $this->identifies('EMP0463');
        $this->hris(true);

        $this->attempt()->assertOk()->assertJson(['matched' => true]);

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->faceEnrollment->fresh()->registered_at);
    }

    public function test_a_face_without_consent_in_cpsu_one_is_refused(): void
    {
        $user = $this->registered();
        $user->faceEnrollment->update(['consented_at' => null]);
        $this->identifies('EMP0463');

        $this->attempt()->assertForbidden();
        $this->assertGuest();
    }

    public function test_an_employee_suspended_in_hris_is_refused_without_retrying(): void
    {
        $this->registered();
        $this->identifies('EMP0463');
        $this->hris(false, 'suspended');

        $this->attempt()->assertForbidden()->assertJson([
            'refused' => true,
            'message' => 'Your HRIS account is suspended. Please contact HR.',
        ]);
        $this->assertGuest();
    }

    public function test_an_inactive_account_is_refused(): void
    {
        $user = $this->registered();
        $user->update(['status' => 'inactive']);
        $this->identifies('EMP0463');

        $this->attempt()->assertForbidden();
        $this->assertGuest();
    }

    public function test_it_is_off_unless_enabled(): void
    {
        config(['cpsu.auth.face_login_enabled' => false]);

        $this->attempt()->assertNotFound();
        $this->get(route('login'))->assertInertia(fn (Assert $page) => $page->where('faceLogin', false));
    }

    public function test_the_login_page_offers_it_when_enabled(): void
    {
        $this->get(route('login'))->assertInertia(fn (Assert $page) => $page->where('faceLogin', true));
    }

    public function test_a_minute_of_camera_frames_is_not_blocked(): void
    {
        $this->identifies(null);

        // About one frame a second for 50 seconds, plus a "Try again": the old 40-a-minute limit stopped this.
        foreach (range(1, 50) as $_) {
            $this->attempt()->assertOk();
        }
    }

    public function test_faceid_errors_do_not_sign_anyone_in(): void
    {
        Http::fake(['faceid.test/v2/identify' => Http::response([
            'success' => false,
            'message' => 'Failed',
            'error' => ['code' => 'face_not_detected', 'message' => 'No face'],
            'meta' => ['request_id' => 'req-2', 'processing_ms' => 5],
        ], 422)]);

        $this->attempt()->assertStatus(422)->assertJson(['retake' => true]);
        $this->assertGuest();
    }
}
