<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * One Bible verse per Asia/Manila day, the same for every employee. The first request of the day picks it
 * from the local KJV (never a verse already used, until all have been) and stores it; later requests read
 * the cache. No external service is involved.
 */
class DailyVerse
{
    public const TRANSLATION = 'King James Version (KJV)';

    public const TIMEZONE = 'Asia/Manila';

    /** @return array{text: string, reference: string, translation: string}|null null until the Bible is imported */
    public function today(): ?array
    {
        $now = now(self::TIMEZONE);
        $date = $now->toDateString();

        // The key carries the date, so the verse changes at Manila midnight whatever the cache TTL.
        return Cache::remember("daily-verse:{$date}", $now->copy()->endOfDay(), fn () => $this->forDate($date));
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

    private function pick(): ?int
    {
        $candidates = DB::table('bible_verses')->where('is_daily_candidate', true);
        $unused = (clone $candidates)->whereNotIn('id', DB::table('daily_verses')->select('bible_verse_id'));

        // Every candidate used (after about 15 years): start over.
        return $unused->inRandomOrder()->value('id') ?? $candidates->inRandomOrder()->value('id');
    }
}
