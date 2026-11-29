<?php

namespace Archerzdip\Schedulerx\Support;

/**
 * 与调度平台 Go 端 dispatchcrypto 完全一致的签名实现。
 *
 * canonical = app_id \n timestamp \n nonce \n METHOD \n path \n query \n sha256hex(body)
 * sign      = HMAC-SHA256(secret, canonical)，小写 hex
 */
final class Signature
{
    public static function canonical($appId, $timestamp, $nonce, $method, $path, $query, $rawBody)
    {
        return implode("\n", [
            (string) $appId,
            (string) $timestamp,
            (string) $nonce,
            strtoupper((string) $method),
            (string) $path,
            (string) $query,
            hash('sha256', (string) $rawBody),
        ]);
    }

    public static function sign($canonical, $secret)
    {
        return hash_hmac('sha256', $canonical, (string) $secret);
    }

    public static function verify($canonical, $secret, $signature)
    {
        $expected = self::sign($canonical, $secret);

        return hash_equals($expected, strtolower(trim((string) $signature)));
    }
}