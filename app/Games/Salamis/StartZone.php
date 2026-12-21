<?php

namespace App\Games\Salamis;

use App\Games\Salamis\Enums\Side;

/**
 * Where each side may place its boats before the first turn. Boats may share
 * a starting intersection (Jason, 2026-12-20).
 */
final class StartZone
{
    /** @return array{0: int, 1: int} inclusive [first row, last row] */
    public static function rows(Side $side): array
    {
        $last = Rules::BOARD_INTERSECTIONS - 1;
        $gap = Rules::START_MIN_DISTANCE_FROM_CENTER;

        return match ($side) {
            Side::Persian => [0, Rules::CENTER - $gap],
            Side::Greek => [Rules::CENTER + $gap, $last],
        };
    }

    public static function allows(Side $side, int $row, int $col): bool
    {
        [$first, $last] = self::rows($side);

        return $row >= $first && $row <= $last
            && $col >= 0 && $col < Rules::BOARD_INTERSECTIONS;
    }
}
