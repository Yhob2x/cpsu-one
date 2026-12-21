<?php

namespace App\Integrations\FaceId;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;

/**
 * FaceID v2 (self-hosted face registration and 1:1 verification), docs: <FACEID_BASE_URL>/../docs.
 * Settings: services.faceid.base_url / key / timeout. The key stays on the server: never logged or sent to the browser.
 * Every call returns the envelope's `data`, or throws FaceIdException with error.code and meta.request_id.
 */
class FaceIdService
{
    public const PLACEHOLDER_KEY = 'PASTE_YOUR_FACEID_API_KEY_HERE';

    /** Longest Retry-After we wait for (seconds) before retrying a 429 once; longer and the person retries. */
    private const MAX_RETRY_WAIT = 10;

    public function configured(): bool
    {
        $key = (string) config('services.faceid.key');

        return filled(config('services.faceid.base_url')) && $key !== '' && $key !== self::PLACEHOLDER_KEY;
    }

    /** @throws FaceIdException when the key is missing or still the placeholder */
    public function assertConfigured(): void
    {
        if (! $this->configured()) {
            throw FaceIdException::notConfigured();
        }
    }

    /**
     * @param  list<UploadedFile|string>  $images  1-7, one face each
     * @param  list<string>  $poses  front, left, right, up or down, one per image (optional)
     * @return array<string, mixed> person_id, samples, quality
     */
    public function register(string $personId, array $images, array $poses = []): array
    {
        return $this->send('POST', 'register', $this->enrolParts($personId, $images, $poses));
    }

    /**
     * Replaces the person's face template (re-enrolment).
     *
     * @param  list<UploadedFile|string>  $images
     * @param  list<string>  $poses
     * @return array<string, mixed>
     */
    public function replace(string $personId, array $images, array $poses = []): array
    {
        return $this->send('PUT', 'faces/'.rawurlencode($personId), $this->enrolParts($personId, $images, $poses));
    }

    /**
     * 1:1: do these frames (1-5, all must match) show this person? A non-match is not an error.
     *
     * @param  list<UploadedFile|string>  $frames
     * @return array<string, mixed> matched, person_id, score, threshold, frames, reason
     */
    public function verify(string $personId, array $frames): array
    {
        return $this->send('POST', 'verify', [['name' => 'person_id', 'contents' => $personId], ...$this->imageParts($frames)]);
    }

    /**
     * 1:N: who is this? person_id is null when unknown or ambiguous.
     *
     * @param  list<UploadedFile|string>  $frames
     * @return array<string, mixed>
     */
    public function identify(array $frames): array
    {
        return $this->send('POST', 'identify', $this->imageParts($frames));
    }

    /** @return array<string, mixed> person_id, registered, samples, registered_at, updated_at, last_verified_at */
    public function status(string $personId): array
    {
        return $this->send('GET', 'faces/'.rawurlencode($personId).'/status');
    }

    /**
     * Deletes the template; FaceID also records the consent as withdrawn.
     *
     * @return array<string, mixed>
     */
    public function delete(string $personId): array
    {
        return $this->send('DELETE', 'faces/'.rawurlencode($personId));
    }

    /** @return array<string, mixed> faces (count), quality (null when there is no single face) */
    public function qualityCheck(UploadedFile|string $image, ?string $pose = null): array
    {
        $parts = $this->imageParts([$image]);
        if ($pose !== null) {
            $parts[] = ['name' => 'pose', 'contents' => $pose];
        }

        return $this->send('POST', 'quality-check', $parts);
    }

    /**
     * A short-lived upload token (fut_...) for a browser that calls FaceID directly. CPSU ONE proxies
     * through its own routes instead, so nothing calls this yet.
     *
     * @return array<string, mixed> token, scope, person_id, expires...
     */
    public function createUploadToken(string $scope, ?string $personId = null, int $ttl = 120): array
    {
        return $this->send('POST', 'tokens', json: array_filter(
            ['scope' => $scope, 'person_id' => $personId, 'ttl' => $ttl], fn ($v) => $v !== null));
    }

