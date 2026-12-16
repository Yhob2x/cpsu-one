<?php

namespace Tests\Feature;

use App\Services\DailyVerse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DailyVerseTest extends TestCase
{
    use RefreshDatabase;

    /** Three daily candidates, then one row for each rule that keeps a verse out. */
    private const ROWS = [
        [19, 'Psalms', 23, 1, 'The LORD is my shepherd; I shall not want.'],
        [43, 'John', 3, 16, 'For God so loved the world, that he gave his only begotten Son, that whosoever believeth in him should not perish, but have everlasting life.'],
        [50, 'Philippians', 4, 13, 'I can do all things through Christ which strengtheneth me.'],
        [1, 'Genesis', 1, 1, 'In the beginning God created the heaven and the earth.'],
        [23, 'Isaiah', 1, 2, 'Hear, O heavens, and give ear, O earth: for the LORD hath spoken.'],
        [42, 'Luke', 3, 7, 'Then said he to the multitude that came forth to be baptized of him, O generation of vipers.'],
        [45, 'Romans', 16, 16, 'Salute one another with an holy kiss. The churches of Christ salute you.'],
        [45, 'Romans', 8, 28, 'And we know that all things work together for good to them that love God.'],
        [19, 'Psalms', 23, 4, 'Yea, though I walk through the valley of the shadow of death, I will fear no evil:'],
    ];

    private function import(array $rows = self::ROWS): void
    {
        $path = tempnam(sys_get_temp_dir(), 'bible');
        file_put_contents($path, gzencode(json_encode($rows)));
        $this->artisan('cpsu:bible-import', ['path' => $path])->assertSuccessful();
        unlink($path);
    }

    /** @return array<string, mixed>|null */
    private function dashboardVerse(): ?array
    {
        return $this->get('/dashboard')->assertOk()->viewData('page')['props']['verse'];
    }

    public function test_import_keeps_only_complete_encouraging_verses_and_can_run_again(): void
    {
        $this->import();
        $this->import();

        $this->assertSame(count(self::ROWS), DB::table('bible_verses')->count());
        $this->assertSame(
            ['John 3:16', 'Philippians 4:13', 'Psalms 23:1'],
            DB::table('bible_verses')->where('is_daily_candidate', true)->orderBy('book')->get()
                ->map(fn ($v) => "{$v->book} {$v->chapter}:{$v->verse}")->all(),
        );
    }

    public function test_every_employee_sees_the_same_verse_all_day_without_any_outside_request(): void
    {
        // TestCase blocks every HTTP request, so this also proves the verse needs no outside service.
        $this->import();
        Carbon::setTestNow(Carbon::parse('2026-12-16 08:00', DailyVerse::TIMEZONE));

        $first = $this->actingAs($this->employee())->dashboardVerse();
        $refresh = $this->dashboardVerse();
        $other = $this->actingAs($this->employee())->dashboardVerse();

        $this->assertNotNull($first);
        $this->assertSame($first, $refresh);
        $this->assertSame($first, $other);
        $this->assertSame('King James Version (KJV)', $first['translation']);
        $this->assertSame(1, DB::table('daily_verses')->count());
    }

    public function test_verse_changes_at_manila_midnight_and_does_not_repeat(): void
    {
        $this->import();
        $verse = app(DailyVerse::class);
        $seen = [];

        // 15:59:59 UTC is 23:59:59 in Manila; one second later it is the next day there.
        Carbon::setTestNow(Carbon::parse('2026-12-16 15:59:59', 'UTC'));
        $seen[] = $verse->today()['reference'];
        $this->assertSame($seen[0], $verse->today()['reference']);

        foreach (['2026-12-16 16:00:01', '2026-12-17 16:00:01'] as $utc) {
            Carbon::setTestNow(Carbon::parse($utc, 'UTC'));
            $seen[] = $verse->today()['reference'];
        }

        $this->assertSame(['2026-12-16', '2026-12-17', '2026-12-18'], DB::table('daily_verses')->orderBy('date')->pluck('date')->map(fn ($d) => substr((string) $d, 0, 10))->all());
        $this->assertCount(3, array_unique($seen), 'three days, three different verses');
        $this->assertEqualsCanonicalizing(['John 3:16', 'Philippians 4:13', 'Psalm 23:1'], $seen);

        // All three used: the fourth day starts over instead of showing nothing.
        Carbon::setTestNow(Carbon::parse('2026-12-18 16:00:01', 'UTC'));
        $this->assertNotNull($verse->today());
    }

    public function test_dashboard_works_before_the_bible_is_imported(): void
    {
        $this->actingAs($this->employee());

        $this->assertNull($this->dashboardVerse());
    }

    public function test_bundled_kjv_is_complete_and_clean(): void
    {
        $rows = json_decode(gzdecode((string) file_get_contents(database_path('data/bible-kjv.json.gz'))), true);

        $this->assertCount(31102, $rows); // the standard KJV verse count, 66 books
        $this->assertCount(66, array_unique(array_column($rows, 1)));
        $this->assertContains([43, 'John', 3, 16, 'For God so loved the world, that he gave his only begotten Son, that whosoever believeth in him should not perish, but have everlasting life.'], $rows);
        // The source appends translators' notes as "1.4 …" after the verse; the bundled copy has none.
        $this->assertSame([], array_filter($rows, fn (array $r) => preg_match('/\d|¶/u', $r[4]) === 1));
    }
}
