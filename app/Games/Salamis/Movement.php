<?php

namespace App\Games\Salamis;

use App\Games\Salamis\Enums\Facing;

/**
 * Applies one boat's commands for a turn. Movement only changes position and
 * facing; kills are resolved separately after both sides move (Combat).
 * Boats may pass through one another: only end positions count (Jason).
 */
final class Movement
{
    /**
     * A boat whose forward move would leave the board or reach the central
     * island explodes at once (Jason): it stays on its last intersection (where
     * the explosion is drawn), its remaining command is skipped, it takes no
     * part in that turn's attacks, and nobody scores for it.
     *
     * @param  list<string>  $commands  normalized commands, in order
     * @return array{row: int, col: int, facing: Facing, exploded: bool, explodedAtCommand: ?int}
     */
    public static function apply(int $row, int $col, Facing $facing, array $commands): array
    {
        foreach ($commands as $i => $command) {
            if ($command === Command::FORWARD) {
                [$dr, $dc] = $facing->step();
                if (self::isBlocked($row + $dr, $col + $dc)) {
                    return ['row' => $row, 'col' => $col, 'facing' => $facing, 'exploded' => true, 'explodedAtCommand' => $i + 1];
                }
                $row += $dr;
                $col += $dc;
            } elseif ($command === Command::RIGHT) {
                $facing = $facing->right();
            } elseif ($command === Command::LEFT) {
                $facing = $facing->left();
            }
        }

        return ['row' => $row, 'col' => $col, 'facing' => $facing, 'exploded' => false, 'explodedAtCommand' => null];
    }

    /** Off the board, or the central island under the statue. */
    public static function isBlocked(int $row, int $col): bool
    {
        return ! self::onBoard($row, $col) || ($row === Rules::CENTER && $col === Rules::CENTER);
    }

    public static function onBoard(int $row, int $col): bool
    {
        $last = Rules::BOARD_INTERSECTIONS - 1;

        return $row >= 0 && $col >= 0 && $row <= $last && $col <= $last;
    }
}
