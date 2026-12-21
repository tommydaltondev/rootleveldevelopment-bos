<?php

namespace App\Game;

use App\Enums\GameStatus;
use App\Enums\Side;
use App\Enums\TurnPhase;
use App\Models\Boat;
use App\Models\Civilization;
use App\Models\Game;
use App\Models\Move;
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
            'turnNumber' => $game->turn_number,
            'turnPhase' => $game->turn_phase?->value,
            // Milliseconds since epoch; clients correct for clock differences with serverNow.
            'turnEndsAt' => $game->turn_ends_at?->getTimestampMs(),
            'serverNow' => now()->getTimestampMs(),
            'lastTurnDeclared' => (bool) $game->last_turn_declared,
        ];
    }

    /**
     * Where the given boats were before the most recent resolved turn, so the
     * board can replay the moves (Greek first on odd turns, Persian first on even).
     *
     * @param  list<int>  $boatIds
     */
    public static function lastTurn(Game $game, array $boatIds): ?array
    {
        if ($game->turn_phase !== TurnPhase::Review || $game->turn_number < 1) {
            return null;
        }

        $from = Move::where('game_id', $game->id)->where('turn_number', $game->turn_number)
            ->whereIn('boat_id', $boatIds)->where('resolved', true)->get()
            ->mapWithKeys(fn (Move $m) => [$m->boat_id => [
                'row' => $m->from_row,
                'col' => $m->from_col,
                'facing' => $m->from_facing?->value,
                'stuckAtCommand' => $m->stuck_at_command,
            ]]);

        return [
            'number' => $game->turn_number,
            'firstSide' => Turns::firstSide($game->turn_number)->value,
            'from' => (object) $from->all(),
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

        $entering = $game->status === GameStatus::Playing && $game->turn_phase === TurnPhase::Entry;
        $entered = $entering
            ? Move::where('game_id', $game->id)->where('turn_number', $game->turn_number)
                ->whereNotNull('command_1')->whereNotNull('command_2')->pluck('boat_id')->flip()
            : collect();

        $civilizations = $game->civilizations->map(fn (Civilization $civ) => [
            'id' => $civ->id,
            'name' => $civ->name,
            'side' => $civ->side?->value,
            'students' => $civ->players->map(fn (Player $p) => [
                'id' => $p->id,
                'typedName' => $p->typed_name,
                'boats' => $p->boats->map(fn (Boat $b) => $b->label())->all(),
                'rejoinPending' => $p->rejoin_expires_at?->isFuture() ?? false,
            ])->all(),
            // Counts only: the projected teacher screen never shows a student's commands.
            'entered' => $civ->players->sum(fn (Player $p) => $p->boats->filter(fn (Boat $b) => $entered->has($b->id))->count()),
            'movable' => $civ->players->sum(fn (Player $p) => $p->boats->where('stuck', false)->count()),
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
            'turn' => [
                'beginProblem' => $game->status === GameStatus::Lobby ? null : Turns::beginProblem($game),
                'entered' => $entered->count(),
                'movable' => $boats->where('stuck', false)->count(),
            ],
            'lastTurn' => self::lastTurn($game, $boats->pluck('id')->all()),
        ];
    }

    public static function student(Player $player, string $token): array
    {
        $player->load(['game', 'civilization', 'boats']);
        $civ = $player->civilization;
        $game = $player->game;

        $commands = $game->turn_phase === TurnPhase::Entry
            ? Move::where('turn_number', $game->turn_number)->whereIn('boat_id', $player->boats->pluck('id'))->get()->keyBy('boat_id')
            : collect();

        return [
            'game' => self::game($game),
            'seat' => [
                'civilization' => $civ->name,
                'side' => $civ->side?->value,
                'boats' => $player->boats->map(fn (Boat $b) => [
                    ...$b->toBoard(),
                    'commands' => [$commands->get($b->id)?->command_1, $commands->get($b->id)?->command_2],
                ])->all(),
            ],
            'board' => self::board(),
            'placeUrl' => url("/play/{$token}/boats"),
            'lastTurn' => self::lastTurn($game, $player->boats->pluck('id')->all()),
        ];
    }
}
