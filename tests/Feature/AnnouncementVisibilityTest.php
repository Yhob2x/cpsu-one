<?php

namespace Tests\Feature;

use App\Models\Announcement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AnnouncementVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_everyone_sees_every_published_unexpired_announcement()
    {
        $user = $this->employee();

        $make = fn (string $title, array $attrs = []) => Announcement::create([
            'title' => $title, 'body' => 'Body', 'published_at' => now()->subHour(), ...$attrs,
        ]);

        $make('University-wide');
        $make('Also published', ['expires_at' => now()->addDay()]);
        $make('Draft', ['published_at' => null]);
        $make('Scheduled', ['published_at' => now()->addDay()]);
        $make('Expired', ['expires_at' => now()->subMinute()]);

        $titles = Announcement::visibleTo($user)->pluck('title')->sort()->values()->all();

        $this->assertSame(['Also published', 'University-wide'], $titles);
    }

    public function test_updates_lists_current_hris_announcements_for_all_campuses_and_the_employees_campus()
    {
        config(['services.hris.url' => 'https://hris.test/api', 'services.hris.token' => 'secret']);
        Cache::flush();
        Http::fake(['hris.test/api/v1/announcements/list' => Http::response(['data' => [
            ['id' => 14, 'title' => 'Campus fire drill', 'details' => null, 'campus_id' => 2, 'campus' => 'CPSU Kabankalan', 'when' => 'Dec 17 – Dec 19, 2026'],
            ['id' => 12, 'title' => 'DTR deadline', 'details' => 'for May', 'campus_id' => 0, 'campus' => null, 'when' => 'Dec 18 – Dec 20, 2026'],
            ['id' => 15, 'title' => 'Other campus', 'details' => null, 'campus_id' => 3, 'campus' => 'CPSU Hinoba-an', 'when' => 'Dec 18, 2026'],
        ]])]);
        $user = $this->employee();
        $user->employeeProfile()->updateOrCreate([], ['employee_number' => 'E-1', 'campus' => 'cpsu kabankalan']);

        // Not opened Updates yet: everything is new on the dashboard bell.
        $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('hrisSeen', 0));

        $this->actingAs($user)->get(route('announcements.index'))
            ->assertInertia(fn (Assert $page) => $page->missing('hris')->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('hris', 2)
                ->where('hris.0.title', 'Campus fire drill')
                ->where('hris.1.campus', null)->where('hris.1.details', 'for May')));

        // Seen on Updates (newest of the employee's: 14, not the other campus's 15), so the bell stops counting them.
        $this->assertSame(14, (int) $user->fresh()->hris_seen_announcement_id);

        // The dashboard's Updates show the same HRIS list.
        $this->actingAs($user->fresh())->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page->where('hrisSeen', 14)->missing('announcements')->loadDeferredProps(fn (Assert $reload) => $reload->has('hris', 2)));

        // Cached for a minute: a poll right after does not call HRIS again.
        $this->actingAs($user)->get(route('announcements.index'))->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn () => null));
        Http::assertSentCount(1);
    }

    public function test_updates_still_load_when_hris_is_down()
    {
        config(['services.hris.url' => 'https://hris.test/api']);
        Cache::flush();
        Http::fake(['*' => Http::response(null, 503)]);

        $this->actingAs($this->employee())->get(route('announcements.index'))
            ->assertOk()->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload->where('hris', [])));
    }

    public function test_opening_an_announcement_marks_it_read_and_hidden_ones_return_404()
    {
        $user = $this->employee();
        $visible = Announcement::create(['title' => 'Hi', 'body' => 'Body', 'published_at' => now()]);
        $hidden = Announcement::create(['title' => 'Draft', 'body' => 'Body', 'published_at' => null]);

        $this->actingAs($user)->get(route('announcements.show', $visible))
            ->assertInertia(fn (Assert $page) => $page->component('announcements/Show'));
        $this->assertDatabaseHas('announcement_reads', ['announcement_id' => $visible->id, 'user_id' => $user->id]);

        $this->get(route('announcements.show', $hidden))->assertNotFound();
    }
}
