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

    public static function teacher(Game $game): array
    {
        $game->load(['civilizations.players.boats']);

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
        ];
    }

    public static function student(Player $player): array
    {
        $player->load(['game', 'civilization', 'boats']);
        $civ = $player->civilization;

        return [
            'game' => self::game($player->game),
            'seat' => [
                'civilization' => $civ->name,
                'side' => $civ->side?->value,
                'boats' => $player->boats->map(fn (Boat $b) => $b->label())->all(),
            ],
        ];
    }
}
