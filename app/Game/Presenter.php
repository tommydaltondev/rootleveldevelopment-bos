<?php

namespace App\Game;

use App\Enums\Side;
use App\Models\Boat;
use App\Models\Civilization;
use App\Models\Game;
use App\Models\Player;

/**
 * Builds the data each screen receives. Students only ever receive their own
 * seat, boats, and civilization; the full picture goes to the teacher.
 */
final class Presenter
{
    public static function game(Game $game): array
    {
        return [
            'code' => $game->code,
            'mode' => $game->mode->value,
            'status' => $game->status->value,
            'turnSeconds' => $game->turn_seconds,
            'boatsPerPlayer' => $game->boats_per_player,
        ];
    }

    /** Board geometry and each side's start rows, for drawing the board. */
    public static function board(): array
    {
        $zones = [];
        foreach (Side::cases() as $side) {
            [$first, $last] = StartZone::rows($side);
            $zones[$side->value] = ['firstRow' => $first, 'lastRow' => $last];
        }

        return [
            'size' => Rules::BOARD_INTERSECTIONS,
            'center' => Rules::CENTER,
            'startZones' => $zones,
        ];
    }

    public static function teacher(Game $game): array
    {
        $game->load(['civilizations.players.boats']);

        $boats = $game->civilizations->flatMap(fn (Civilization $civ) => $civ->players->flatMap(
            fn (Player $p) => $p->boats->map(fn (Boat $b) => [...$b->toBoard(), 'civilization' => $civ->name])
        ))->values();

        $civilizations = $game->civilizations->map(fn (Civilization $civ) => [
            'id' => $civ->id,
            'name' => $civ->name,
            'side' => $civ->side?->value,
            'students' => $civ->players->map(fn (Player $p) => [
                'id' => $p->id,
                'typedName' => $p->typed_name,
                'boats' => $p->boats->map(fn (Boat $b) => $b->label())->all(),
            ])->all(),
        ])->all();

        $studentsBySide = [];
        foreach (Side::cases() as $side) {
            $studentsBySide[$side->value] = $game->civilizations
                ->filter(fn (Civilization $c) => $c->side === $side)
                ->sum(fn (Civilization $c) => $c->players->count());
        }

        return [
            'game' => self::game($game),
            'civilizations' => $civilizations,
            'totals' => [
                'students' => $game->civilizations->sum(fn (Civilization $c) => $c->players->count()),
                'boats' => array_map(fn (int $n) => $n * $game->boats_per_player, $studentsBySide),
                'maxBoatsPerSide' => Rules::MAX_BOATS_PER_SIDE,
                'maxStudents' => Rules::MAX_PLAYERS,
            ],
            'problems' => $game->status->value === 'lobby' ? Lobby::problems($game) : [],
            'board' => self::board(),
            'boats' => $boats->all(),
            'placement' => [
                'placed' => $boats->filter(fn (array $b) => $b['row'] !== null && $b['facing'] !== null)->count(),
                'total' => $boats->count(),
            ],
        ];
    }

    public static function student(Player $player, string $token): array
    {
        $player->load(['game', 'civilization', 'boats']);
        $civ = $player->civilization;

        return [
            'game' => self::game($player->game),
            'seat' => [
                'civilization' => $civ->name,
                'side' => $civ->side?->value,
                'boats' => $player->boats->map(fn (Boat $b) => $b->toBoard())->all(),
            ],
            'board' => self::board(),
            'placeUrl' => url("/play/{$token}/boats"),
        ];
    }
}
