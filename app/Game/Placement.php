<?php

namespace App\Game;

use App\Enums\Facing;
use App\Enums\GameStatus;
use App\Models\Boat;
use App\Models\Player;
use Illuminate\Validation\ValidationException;

/**
 * Before the first turn, each student chooses every boat's starting
 * intersection and facing inside their side's start zone. Placements can be
 * changed until play begins.
 */
final class Placement
{
    public static function place(Player $player, Boat $boat, int $row, int $col, Facing $facing): Boat
    {
        if ($boat->player_id !== $player->id) {
            abort(404);
        }

        if ($player->game->status !== GameStatus::Placement) {
            throw ValidationException::withMessages(['placement' => 'Boats can only be placed before the first turn.']);
        }

        if (! StartZone::allows($boat->side, $row, $col)) {
            throw ValidationException::withMessages([
                'placement' => "{$boat->label()} must start in the shaded area on your side, at least "
                    .Rules::START_MIN_DISTANCE_FROM_CENTER.' intersections from the center line.',
            ]);
        }

        $boat->update(['row' => $row, 'col' => $col, 'facing' => $facing]);

        return $boat;
    }
}
