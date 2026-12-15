<?php

namespace App\Support;

use RuntimeException;

/**
 * CPSU ONE's one-click sign-in key. CPSU ONE signs each launch link with its private key; every system
 * checks it with the public key, which is safe to share: it can verify links but cannot make them.
 * Signed message: "lowercased email|unix timestamp|SYSTEM CODE", RSA-SHA256, base64url.
 */
class SsoSigner
{
    public static function path(): string
    {
        return (string) config('cpsu.sso_private_key_path');
    }

    public static function available(): bool
    {
        return is_readable(self::path());
    }

    public static function sign(string $message): string
    {
        if (! openssl_sign($message, $signature, (string) file_get_contents(self::path()), OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Cannot sign with the CPSU ONE sign-in key.');
        }

        return rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
    }

    /** The public key as PEM, served at /sso/public-key.pem for systems to fetch. */
    public static function publicKeyPem(): ?string
    {
        $key = self::available() ? openssl_pkey_get_private((string) file_get_contents(self::path())) : false;

        $details = $key ? openssl_pkey_get_details($key) : false;

        return $details ? $details['key'] : null;
    }

    /** The public key on one line (base64 of its PEM): the optional CPSU_ONE_PUBLIC_KEY override on a system. */
    public static function publicKey(): ?string
    {
        $pem = self::publicKeyPem();

        return $pem ? base64_encode($pem) : null;
    }

    /** Writes a new 2048-bit RSA key to path() and returns the public key line. Replaces any earlier key. */
    public static function generate(): string
    {
        // Windows PHP builds need an openssl.cnf to make keys; Linux finds its own.
        $conf = getenv('OPENSSL_CONF') ?: dirname(PHP_BINARY).'/extras/ssl/openssl.cnf';
        $options = ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA] + (is_file($conf) ? ['config' => $conf] : []);

        $key = openssl_pkey_new($options);
        if (! $key || ! openssl_pkey_export($key, $pem, null, $options)) {
            throw new RuntimeException('OpenSSL could not create a key: '.openssl_error_string());
        }

        if (! is_dir(dirname(self::path()))) {
            mkdir(dirname(self::path()), 0700, true);
        }
        file_put_contents(self::path(), $pem, LOCK_EX);
        @chmod(self::path(), 0600);

        return (string) self::publicKey();
    }
}
