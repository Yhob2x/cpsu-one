<?php

namespace Tests\Feature;

use App\Integrations\CpsuNews;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EmployeeHomeTest extends TestCase
{
    use RefreshDatabase;

    private const NEWS_HTML = <<<'HTML'
        <div class="singel-course mt-30">
            <img src="https://cpsu.edu.ph/Uploads/News/thumbnail/a.jpg">
            <small><i class="fa fa-calendar"></i> Dec 10, 2026</small>
            <a href="https://cpsu.edu.ph/news/683"><p><b>Forestry&nbsp;awards   held</b></p></a>
        </div>
        <div class="singel-course">
            <img src="https://evil.example/x.jpg">
            <a href="https://cpsu.edu.ph/news/682"><b>Pinning ceremony</b></a>
        </div>
        <div class="singel-course">
            <a href="https://evil.example/news/1"><b>Off-site link</b></a>
        </div>
        <div class="singel-course"><a href="https://cpsu.edu.ph/courses/1">A course, not news</a></div>
        HTML;

    public function test_news_parser_keeps_only_cpsu_links_and_images(): void
    {
        $items = CpsuNews::parse(self::NEWS_HTML);

        $this->assertSame([
            ['title' => 'Forestry awards held', 'url' => 'https://cpsu.edu.ph/news/683', 'image' => 'https://cpsu.edu.ph/Uploads/News/thumbnail/a.jpg', 'date' => 'Dec 10, 2026'],
            ['title' => 'Pinning ceremony', 'url' => 'https://cpsu.edu.ph/news/682', 'image' => null, 'date' => null],
        ], $items);
    }

    public function test_news_is_cached_and_a_failed_fetch_returns_nothing(): void
    {
        Http::fake(['cpsu.edu.ph/*' => Http::sequence()
            ->push('', 500)
            ->push(self::NEWS_HTML)]);
        $this->assertSame([], app(CpsuNews::class)->featured());

        Cache::flush(); // skip the 5-minute retry wait
        $this->assertCount(2, app(CpsuNews::class)->featured());
        $this->assertCount(2, app(CpsuNews::class)->featured());
        Http::assertSentCount(2); // the 500, then one successful fetch; the repeat came from cache
    }

    public function test_dashboard_defers_the_news(): void
    {
        Http::fake(['cpsu.edu.ph/*' => Http::response(self::NEWS_HTML)]);

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->missing('news')
                ->where('newsArchive', CpsuNews::ARCHIVE)
                ->loadDeferredProps(fn (Assert $reload) => $reload->has('news', 2)));
    }

    public function test_dashboard_shows_the_stored_hris_id_and_email(): void
    {
        Http::fake(['cpsu.edu.ph/*' => Http::response(self::NEWS_HTML)]);
        $user = User::factory()->create(['hris_employee_id' => 123, 'email' => 'juan@cpsu.edu.ph']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.hris_id', 123)
                ->where('profile.email', 'juan@cpsu.edu.ph'));
    }
}
