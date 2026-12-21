<?php

namespace App\Games\Salamis;

/**
 * Move commands (Jason): f = forward one intersection, r = rotate 90 degrees
 * right, l = rotate 90 degrees left, 0 = do nothing. Each boat enters two
 * commands per turn; any blank is filled in as 0.
 */
final class Command
{
    public const FORWARD = 'f';
    public const RIGHT = 'r';
    public const LEFT = 'l';
    public const NOTHING = '0';

    public const ALL = [self::FORWARD, self::RIGHT, self::LEFT, self::NOTHING];

    public const PER_TURN = 2;

    /** Blank becomes 0; letters are case-insensitive. Returns null for anything invalid. */
    public static function normalize(?string $command): ?string
    {
        $command = strtolower(trim((string) $command));
        if ($command === '') {
            return self::NOTHING;
        }

        return in_array($command, self::ALL, true) ? $command : null;
    }
}
