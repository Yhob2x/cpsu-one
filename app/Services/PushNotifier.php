<?php

namespace App\Services;

use App\Models\PushSubscription;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\ContentEncoding;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * Sends Web Push notifications to employees' browsers and installed PWAs.
 * Payloads are shown on lock screens, so only send what any employee may see (announcement titles, not personal data).
 *
 * The VAPID keys are created on first use and kept in storage/app/private/webpush-keys.json (no .env setting).
 * Keep that file when moving servers: new keys switch notifications off on every device until turned on again.
 */
class PushNotifier
{
    /** @var array<string, array{publicKey: string, privateKey: string}|false> keys read this request, by file (false: unavailable) */
    private static array $loaded = [];

    public static function path(): string
    {
        return (string) config('services.webpush.keys_path');
    }

    /** @return array{publicKey: string, privateKey: string}|null */
    public static function keys(): ?array
    {
        $path = self::path();
        if (! isset(self::$loaded[$path])) {
            if (! is_file($path)) {
                self::create();
            }
            $keys = json_decode((string) @file_get_contents($path), true);
            self::$loaded[$path] = is_array($keys) && is_string($keys['publicKey'] ?? null) && is_string($keys['privateKey'] ?? null)
                ? ['publicKey' => $keys['publicKey'], 'privateKey' => $keys['privateKey']]
                : false;
        }

        return self::$loaded[$path] ?: null;
    }

    public static function publicKey(): ?string
    {
        return self::keys()['publicKey'] ?? null;
    }

    public static function enabled(): bool
    {
        return self::keys() !== null;
    }

    /** A P-256 key pair in the form browsers and push services expect (base64url, uncompressed public point). */
    private static function create(): void
    {
        $options = ['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC];
        // Windows PHP finds no openssl.cnf on its own (XAMPP ships one next to PHP); Linux needs nothing.
        $cnf = getenv('OPENSSL_CONF') ?: dirname(PHP_BINARY).'/extras/ssl/openssl.cnf';
        if (PHP_OS_FAMILY === 'Windows' && is_file($cnf)) {
            $options['config'] = $cnf;
        }

        $key = @openssl_pkey_new($options);
        $ec = $key ? (openssl_pkey_get_details($key)['ec'] ?? null) : null;
        if (! is_array($ec)) {
            Log::warning('Web Push keys could not be created', ['openssl' => openssl_error_string() ?: null]);

            return;
        }

        $b64 = fn (string $bytes) => rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
        $pad = fn (string $n) => str_pad($n, 32, "\0", STR_PAD_LEFT);
        $json = (string) json_encode([
            'publicKey' => $b64("\x04".$pad($ec['x']).$pad($ec['y'])),
            'privateKey' => $b64($pad($ec['d'])),
        ]);

        File::ensureDirectoryExists(dirname(self::path()));
        // Mode x: never overwrite keys another request created a moment ago (devices subscribe to them).
        $file = @fopen(self::path(), 'x');
        if ($file) {
            fwrite($file, $json);
            fclose($file);
            @chmod(self::path(), 0600);
        }
    }

    /**
     * @param  iterable<PushSubscription>  $subscriptions
     * @param  array{title: string, body?: string, url?: string, tag?: string}  $payload
     * @return int notifications the push services accepted
     */
    public function send(iterable $subscriptions, array $payload): int
    {
        $keys = self::keys();
        if ($keys === null) {
            return 0;
        }

        $push = new WebPush(['VAPID' => [
            // Push services contact this address about problems.
            'subject' => config('app.url'),
            'publicKey' => $keys['publicKey'],
            'privateKey' => $keys['privateKey'],
        ]], ['TTL' => 86400]);
        $push->setReuseVAPIDHeaders(true);

        $byEndpoint = [];
        $json = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        foreach ($subscriptions as $sub) {
            $byEndpoint[$sub->endpoint] = $sub;
            $push->queueNotification(Subscription::create([
                'endpoint' => $sub->endpoint,
                'publicKey' => $sub->p256dh,
                'authToken' => $sub->auth,
                'contentEncoding' => ContentEncoding::aes128gcm,
            ]), $json);
        }

        $sent = 0;
        foreach ($push->flush() as $report) {
            if ($report->isSuccess()) {
                $sent++;
            } elseif ($report->isSubscriptionExpired()) {
                // The person turned notifications off or the browser dropped them: stop sending there.
                ($byEndpoint[$report->getEndpoint()] ?? null)?->delete();
            } else {
                // Never log the endpoint: it addresses one employee's device.
                Log::warning('Push notification failed', ['reason' => $report->getReason()]);
            }
        }

        return $sent;
    }
}
