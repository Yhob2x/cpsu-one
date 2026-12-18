<?php

namespace Tests\Feature;

use App\Models\CalendarEvent;
use App\Services\CalendarExtractor;
use Database\Seeders\CalendarSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_fy_2026_calendar_is_seeded_once_with_its_monthly_dates()
    {
        $this->seed(CalendarSeeder::class);
        $count = CalendarEvent::count();

        $this->assertTrue($this->has('University Week, Foundation Day', '2026-09-28', '2026-10-02', 'event'));
        $this->assertTrue($this->has('Bonifacio Day', '2026-11-30', null, 'holiday'));
        // 1st Wednesday of January 2026; 5th working day of January (Jan 1 is a holiday): Jan 8.
        $this->assertTrue($this->has('Admin Council', '2026-01-07'));
        $this->assertTrue($this->has('DTR Submission', '2026-01-08'));
        $this->assertSame(12, CalendarEvent::where('title', 'DTR Submission')->count());

        // A second run (e.g. on deploy) leaves edited data alone.
        CalendarEvent::where('title', 'Bonifacio Day')->update(['title' => 'Edited']);
        $this->seed(CalendarSeeder::class);
        $this->assertSame($count, CalendarEvent::count());
        $this->assertDatabaseHas('calendar_events', ['title' => 'Edited']);
    }

    public function test_the_dashboard_shows_this_years_calendar()
    {
        Carbon::setTestNow('2026-12-18 10:00');
        $christmas = CalendarEvent::create(['title' => 'Christmas Day', 'category' => 'holiday', 'starts_on' => '2026-12-25']);
        CalendarEvent::create(['title' => 'Old', 'category' => 'event', 'starts_on' => '2025-12-25']);

        $this->actingAs($this->employee())->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page->has('calendar', 1)
                ->where('calendar.0', ['id' => $christmas->id, 'title' => 'Christmas Day', 'category' => 'holiday', 'start' => '2026-12-25', 'end' => null]));
    }

    public function test_announcement_managers_edit_the_calendar_and_others_cannot()
    {
        $this->actingAs($this->employee(['employee', 'super-admin']))
            ->post('/admin/calendar', ['title' => 'Planning', 'category' => 'event', 'starts_on' => '2026-03-02', 'ends_on' => '2026-03-04'])
            ->assertRedirect('/admin/calendar?year=2026');
        $event = CalendarEvent::firstWhere('title', 'Planning');

        $this->put("/admin/calendar/{$event->id}", ['title' => 'Planning', 'category' => 'deadline', 'starts_on' => '2026-03-05', 'ends_on' => '2026-03-01'])
            ->assertSessionHasErrors('ends_on');
        $this->put("/admin/calendar/{$event->id}", ['title' => 'Planning day', 'category' => 'deadline', 'starts_on' => '2026-03-05', 'ends_on' => null])
            ->assertRedirect();
        $this->assertSame('deadline', $event->fresh()->category);
        $this->assertNull($event->fresh()->ends_on);

        $this->get('/admin/calendar?year=2026')->assertInertia(fn (Assert $page) => $page->component('admin/calendar/Index')->has('events', 1));

        $this->delete("/admin/calendar/{$event->id}")->assertRedirect();
        $this->assertDatabaseMissing('calendar_events', ['id' => $event->id]);

        $this->actingAs($this->employee())->get('/admin/calendar')->assertForbidden();
        $this->post('/admin/calendar', ['title' => 'x', 'category' => 'event', 'starts_on' => '2026-01-01'])->assertForbidden();
    }

    public function test_an_uploaded_calendar_is_imported_once_with_its_monthly_dates()
    {
        $this->mock(CalendarExtractor::class)->shouldReceive('extract')->twice()->andReturn([
            ['category' => 'holiday', 'title' => "New Year's Day", 'starts_on' => '2027-01-01', 'ends_on' => null],
            ['category' => 'academic', 'title' => 'Entrance Exam – Ilog', 'starts_on' => '2027-02-08', 'ends_on' => '2027-02-09'],
            ['category' => 'event', 'title' => 'Bad range', 'starts_on' => '2027-03-05', 'ends_on' => '2027-03-01'],
            ['category' => 'event', 'title' => 'Other year', 'starts_on' => '2026-12-09', 'ends_on' => null],
        ]);
        $upload = fn () => $this->post('/admin/calendar/import', ['year' => 2027, 'file' => UploadedFile::fake()->create('calendar.pdf', 100, 'application/pdf')]);

        $this->actingAs($this->employee(['employee', 'super-admin']));
        $upload()->assertRedirect('/admin/calendar?year=2027');

        $this->assertTrue($this->has('Entrance Exam – Ilog', '2027-02-08', '2027-02-09', 'academic'));
        $this->assertFalse(CalendarEvent::whereIn('title', ['Bad range', 'Other year'])->exists());
        $this->assertSame(12, CalendarEvent::where('title', 'Admin Council')->count());
        // 1st Wednesday of January 2027 is the 6th; 5th working day skips the Jan 1 holiday: Jan 8.
        $this->assertTrue($this->has('Admin Council', '2027-01-06'));
        $this->assertTrue($this->has('DTR Submission', '2027-01-08'));

        // Uploading again adds nothing.
        $count = CalendarEvent::count();
        $upload();
        $this->assertSame($count, CalendarEvent::count());

        $this->post('/admin/calendar/import', ['year' => 2027, 'file' => UploadedFile::fake()->create('notes.txt', 1)])
            ->assertSessionHasErrors('file');
        $this->actingAs($this->employee())->post('/admin/calendar/import', ['year' => 2027])->assertForbidden();
    }

    private function has(string $title, string $start, ?string $end = null, ?string $category = null): bool
    {
        return CalendarEvent::where('title', $title)->whereDate('starts_on', $start)
            ->when($end, fn ($q) => $q->whereDate('ends_on', $end))
            ->when($category, fn ($q) => $q->where('category', $category))
            ->exists();
    }
}
