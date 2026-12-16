<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Loads the bundled King James Version (database/data/bible-kjv.json.gz, see its README) into MySQL.
 * Safe to run again: rows are matched by book, chapter and verse, so ids and past daily picks stay.
 */
class BibleImport extends Command
{
    protected $signature = 'cpsu:bible-import {path? : Gzipped JSON rows [book order, book, chapter, verse, text]; defaults to the bundled KJV}';

    protected $description = 'Import the locally stored Bible text used by the daily verse';

    public function handle(): int
    {
        $path = $this->argument('path') ?? database_path('data/bible-kjv.json.gz');
        $json = is_readable($path) ? gzdecode((string) file_get_contents($path)) : false;
        $rows = $json === false ? null : json_decode($json, true);

        if (! is_array($rows)) {
            $this->error("Cannot read Bible rows from {$path}");

            return self::FAILURE;
        }

        foreach (array_chunk($rows, 1000) as $chunk) {
            DB::table('bible_verses')->upsert(array_map(fn (array $r) => [
                'book_order' => $r[0], 'book' => $r[1], 'chapter' => $r[2], 'verse' => $r[3], 'text' => $r[4],
                'is_daily_candidate' => self::isDailyCandidate($r[0], $r[2], $r[4]),
            ], $chunk), ['book_order', 'chapter', 'verse'], ['book', 'text', 'is_daily_candidate']);
        }

        $candidates = DB::table('bible_verses')->where('is_daily_candidate', true)->count();
        $this->info(count($rows)." verses imported; {$candidates} can be the verse of the day.");

        return self::SUCCESS;
    }

    /**
     * Pool chosen with the product owner: encouraging books (Psalms, Proverbs, Isaiah 40–66, the Gospels,
     * Romans to Jude), complete sentences only, no narrative or dialogue openers, no greetings.
     */
    public static function isDailyCandidate(int $bookOrder, int $chapter, string $text): bool
    {
        $inPool = in_array($bookOrder, [19, 20, 40, 41, 42, 43], true)
            || ($bookOrder === 23 && $chapter >= 40)
            || ($bookOrder >= 45 && $bookOrder <= 65);
        $length = mb_strlen($text);

        return $inPool
            && $length >= 40 && $length <= 240
            && preg_match('/[.!]$/u', $text) === 1
            && preg_match('/^(And|Then)\b/u', $text) === 0
            && preg_match('/\b(said|saith|saying|answered|spake|salute|greet|greeteth)\b/iu', $text) === 0;
    }
}
