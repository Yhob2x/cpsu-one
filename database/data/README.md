# Bundled data

## `bible-kjv.json.gz`: King James Version, for the dashboard's daily verse

CPSU ONE keeps its own copy of the Bible text. The dashboard reads it from MySQL; no Bible API or CDN is called while CPSU ONE runs, and nothing is paid for.

| Item        | Value                                                                                                                     |
| ----------- | ------------------------------------------------------------------------------------------------------------------------- |
| Translation | King James Version (KJV), 1769 standardized text, 66 books (no Apocrypha), 31,102 verses                                  |
| Licence     | **Public domain.** Marked `"copyright": "PUBLIC DOMAIN"` in the source's own metadata (`bibles/bibles.json`, id `en-kjv`) |
| Attribution | Shown under every verse: "King James Version (KJV)"                                                                       |
| Source      | [wldeh/bible-api](https://github.com/wldeh/bible-api), `bibles/en-kjv/books/<book>/chapters/<n>.json`                     |
| Pinned at   | commit `1d6987e268fcadb1e96ceb487e3d365a5e837f4a` (17 June 2024), downloaded 16 December 2026                             |
| Format      | gzipped JSON array of rows `[book order 1–66, book name, chapter, verse, text]`                                           |

Licensing notes:

- The KJV is public domain in the Philippines. Only the United Kingdom keeps a Crown right over printing it, which does not apply here.
- The wldeh/bible-api README says its code is MIT and that each translation carries its own copyright. The repository has no LICENSE file. CPSU ONE uses only the public-domain text, not the project's code.
- Other translations in that repository are **not** assumed to be free to use. Check each one's `copyright` field and its publisher before adding it.

### Why KJV

Among the translations that the source marks public domain, the KJV was the only clean one. In the World English Bible (British Edition) and the ASV, poetic verses are cut to their first line (for example, Psalm 23:4 ends at "the shadow of death,"). The WEB editions also mix footnotes into the verse text, and the American WEB has no copyright statement in the metadata.

### How the source was cleaned

1. Every chapter file lists each verse twice. The copies were checked to be identical and one was kept.
2. Paragraph marks (`¶`) removed, whitespace collapsed.
3. Translators' notes that the source appends after the verse (`…the darkness.1.4 the light from…: Heb. between…`) cut at the verse's own `chapter.verse` marker. Afterwards no verse contains a digit.

`tests/Feature/DailyVerseTest.php` checks the count, the 66 books, John 3:16 and the absence of notes.

### Loading it

```bash
php artisan migrate
php artisan cpsu:bible-import    # about a second; safe to run again (rows matched by book, chapter, verse)
```

Until it has run, the dashboard simply shows no verse.

### Which verses can be the verse of the day

Decided with the product owner (16 December 2026): random, but only encouraging books, and only verses that read on their own. The import sets `bible_verses.is_daily_candidate` (`App\Console\Commands\BibleImport::isDailyCandidate`):

- Psalms, Proverbs, Isaiah 40–66, Matthew, Mark, Luke, John, Romans to Jude.
- 40 to 240 characters, ending with `.` or `!`.
- Not starting with "And" or "Then"; no dialogue framing ("said", "saith", "saying", "answered", "spake") and no greetings ("salute", "greet").

That leaves 5,624 verses: about 15 years without a repeat. `App\Services\DailyVerse` picks one unused candidate on the first request of each Asia/Manila day, stores it in `daily_verses` and caches it. Everyone sees the same verse until midnight in Manila. The rules are a filter, not a curation, so an occasional verse will read oddly out of context. A hand-picked list of references would fix that if it matters.
