<?php

namespace App\Game;

use App\Enums\Facing;

/**
 * Applies one boat's commands for a turn. Movement only changes position and
 * facing; kills are resolved separately after both sides move (PM-0007).
 * Boats may pass through one another: only end positions count (Jason).
 */
final class Movement
{
    /**
     * PROVISIONAL - awaiting Jason. Jason's rule: a boat that hits the outside
     * boundary or the island is stuck until the end of the game. Interpretation
     * used here: the boat stays on its current intersection, becomes stuck, its
     * remaining command this turn is skipped, and a stuck boat ignores all
     * later commands (it neither moves nor turns).
     */
    public const STUCK_BOAT_CAN_TURN = false;
    public const SKIP_COMMANDS_AFTER_GETTING_STUCK = true;

    /**
     * @param  list<string>  $commands  normalized commands, in order
     * @return array{row: int, col: int, facing: Facing, stuck: bool, stuckAtCommand: ?int}
     */
    public static function apply(int $row, int $col, Facing $facing, array $commands, bool $stuck = false): array
    {
        $stuckAt = null;

        foreach ($commands as $i => $command) {
            if ($stuck) {
                if (self::STUCK_BOAT_CAN_TURN && $command !== Command::FORWARD) {
                    $facing = self::turn($facing, $command);
                }
                if (self::SKIP_COMMANDS_AFTER_GETTING_STUCK) {
                    continue;
                }
            }

            if ($command === Command::FORWARD) {
                [$dr, $dc] = $facing->step();
                $nextRow = $row + $dr;
                $nextCol = $col + $dc;

                if (self::isBlocked($nextRow, $nextCol)) {
                    $stuck = true;
                    $stuckAt = $i + 1;

                    continue;
                }

                $row = $nextRow;
                $col = $nextCol;

                continue;
            }

            $facing = self::turn($facing, $command);
        }

        return ['row' => $row, 'col' => $col, 'facing' => $facing, 'stuck' => $stuck, 'stuckAtCommand' => $stuckAt];
    }

    /** Off the board, or the central island under the statue. */
    public static function isBlocked(int $row, int $col): bool
    {
        $last = Rules::BOARD_INTERSECTIONS - 1;

        return $row < 0 || $col < 0 || $row > $last || $col > $last
            || ($row === Rules::CENTER && $col === Rules::CENTER);
    }

    private static function turn(Facing $facing, string $command): Facing
    {
        return match ($command) {
            Command::RIGHT => $facing->right(),
            Command::LEFT => $facing->left(),
            default => $facing,
        };
    }
}
