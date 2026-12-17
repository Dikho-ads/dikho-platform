<?php

namespace App\Services;

/**
 * X-Dikho-Signature: t=<unix>,v1=<hex hmac_sha256(secret, "<t>.<raw body>")>.
 */
final class WebhookSignature
{
    public const TOLERANCE_SECONDS = 300;

    public static function sign(string $secret, string $body, int $timestamp): string
    {
        return 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$body, $secret);
    }

    public static function verify(?string $header, string $body, string $secret, ?int $now = null): bool
    {
        if (blank($header) || $secret === '') {
            return false;
        }

        $parts = [];
        foreach (explode(',', (string) $header) as $piece) {
            [$key, $value] = array_pad(explode('=', trim($piece), 2), 2, '');
            $parts[$key][] = $value;
        }

        $timestamp = $parts['t'][0] ?? '';
        if (! ctype_digit($timestamp) || abs(($now ?? time()) - (int) $timestamp) > self::TOLERANCE_SECONDS) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$body, $secret);
        foreach ($parts['v1'] ?? [] as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }
}
