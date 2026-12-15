<?php

namespace Tests\Feature;

use App\Models\Announcement;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
