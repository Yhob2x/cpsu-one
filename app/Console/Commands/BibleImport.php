<?php

namespace App\Console\Commands;

use App\Services\DailyVerse;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Loads the bundled Berean Standard Bible (database/data/bible-bsb.json.gz, see its README) into MySQL and
 * marks the approved collection (database/data/daily-verses.php) as candidates for the verse of the day.
 * Safe to run again: rows are matched by book, chapter and verse, so ids and past daily picks stay.
 * Verses the file does not contain (an earlier translation's) are removed, unless a past day picked them.
 */
class BibleImport extends Command
{
    protected $signature = 'cpsu:bible-import {path? : Gzipped JSON rows [book order, book, chapter, verse, text]; defaults to the bundled BSB}';

    protected $description = 'Import the locally stored Bible text used by the daily verse';

    public function handle(): int
    {
        $path = $this->argument('path') ?? database_path('data/bible-bsb.json.gz');
        $json = is_readable($path) ? gzdecode((string) file_get_contents($path)) : false;
        $rows = $json === false ? null : json_decode($json, true);

        if (! is_array($rows)) {
            $this->error("Cannot read Bible rows from {$path}");

            return self::FAILURE;
        }

        $approved = self::approvedCollection();
        $skipped = [];

        foreach (array_chunk($rows, 1000) as $chunk) {
            DB::table('bible_verses')->upsert(array_map(function (array $r) use ($approved, &$skipped) {
                $category = $approved["{$r[0]}:{$r[2]}:{$r[3]}"] ?? null;

                if ($category !== null && self::isExcluded($r[4])) {
                    $skipped[] = "{$r[1]} {$r[2]}:{$r[3]}";
                    $category = null;
                }

                return [
                    'book_order' => $r[0], 'book' => $r[1], 'chapter' => $r[2], 'verse' => $r[3], 'text' => $r[4],
                    'is_daily_candidate' => $category !== null, 'daily_category' => $category,
                ];
            }, $chunk), ['book_order', 'chapter', 'verse'], ['book', 'text', 'is_daily_candidate', 'daily_category']);
        }

        // Verses absent from this text (e.g. the 16 the BSB omits): delete, or only retire one a past day showed.
        $keep = array_flip(array_map(fn (array $r) => "{$r[0]}:{$r[2]}:{$r[3]}", $rows));
        $stale = DB::table('bible_verses')->get(['id', 'book_order', 'chapter', 'verse'])
            ->reject(fn ($v) => isset($keep["{$v->book_order}:{$v->chapter}:{$v->verse}"]))->pluck('id');
        $picked = DB::table('daily_verses')->whereIn('bible_verse_id', $stale)->pluck('bible_verse_id');
        DB::table('bible_verses')->whereIn('id', $stale->diff($picked))->delete();
        DB::table('bible_verses')->whereIn('id', $picked)->update(['is_daily_candidate' => false, 'daily_category' => null]);

        // Today's verse is cached until midnight; drop it so the new text shows now. A pick no longer in the
        // approved collection is withdrawn too, so the next request picks an approved one for today.
        $today = now(DailyVerse::TIMEZONE)->toDateString();
        DB::table('daily_verses')->where('date', $today)
            ->whereIn('bible_verse_id', DB::table('bible_verses')->where('is_daily_candidate', false)->select('id'))->delete();
        Cache::forget("daily-verse:{$today}");

        $candidates = DB::table('bible_verses')->where('is_daily_candidate', true)->count();
        $this->info(count($rows)." verses imported; {$candidates} can be the verse of the day.");

        if ($skipped !== []) {
            $this->warn('Skipped from the approved collection (excluded wording): '.implode(', ', $skipped));
        }

        return self::SUCCESS;
    }

    /** Book names in canonical order (1 Genesis … 66 Revelation), as the bundled BSB spells them. */
    public const BOOKS = [
        'Genesis', 'Exodus', 'Leviticus', 'Numbers', 'Deuteronomy', 'Joshua', 'Judges', 'Ruth', '1 Samuel', '2 Samuel',
        '1 Kings', '2 Kings', '1 Chronicles', '2 Chronicles', 'Ezra', 'Nehemiah', 'Esther', 'Job', 'Psalm', 'Proverbs',
        'Ecclesiastes', 'Song of Solomon', 'Isaiah', 'Jeremiah', 'Lamentations', 'Ezekiel', 'Daniel', 'Hosea', 'Joel',
        'Amos', 'Obadiah', 'Jonah', 'Micah', 'Nahum', 'Habakkuk', 'Zephaniah', 'Haggai', 'Zechariah', 'Malachi',
        'Matthew', 'Mark', 'Luke', 'John', 'Acts', 'Romans', '1 Corinthians', '2 Corinthians', 'Galatians', 'Ephesians',
        'Philippians', 'Colossians', '1 Thessalonians', '2 Thessalonians', '1 Timothy', '2 Timothy', 'Titus',
        'Philemon', 'Hebrews', 'James', '1 Peter', '2 Peter', '1 John', '2 John', '3 John', 'Jude', 'Revelation',
    ];

    /**
     * Safety net over the approved collection: a listed verse containing any of these words is skipped, so
     * no verse of the day speaks of violence, revenge, condemnation or threats, or of slaves, spouses or
     * sexual conduct. Whole words, case-insensitive; "slow to anger" is removed before the check.
     */
    public const EXCLUDED = 'kill\w*|slay\w*|slain|slaughter\w*|murder\w*|sword\w*|spear|bow|arrow\w*|blood\w*'
        .'|destr\w+|wrath|anger|angry|fury|furious|venge\w*|aveng\w*|revenge|repay|curse\w*|cursed'
        .'|enem\w+|foe\w*|adversar\w+|wicked\w*|evil\w*|death|die|dies|died|dead|grave|Sheol|Hades|hell|fire'
        .'|punish\w*|judg\w*|condemn\w*|war|wars|battle\w*|fight\w*|strike\w*|struck|beat\w*|rod|wound\w*'
        .'|terror\w*|perish\w*|ruin\w*|doom\w*|disaster|plague\w*|vomit|slave\w*|master\w*|wife|wives|husband\w*'
        .'|wom[ae]n|virgin\w*|adulter\w*|immoral\w*|prostitut\w*|harlot\w*|sexual\w*|lust\w*|drunk\w*|fool\w*'
        .'|sluggard\w*|scoff\w*|mock\w*|hate\w*|hatred|jealous\w*|devil|demon\w*|Satan|serpent|viper\w*|weep\w*';

    public static function isExcluded(string $text): bool
    {
        return preg_match('/\b(?:'.self::EXCLUDED.')\b/iu', str_ireplace('slow to anger', '', $text)) === 1;
    }

    /**
     * The approved collection (database/data/daily-verses.php), keyed "book order:chapter:verse" => category.
     * A verse listed twice keeps its first category.
     *
     * @return array<string, string>
     */
    public static function approvedCollection(): array
    {
        $orders = array_flip(self::BOOKS);
        $approved = [];

        foreach (require database_path('data/daily-verses.php') as $category => $references) {
            foreach ($references as $reference) {
                if (! preg_match('/^(.+) (\d+):(\d+)$/u', $reference, $m) || ! isset($orders[$m[1]])) {
                    throw new \InvalidArgumentException("Bad reference in daily-verses.php: {$reference}");
                }
                $approved[($orders[$m[1]] + 1).":{$m[2]}:{$m[3]}"] ??= $category;
            }
        }

        return $approved;
    }
}
