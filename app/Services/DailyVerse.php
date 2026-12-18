<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * One Bible verse per Asia/Manila day, the same for every employee. The first request of the day picks it
 * from the local BSB (never a verse already used, until all have been) and stores it; later requests read
 * the cache. No external service is involved. Candidates are the approved collection (see BibleImport).
 * If today's pick fails, the last published verse is shown instead and the pick is retried a few minutes later.
 */
class DailyVerse
{
    public const TRANSLATION = 'Berean Standard Bible (BSB)';

    public const TIMEZONE = 'Asia/Manila';

    /** @return array{text: string, reference: string, translation: string}|null null until the Bible is imported */
    public function today(): ?array
    {
        $now = now(self::TIMEZONE);
        $date = $now->toDateString();

        // The key carries the date, so the verse changes at Manila midnight whatever the cache TTL.
        $key = "daily-verse:{$date}";

        if (($cached = Cache::get($key)) !== null) {
            return $cached;
        }

        try {
            $verse = $this->forDate($date);
        } catch (Throwable $e) {
            Log::warning('Daily verse selection failed', ['error' => $e::class, 'message' => $e->getMessage()]);
            $verse = null;
        }

        if ($verse !== null) {
            Cache::put($key, $verse, $now->copy()->endOfDay());

            return $verse;
        }

        // Nothing picked today: keep showing the last published verse, and try today's pick again shortly.
        $previous = rescue(fn () => $this->previous($date), null, false);

        if ($previous !== null) {
            Cache::put($key, $previous, now()->addMinutes(5));
        }

        return $previous;
    }

    /** @return array{text: string, reference: string, translation: string}|null the latest verse published before $date */
    public function previous(string $date): ?array
    {
        $id = DB::table('daily_verses')->where('date', '<', $date)->orderByDesc('date')->value('bible_verse_id');

        return $id === null ? null : $this->present((int) $id);
    }

    /** @return array{text: string, reference: string, translation: string}|null */
    public function forDate(string $date): ?array
    {
        $id = DB::table('daily_verses')->where('date', $date)->value('bible_verse_id');

        if ($id === null) {
            $pick = $this->pick();

            if ($pick === null) {
                return null;
            }

            // Two first requests may race: the unique date keeps the first insert, and both read it back.
            DB::table('daily_verses')->insertOrIgnore(['date' => $date, 'bible_verse_id' => $pick, 'created_at' => now(), 'updated_at' => now()]);
            $id = DB::table('daily_verses')->where('date', $date)->value('bible_verse_id');
        }

        return $this->present((int) $id);
    }

    /** @return array{text: string, reference: string, translation: string}|null */
    private function present(int $id): ?array
    {
        $verse = DB::table('bible_verses')->where('id', $id)->first();

        if ($verse === null) {
            return null;
        }

        return [
            'text' => $verse->text,
            'reference' => ($verse->book === 'Psalms' ? 'Psalm' : $verse->book)." {$verse->chapter}:{$verse->verse}",
            'translation' => self::TRANSLATION,
        ];
    }

    /** Days a verse stays out of the draw after it was shown, once every candidate has been used. */
    public const RECENT_DAYS = 180;

    private function pick(): ?int
    {
        $candidates = DB::table('bible_verses')->where('is_daily_candidate', true);
        $unused = (clone $candidates)->whereNotIn('id', DB::table('daily_verses')->select('bible_verse_id'));
        $notRecent = (clone $candidates)->whereNotIn('id', DB::table('daily_verses')
            ->where('date', '>=', now(self::TIMEZONE)->subDays(self::RECENT_DAYS)->toDateString())->select('bible_verse_id'));

        // Every candidate used (after about 9 months): start over, but not with a verse shown recently.
        return $unused->inRandomOrder()->value('id')
            ?? $notRecent->inRandomOrder()->value('id')
            ?? $candidates->inRandomOrder()->value('id');
    }
}
