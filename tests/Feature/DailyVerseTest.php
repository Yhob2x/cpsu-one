<?php

namespace Tests\Feature;

use App\Console\Commands\BibleImport;
use App\Services\DailyVerse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DailyVerseTest extends TestCase
{
    use RefreshDatabase;

    /** Three verses from the approved collection, then one row for each reason a verse stays out. */
    private const ROWS = [
        [50, 'Philippians', 4, 13, 'I can do all things through Christ who gives me strength.'],
        [23, 'Isaiah', 41, 10, 'Do not fear, for I am with you; do not be afraid, for I am your God.'],
        [20, 'Proverbs', 3, 5, 'Trust in the LORD with all your heart, and lean not on your own understanding;'],
        // Not in the approved collection, however well known.
        [1, 'Genesis', 1, 1, 'In the beginning God created the heavens and the earth.'],
        [43, 'John', 3, 16, 'For God so loved the world that He gave His one and only Son.'],
        // In the collection, but this wording speaks of enemies, so the exclusion check skips it.
        [45, 'Romans', 8, 28, 'And we know that God works all things together for good, even against our enemies.'],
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

    public function test_import_keeps_only_approved_verses_without_excluded_wording_and_can_run_again(): void
    {
        $this->import();
        $this->import();

        $this->assertSame(count(self::ROWS), DB::table('bible_verses')->count());
        $this->assertSame(
            ['Isaiah 41:10 Encouragement', 'Philippians 4:13 Strength', 'Proverbs 3:5 Guidance'],
            DB::table('bible_verses')->where('is_daily_candidate', true)->orderBy('book')->get()
                ->map(fn ($v) => "{$v->book} {$v->chapter}:{$v->verse} {$v->daily_category}")->all(),
        );
        $this->assertSame(0, DB::table('bible_verses')->where('is_daily_candidate', false)->whereNotNull('daily_category')->count());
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
        $this->assertSame('Berean Standard Bible (BSB)', $first['translation']);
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
        $this->assertEqualsCanonicalizing(['Isaiah 41:10', 'Philippians 4:13', 'Proverbs 3:5'], $seen);

        // All three used: the fourth day starts over instead of showing nothing.
        Carbon::setTestNow(Carbon::parse('2026-12-18 16:00:01', 'UTC'));
        $this->assertNotNull($verse->today());
    }

    public function test_when_todays_pick_fails_the_previous_verse_stays_and_the_pick_is_retried(): void
    {
        $this->import();
        $verse = app(DailyVerse::class);

        Carbon::setTestNow(Carbon::parse('2026-12-16 08:00', DailyVerse::TIMEZONE));
        $yesterday = $verse->today();

        // Nothing can be picked the next day (for example, a failed re-import left no candidates).
        DB::table('bible_verses')->update(['is_daily_candidate' => false]);
        Carbon::setTestNow(Carbon::parse('2026-12-17 08:00', DailyVerse::TIMEZONE));

        $this->assertSame($yesterday, $verse->today());
        $this->assertSame(1, DB::table('daily_verses')->count(), 'the fallback is not published as today\'s pick');

        // Candidates are back: after the short retry delay, today gets its own verse.
        $this->import();
        Carbon::setTestNow(Carbon::parse('2026-12-17 08:06', DailyVerse::TIMEZONE));
        $this->assertNotSame($yesterday, $verse->today());
        $this->assertSame(2, DB::table('daily_verses')->count());
    }

    public function test_after_every_verse_was_used_a_recently_shown_one_is_not_picked_again(): void
    {
        $this->import();
        $verse = app(DailyVerse::class);
        $seen = [];

        foreach (['2026-12-16', '2026-12-17', '2026-12-18'] as $day) {
            Carbon::setTestNow(Carbon::parse("{$day} 08:00", DailyVerse::TIMEZONE));
            $seen[] = $verse->today()['reference'];
        }

        // Make the first two old; the third (yesterday) stays recent and must not come back today.
        DB::table('daily_verses')->where('date', '2026-12-16')->update(['date' => '2025-12-16']);
        DB::table('daily_verses')->where('date', '2026-12-17')->update(['date' => '2025-12-17']);
        Carbon::setTestNow(Carbon::parse('2026-12-19 08:00', DailyVerse::TIMEZONE));

        $this->assertNotSame($seen[2], $verse->today()['reference']);
    }

    public function test_reimport_withdraws_todays_pick_when_it_is_no_longer_approved(): void
    {
        $this->import();
        Carbon::setTestNow(Carbon::parse('2026-12-16 08:00', DailyVerse::TIMEZONE));
        $genesis = DB::table('bible_verses')->where('book_order', 1)->value('id');
        DB::table('daily_verses')->insert(['date' => '2026-12-16', 'bible_verse_id' => $genesis, 'created_at' => now(), 'updated_at' => now()]);

        $this->import();

        $this->assertNotSame('Genesis 1:1', app(DailyVerse::class)->today()['reference']);
        $this->assertSame(1, DB::table('daily_verses')->count());
    }

    public function test_approved_collection_is_found_in_the_bundled_bsb_and_has_no_excluded_wording(): void
    {
        $rows = json_decode(gzdecode((string) file_get_contents(database_path('data/bible-bsb.json.gz'))), true);
        $text = [];
        foreach ($rows as $r) {
            $text["{$r[0]}:{$r[2]}:{$r[3]}"] = $r[4];
        }
        $approved = BibleImport::approvedCollection();

        $this->assertGreaterThanOrEqual(250, count($approved));
        $this->assertEqualsCanonicalizing(
            ['Encouragement', 'Support', 'Strength', 'Hope', 'Wisdom', 'Peace', 'Kindness', 'Patience', 'Gratitude',
                'Guidance', 'Unity', 'Compassion', 'Integrity', 'Perseverance'],
            array_values(array_unique($approved)),
        );
        $this->assertSame([], array_keys(array_diff_key($approved, $text)), 'every reference exists in the BSB');
        $this->assertSame([], array_keys(array_filter(array_intersect_key($text, $approved), fn ($t) => BibleImport::isExcluded($t))));
    }

    public function test_dashboard_works_before_the_bible_is_imported(): void
    {
        $this->actingAs($this->employee());

        $this->assertNull($this->dashboardVerse());
    }

    public function test_reimport_removes_verses_the_new_text_omits_but_keeps_past_picks(): void
    {
        $this->import();
        $this->assertNotNull(app(DailyVerse::class)->today());
        $picked = DB::table('daily_verses')->value('bible_verse_id');

        // A new text without Genesis 1:1 and without the verse already shown today.
        $this->import(array_values(array_filter(self::ROWS, fn (array $r) => $r[0] !== 1 && DB::table('bible_verses')
            ->where(['book_order' => $r[0], 'chapter' => $r[2], 'verse' => $r[3]])->value('id') !== $picked)));

        $this->assertNull(DB::table('bible_verses')->where('book_order', 1)->first());
        $this->assertFalse((bool) DB::table('bible_verses')->where('id', $picked)->value('is_daily_candidate'));
    }

    public function test_bundled_bsb_is_complete_and_clean(): void
    {
        $rows = json_decode(gzdecode((string) file_get_contents(database_path('data/bible-bsb.json.gz'))), true);

        $this->assertCount(31086, $rows); // 31,102 standard verses less the 16 the BSB omits (e.g. Matthew 17:21)
        $this->assertCount(66, array_unique(array_column($rows, 1)));
        $this->assertContains([43, 'John', 3, 16, 'For God so loved the world that He gave His one and only Son, that everyone who believes in Him shall not perish but have eternal life.'], $rows);
        // Plain verse text only: no footnote markers, brackets or paragraph marks.
        $this->assertSame([], array_filter($rows, fn (array $r) => preg_match('/[\[\]<>{}¶*†]/u', $r[4]) === 1));
    }
}
