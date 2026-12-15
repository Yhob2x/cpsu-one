<?php

namespace App\Integrations;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * "Featured News" from the public cpsu.edu.ph homepage.
 *
 * shortcut: the site has no feed or API, so this reads the homepage markup; switch to an API if one is published.
 */
class CpsuNews
{
    public const SITE = 'https://cpsu.edu.ph/';

    public const ARCHIVE = 'https://cpsu.edu.ph/load-news';

    private const CACHE_KEY = 'cpsu-news.featured';

    /** @return list<array{title: string, url: string, image: ?string, date: ?string}> */
    public function featured(): array
    {
        return Cache::remember(
            self::CACHE_KEY,
            // A failed or empty fetch retries after 5 minutes instead of an hour.
            fn (array $items) => $items ? 3600 : 300,
            function (): array {
                try {
                    return self::parse(Http::timeout(5)->get(self::SITE)->throw()->body());
                } catch (Throwable $e) {
                    Log::warning('CPSU news fetch failed', ['error' => $e->getMessage()]);

                    return [];
                }
            },
        );
    }

    /** @return list<array{title: string, url: string, image: ?string, date: ?string}> */
    public static function parse(string $html, int $limit = 6): array
    {
        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8"?>'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($dom);
        $items = [];

        foreach ($xpath->query("//div[contains(concat(' ', normalize-space(@class), ' '), ' singel-course ')]") ?: [] as $card) {
            if (! $card instanceof DOMElement) {
                continue;
            }

            $link = self::first($xpath, ".//a[contains(@href, '/news/')]", $card);
            $url = $link?->getAttribute('href');
            $title = self::clean($link?->textContent);

            // Only links and images on cpsu.edu.ph itself are rendered in the portal.
            if ($title === '' || ! self::onSite($url)) {
                continue;
            }

            $image = self::first($xpath, './/img', $card)?->getAttribute('src');
            $date = self::clean(self::first($xpath, './/small', $card)?->textContent);

            $items[] = [
                'title' => $title,
                'url' => $url,
                'image' => self::onSite($image) ? $image : null,
                'date' => $date ?: null,
            ];

            if (count($items) >= $limit) {
                break;
            }
        }

        return $items;
    }

    private static function first(DOMXPath $xpath, string $expression, DOMElement $context): ?DOMElement
    {
        $node = ($xpath->query($expression, $context) ?: null)?->item(0);

        return $node instanceof DOMElement ? $node : null;
    }

    private static function clean(?string $text): string
    {
        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', (string) $text));
    }

    private static function onSite(?string $url): bool
    {
        return is_string($url) && str_starts_with($url, self::SITE);
    }
}
