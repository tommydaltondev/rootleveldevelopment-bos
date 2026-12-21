<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Codes and private links shared by every game: game codes typed by
 * students, single-use rejoin codes, and the long tokens in private
 * teacher and student links. Only hashes of tokens and rejoin codes are
 * stored, never the values themselves.
 */
final class AccessCodes
{
    /** No 0/O, 1/I/L: easy to read off a projector and type on a Chromebook. */
    public const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public const TOKEN_LENGTH = 40;

    /** A short code such as a game code or rejoin code. */
    public static function short(int $length = 6, string $alphabet = self::ALPHABET): string
    {
        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $code;
    }

    /** A long random token for a private link (letters and digits only). */
    public static function token(): string
    {
        return Str::random(self::TOKEN_LENGTH);
    }

    /** The value to store in place of a token or code. */
    public static function hash(string $value): string
    {
        return hash('sha256', $value);
    }

    public static function matches(?string $hash, ?string $value): bool
    {
        return $hash !== null && $value !== null && hash_equals($hash, self::hash($value));
    }
}
