<?php

namespace App\Integrations\Hris;

use Generator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * CPSU HRIS v1 API (docs/cpsu-hris-data.md, Part 3): read-only, POST for every endpoint.
 * Uses the same settings as the sign-in check: services.hris.url (e.g. https://hris.cpsu.edu.ph/api) and services.hris.token.
 */
class HrisClient
{
    /** Checks the address and token; asks about an address no employee has, so no personal data comes back. */
    public function ping(): void
    {
        $this->post('employees/check-email', ['org_email' => 'cpsu-one-ping@invalid.invalid']);
    }

    /** @return Generator<int, mixed> one raw employee record per item, across all pages (suspended included) */
    public function employees(): Generator
    {
        return $this->pages('employees/list');
    }

    /** @return array<string, mixed> one employee record (POST /v1/employees/{id}) */
    public function employee(int $id): array
    {
        return (array) ($this->post('employees/'.$id, [])['data'] ?? []);
    }

    /**
     * Active HRIS announcements (visible, start <= now <= end) for every campus; `campus` null means all campuses.
     * Cached a minute, so a change in HRIS shows within a minute and HRIS gets about one call a minute.
     *
     * @return list<array<string, mixed>>
     */
    public function announcements(): array
    {
        return Cache::remember('hris.announcements', 60, fn () => array_values(array_filter(
            (array) ($this->post('announcements/list', [])['data'] ?? []), 'is_array')));
    }

    /** @return Generator<int, mixed> */
    private function pages(string $path): Generator
    {
        $page = 1;
        do {
            // 25 a page: records carry the photo as a data URI (some over 1 MB), so 100 a page can be very large.
            $body = $this->post($path, ['page' => $page, 'per_page' => 25]);
            yield from (array) ($body['data'] ?? []);
        } while (++$page <= (int) ($body['meta']['last_page'] ?? 1));
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<mixed> the decoded JSON body
     */
    private function post(string $path, array $body): array
    {
        return (array) $this->request()->post($path, $body)->json();
    }

    private function request(): PendingRequest
    {
        $url = (string) config('services.hris.url');
        if ($url === '') {
            throw new RuntimeException('HRIS_API_URL is not set.');
        }

        return Http::baseUrl(rtrim($url, '/').'/v1/')
            ->withToken((string) config('services.hris.token'))
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout(15)
            // Read-only POSTs, safe to repeat: retry twice, only for network errors or 5xx.
            ->retry([200, 800], when: fn ($e) => $e instanceof ConnectionException
                || ($e instanceof RequestException && $e->response->serverError()));
    }
}
