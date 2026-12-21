<?php

namespace App\Games\Salamis;

use InvalidArgumentException;

/**
 * Allocates faction boat numbers. Each player receives a contiguous block based
 * on fleet size, e.g. two-boat players get P1-P2, P3-P4, ... (Jason). A side may
 * not exceed Rules::MAX_BOATS_PER_SIDE.
 */
final class BoatAllocator
{
    /**
     * @param  list<int|string>  $playerKeys  one side's players, in allocation order
     * @return array<int|string, list<int>>  player key => boat numbers
     */
    public static function allocate(array $playerKeys, int $boatsPerPlayer): array
    {
        if ($boatsPerPlayer < Rules::MIN_BOATS_PER_PLAYER || $boatsPerPlayer > Rules::MAX_BOATS_PER_PLAYER) {
            throw new InvalidArgumentException("Boats per player must be between ".Rules::MIN_BOATS_PER_PLAYER.' and '.Rules::MAX_BOATS_PER_PLAYER.'.');
        }

        $total = count($playerKeys) * $boatsPerPlayer;
        if ($total > Rules::MAX_BOATS_PER_SIDE) {
            throw new InvalidArgumentException("A side cannot have more than ".Rules::MAX_BOATS_PER_SIDE." boats ({$total} requested).");
        }

        $blocks = [];
        $next = 1;
        foreach ($playerKeys as $key) {
            $blocks[$key] = range($next, $next + $boatsPerPlayer - 1);
            $next += $boatsPerPlayer;
        }

        return $blocks;
    }
}
