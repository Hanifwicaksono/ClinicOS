<?php

namespace App\Services\Edge;

/**
 * Tanda tangan HMAC-SHA256 untuk komunikasi Edge Node -> cloud.
 * Pesan yang ditandatangani: "<timestamp>.<body>", jadi body yang diubah
 * di tengah jalan atau request lama yang diputar ulang akan ditolak.
 */
class EdgeSignature
{
    public static function sign(string $secret, int $timestamp, string $body): string
    {
        return hash_hmac('sha256', $timestamp.'.'.$body, $secret);
    }

    public static function verify(string $secret, int $timestamp, string $body, string $signature, int $now, int $tolerance): bool
    {
        if (abs($now - $timestamp) > $tolerance) {
            return false;
        }

        return hash_equals(self::sign($secret, $timestamp, $body), $signature);
    }
}
