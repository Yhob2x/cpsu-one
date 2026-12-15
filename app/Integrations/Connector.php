<?php

namespace App\Integrations;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Base for read-only connectors to in-house systems (contract in docs/11).
 * Each system reads config('cpsu.<key>.url') and config('cpsu.<key>.token').
 * Every endpoint lives under <url>/api/cpsu-one/. Throws on failure.
 */
abstract class Connector
{
    /** The config key under cpsu.*, e.g. "hris". */
    abstract protected function key(): string;

    public function isConfigured(): bool
    {
        return (bool) config("cpsu.{$this->key()}.url");
    }

    /** Checks reachability without reading personal data. */
    public function ping(): void
    {
        $this->get('health');
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<mixed> the decoded JSON body
     */
    protected function get(string $path, array $query = []): array
    {
        return (array) $this->request()->get(ltrim($path, '/'), $query)->json();
    }

    private function request(): PendingRequest
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('CPSU_'.strtoupper($this->key()).'_URL is not set.');
        }

        return Http::baseUrl(rtrim((string) config("cpsu.{$this->key()}.url"), '/').'/api/cpsu-one/')
            ->withToken((string) config("cpsu.{$this->key()}.token"))
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(10)
            // GETs only: retry twice with backoff, and only for network errors or 5xx.
            ->retry([200, 800], when: fn ($e) => $e instanceof ConnectionException
                || ($e instanceof RequestException && $e->response->serverError()));
    }
}