    /**
     * No authentication; used by faceid:check.
     *
     * @return array<string, mixed> status, database, models, version
     */
    public function health(): array
    {
        return $this->send('GET', 'health');
    }

    /** @return array<string, mixed> count */
    public function count(): array
    {
        return $this->send('GET', 'faces/count');
    }

    /**
     * @param  list<UploadedFile|string>  $images
     * @param  list<string>  $poses
     * @return list<array<string, mixed>>
     */
    private function enrolParts(string $personId, array $images, array $poses): array
    {
        return [
            ['name' => 'person_id', 'contents' => $personId],
            // Only sent after the person agreed in CPSU ONE (recorded in face_enrollments).
            ['name' => 'consent', 'contents' => 'yes'],
            ...$this->imageParts($images),
            ...array_map(fn ($pose) => ['name' => 'pose', 'contents' => $pose], $poses),
        ];
    }

    /**
     * @param  list<UploadedFile|string>  $images
     * @return list<array<string, mixed>> one repeated `image` field per picture
     */
    private function imageParts(array $images): array
    {
        return array_map(function (UploadedFile|string $image, int $i) {
            $contents = $image instanceof UploadedFile ? $image->get() : $image;
            if ($contents === false) {
                throw new FaceIdException('invalid_image', 'An uploaded picture could not be read.');
            }

            return ['name' => 'image', 'contents' => $contents, 'filename' => 'image'.($i + 1).'.jpg'];
        }, $images, array_keys($images));
    }

    /**
     * @param  list<array<string, mixed>>  $parts  multipart fields
     * @param  array<string, mixed>|null  $json  JSON body instead
     * @return array<string, mixed>
     */
    private function send(string $method, string $path, array $parts = [], ?array $json = null): array
    {
        if ($path !== 'health') {
            $this->assertConfigured();
        }

        $response = $this->attempt($method, $path, $parts, $json);
        if ($response->status() === 429) {
            $wait = (int) ($response->header('Retry-After') ?: 1);
            if ($wait <= self::MAX_RETRY_WAIT) {
                Sleep::for(max(1, $wait))->seconds();
                $response = $this->attempt($method, $path, $parts, $json);
            }
        }

        $body = (array) $response->json();
        if ($response->successful() && ($body['success'] ?? false) === true) {
            return (array) ($body['data'] ?? []);
        }

        $error = new FaceIdException(
            (string) ($body['error']['code'] ?? 'http_'.$response->status()),
            (string) ($body['error']['message'] ?? $body['message'] ?? 'FaceID request failed.'),
            $response->status(),
            $body['meta']['request_id'] ?? null,
        );
        $this->log($error, $method, $path);

        throw $error;
    }

    /**
     * @param  list<array<string, mixed>>  $parts
     * @param  array<string, mixed>|null  $json
     */
    private function attempt(string $method, string $path, array $parts, ?array $json): Response
    {
        $timeout = (int) config('services.faceid.timeout', 15);
        $request = Http::baseUrl(rtrim((string) config('services.faceid.base_url'), '/').'/')
            ->acceptJson()
            ->connectTimeout($timeout)
            ->timeout($timeout);
        if ($path !== 'health') {
            $request = $request->withToken((string) config('services.faceid.key'));
        }

        try {
            return match (true) {
                $json !== null => $request->asJson()->send($method, $path, ['json' => $json]),
                $parts !== [] => $request->asMultipart()->send($method, $path, ['multipart' => $parts]),
                default => $request->send($method, $path),
            };
        } catch (ConnectionException $e) {
            $error = new FaceIdException('unavailable', 'FaceID could not be reached: '.$e->getMessage());
            $this->log($error, $method, $path);

            throw $error;
        }
    }

    /** The code, status and request id only: never the key or the pictures. */
    private function log(FaceIdException $e, string $method, string $path): void
    {
        $context = ['code' => $e->errorCode, 'status' => $e->status, 'request_id' => $e->requestId, 'endpoint' => $method.' '.$path];
        $e->isRetake() || in_array($e->errorCode, ['person_not_found', 'already_registered'], true)
            ? Log::info('FaceID: '.$e->getMessage(), $context)
            : Log::warning('FaceID: '.$e->getMessage(), $context);
    }
}
