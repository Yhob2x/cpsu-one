<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ScanTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_scan_page_says_whether_face_recognition_is_connected()
    {
        config(['services.face_recognition.url' => null]);
        $this->actingAs($this->employee())->get('/scan')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('scan/Index')->where('faceEnabled', false));

        config(['services.face_recognition.url' => 'https://face.test/identify']);
        $this->get('/scan')->assertInertia(fn (Assert $page) => $page->where('faceEnabled', true));
    }

    public function test_a_face_check_without_an_api_says_it_is_not_connected()
    {
        config(['services.face_recognition.url' => null]);
        Http::fake();

        $this->actingAs($this->employee())
            ->postJson('/scan/face', ['photo' => UploadedFile::fake()->image('face.jpg')])
            ->assertStatus(503)->assertJsonStructure(['message']);
        Http::assertNothingSent();
    }

    public function test_a_face_check_needs_a_picture()
    {
        $this->actingAs($this->employee())
            ->postJson('/scan/face', ['photo' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')])
            ->assertUnprocessable()->assertJsonValidationErrors('photo');
    }

    public function test_the_api_answer_is_passed_on_in_four_fields()
    {
        config(['services.face_recognition.url' => 'https://face.test/identify', 'services.face_recognition.key' => 'secret']);
        Http::fake(['face.test/*' => Http::response(['matched' => true, 'employee_id' => 'EMP0463', 'name' => 'GMAR PALMA', 'confidence' => 0.97, 'raw' => 'not passed on'])]);

        $this->actingAs($this->employee())
            ->postJson('/scan/face', ['photo' => UploadedFile::fake()->image('face.jpg')])
            ->assertOk()
            ->assertExactJson(['matched' => true, 'employee_id' => 'EMP0463', 'name' => 'GMAR PALMA', 'confidence' => 0.97]);

        Http::assertSent(fn ($request) => $request->url() === 'https://face.test/identify'
            && $request->hasHeader('Authorization', 'Bearer secret')
            && $request->isMultipart());
    }

    public function test_an_api_failure_is_a_clear_error()
    {
        config(['services.face_recognition.url' => 'https://face.test/identify']);
        Http::fake(['face.test/*' => Http::response('down', 500)]);

        $this->actingAs($this->employee())
            ->postJson('/scan/face', ['photo' => UploadedFile::fake()->image('face.jpg')])
            ->assertStatus(502)->assertJsonStructure(['message']);
    }

    public function test_guests_cannot_scan()
    {
        $this->get('/scan')->assertRedirect('/login');
        $this->postJson('/scan/face')->assertUnauthorized();
    }
}
