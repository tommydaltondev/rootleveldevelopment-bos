<?php

namespace App\Games\Salamis;

use App\Games\Salamis\Enums\GameStatus;
use App\Games\Salamis\Enums\Side;
use App\Games\Salamis\Enums\TurnPhase;
use App\Games\Salamis\Models\Boat;
use App\Games\Salamis\Models\Civilization;
use App\Games\Salamis\Models\Game;
use App\Games\Salamis\Models\Kill;
use App\Games\Salamis\Models\Move;
use App\Games\Salamis\Models\Player;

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
            'endReason' => $game->end_reason,
        ];
    }

    /** Kill points per civilization (one per distinct enemy boat sunk). @return array<int, int> */
    public static function killPoints(Game $game): array
    {
        return Kill::where('game_id', $game->id)
            ->selectRaw('civilization_id, count(distinct victim_boat_id) as points')
            ->groupBy('civilization_id')->pluck('points', 'civilization_id')
            ->map(fn ($p) => (int) $p)->all();
    }

    /**
     * Boats drawn on the board: those afloat, plus those destroyed in the turn
     * being shown (so the explosion and the red "sunk" highlight can be seen).
     */
    public static function visible(Game $game, Boat $boat): bool
    {
        return $boat->destroyed_turn === null
            || ($boat->destroyed_turn === $game->turn_number && $game->turn_phase === TurnPhase::Review);
    }

    /** Final scores for everyone once the game is over. */
    public static function results(Game $game): ?array
    {
        if ($game->status !== GameStatus::Finished) {
            return null;
        }

        $points = self::killPoints($game);
        $civs = $game->civilizations()->withCount(['players'])->get()->map(fn (Civilization $civ) => [
            'name' => $civ->name,
            'side' => $civ->side?->value,
            'kills' => $points[$civ->id] ?? 0,
            'statue' => $civ->statue_points,
            'total' => ($points[$civ->id] ?? 0) + $civ->statue_points,
            'boatsLeft' => Boat::whereIn('player_id', $civ->players()->pluck('id'))->whereNull('destroyed_turn')->count(),
        ])->sortByDesc('total')->values();

        $best = $civs->max('total');

        return [
            'civilizations' => $civs->all(),
            'winners' => $civs->where('total', $best)->pluck('name')->values()->all(),
            'statue' => $game->turn_log['statue'] ?? null,
            'statueWinner' => $game->statue_winner,
            'endReason' => $game->end_reason,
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
                'explodedAtCommand' => $m->exploded_at_command,
            ]]);

        $log = $game->turn_log ?? [];
        $mine = array_flip($boatIds);
        $only = fn (array $ids) => array_values(array_filter($ids, fn ($id) => isset($mine[$id])));

        return [
            'number' => $game->turn_number,
            'firstSide' => Turns::firstSide($game->turn_number)->value,
            'from' => (object) $from->all(),
            'killers' => $only($log['killers'] ?? []),
            'sunk' => $only($log['sunk'] ?? []),
            'exploded' => $only($log['exploded'] ?? []),
            // Events that involve at least one of these boats.
            'events' => array_values(array_filter($log['events'] ?? [], fn (array $e) => isset($mine[$e['boat'] ?? 0])
                || isset($mine[$e['killer'] ?? 0]) || isset($mine[$e['victim'] ?? 0]))),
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
            fn (Player $p) => $p->boats->filter(fn (Boat $b) => self::visible($game, $b))
                ->map(fn (Boat $b) => [...$b->toBoard(), 'civilization' => $civ->name])
        ))->values();
        $points = self::killPoints($game);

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
            'movable' => $civ->players->sum(fn (Player $p) => $p->boats->whereNull('destroyed_turn')->count()),
            'score' => ($points[$civ->id] ?? 0) + $civ->statue_points,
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
                'movable' => $game->boats()->whereNull('destroyed_turn')->count(),
            ],
            'lastTurn' => self::lastTurn($game, $boats->pluck('id')->all()),
            'results' => self::results($game),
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
                // Only this civilization's score (Jason); everyone's appears in results at the end.
                'score' => (self::killPoints($game)[$civ->id] ?? 0) + $civ->statue_points,
                'boats' => $player->boats->filter(fn (Boat $b) => self::visible($game, $b))->values()->map(fn (Boat $b) => [
                    ...$b->toBoard(),
                    'commands' => [$commands->get($b->id)?->command_1, $commands->get($b->id)?->command_2],
                ])->all(),
            ],
            'board' => self::board(),
            'placeUrl' => url("/salamis/play/{$token}/boats"),
            'boatsLeft' => $player->boats->whereNull('destroyed_turn')->count(),
            'lastTurn' => self::lastTurn($game, $player->boats->pluck('id')->all()),
            'results' => self::results($game),
        ];
    }
}
