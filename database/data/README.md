# Bundled data

## `bible-bsb.json.gz`: Berean Standard Bible, for the dashboard's daily verse

CPSU ONE keeps its own copy of the Bible text. The dashboard reads it from MySQL; no Bible API or CDN is called while CPSU ONE runs, and nothing is paid for.

| Item        | Value                                                                                                                                         |
| ----------- | --------------------------------------------------------------------------------------------------------------------------------------------- |
| Translation | Berean Standard Bible (BSB), modern English, 66 books, 31,086 verses                                                                          |
| Licence     | **Public domain.** Dedicated to the public domain (CC0) on 30 April 2023: "Licensing is not required for any use." (berean.bible/licensing.htm) |
| Attribution | Shown under every verse: "Berean Standard Bible (BSB)". The publisher invites verbatim copies to bear the Berean name; attribution is appreciated, not required. |
| Source      | The publisher's own plain-text file, `https://bereanbible.com/bsb.txt` (listed on berean.bible/downloads.htm)                               |
| Downloaded  | 18 December 2026                                                                                                                              |
| Format      | gzipped JSON array of rows `[book order 1–66, book name, chapter, verse, text]`                                                               |

Replaced the King James Version on 18 December 2026 at the product owner's request, for modern wording ("you", "says" instead of "thee", "saith"). The NKJV was asked for first but is copyrighted (Thomas Nelson), so it cannot be bundled without a licence.

Licensing notes:

- The publisher's terms (berean.bible/terms.htm) say: "For derivative works that vary from the official text, we respectfully request that the Berean name is not used." The bundled text is therefore kept verbatim: only whitespace is normalized. Do not reword verses while keeping the BSB name.
- Other translations are **not** assumed to be free to use. Check each one's licence and publisher before adding it.

### How the source was converted

1. The file's two notice lines and its `Verse<TAB>Berean Standard Bible` header were skipped.
2. Each line `Book Chapter:Verse<TAB>text` became one row; books are numbered in file order (Genesis 1 … Revelation 66). Psalms is named `Psalm` in the source.
3. The 16 verses the BSB leaves empty, following the oldest manuscripts, were dropped: Matthew 17:21, 18:11, 23:14; Mark 7:16, 9:44, 9:46, 11:26, 15:28; Luke 17:36, 23:17; John 5:4; Acts 8:37, 15:34, 24:7, 28:29; Romans 16:24.

The BSB writes numbers as numerals ("930 years") and has no footnote markers in this file. `tests/Feature/DailyVerseTest.php` checks the count, the 66 books, John 3:16 and the absence of notes or brackets.

### Loading it

```bash
php artisan migrate
php artisan cpsu:bible-import    # about a second; safe to run again (rows matched by book, chapter, verse)
```

Until it has run, the dashboard simply shows no verse. Running it over an earlier translation replaces each verse's text in place (past daily picks keep their row), deletes verses the BSB omits unless a past day showed one, and clears today's cached verse.

### Which verses can be the verse of the day

Requirements from the product owner (19 December 2026), replacing the earlier book-and-wording filter:

- **One verse per day for all CPSU personnel**, whatever their campus, office, account or login time. It changes at 12:00 AM Asia/Manila.
- **Only an approved collection**: [`daily-verses.php`](daily-verses.php) lists hand-picked single verses under 14 categories: Encouragement, Support, Strength, Hope, Wisdom, Peace, Kindness, Patience, Gratitude, Guidance, Unity, Compassion, Integrity, Perseverance. Each verse was read in its BSB wording; verses that read as fragments, Psalm verses that open with the psalm's heading, and verses with a harsh tone were left out. Today it holds 265 verses (about 9 months without a repeat).
- **Excluded wording as a safety net**: `BibleImport::EXCLUDED` lists words about violence, revenge, condemnation, threats, slaves, spouses or sexual conduct ("enemies", "wicked", "death", "curse", "judge", "wives" …). A listed verse containing one is skipped, and the import names it.

`cpsu:bible-import` sets `bible_verses.is_daily_candidate` and `daily_category` from the collection. To add or remove a verse, edit `daily-verses.php` (BSB book names, e.g. `Psalm 23:2`) and run the import again; `tests/Feature/DailyVerseTest.php` checks that every reference exists and none has excluded wording. If today's verse is no longer approved after an import, it is withdrawn and today gets a new pick.

How a day's verse is chosen (`App\Services\DailyVerse`):

1. The first request of the Asia/Manila day picks a random approved verse that has never been shown, stores it in `daily_verses` (the history; one row per date, unique) and caches it until midnight. Every later request that day reads the same row, so the verse never changes on refresh or login.
2. When every approved verse has been shown, the draw starts over but skips verses shown in the last 180 days (`DailyVerse::RECENT_DAYS`).
3. If the pick fails (a database error, or no candidates), the dashboard shows the last published verse, is not stored as today's pick, and the pick is tried again after 5 minutes.

No API is called: the text and the collection are local, so there is nothing to pay for and nothing per employee.
