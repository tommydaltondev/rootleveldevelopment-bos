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
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The turn cycle (Jason): every student enters two commands per boat at the
 * same time; one timer ends entry for both sides (the teacher may end it
 * early, which works exactly like the timer running out); any blank becomes 0;
 * then all boats move, kills are worked out (Combat) and points recorded.
 */
final class Turns
{
    /** Commands that arrive this many seconds after the deadline still count (network delay). */
    public const GRACE_SECONDS = 2;

    public static function canBegin(Game $game): bool
    {
        return self::beginProblem($game) === null;
    }

    public static function beginProblem(Game $game): ?string
    {
        if ($game->status === GameStatus::Lobby) {
            return 'Start the game first.';
        }
        if ($game->status === GameStatus::Finished) {
            return 'The game is over.';
        }
        if ($game->status === GameStatus::Playing && $game->turn_phase === TurnPhase::Entry) {
            return 'This turn is still running.';
        }
        $unplaced = $game->boats()->where(fn ($q) => $q->whereNull('row')->orWhereNull('col')->orWhereNull('facing'))->count();
        if ($unplaced > 0) {
            return "{$unplaced} boat(s) still need to be placed.";
        }

        return null;
    }

    /** @param  int|null  $seconds  a new turn length chosen by the teacher for this turn and later ones */
    public static function begin(Game $game, ?int $seconds = null): void
    {
        DB::transaction(function () use ($game, $seconds) {
            $game = Game::whereKey($game->id)->lockForUpdate()->firstOrFail();
            if ($problem = self::beginProblem($game)) {
                throw ValidationException::withMessages(['turn' => $problem]);
            }

            $turn = $game->turn_number + 1;
            if ($seconds !== null) {
                $game->turn_seconds = $seconds;
            }
            $game->update([
                'status' => GameStatus::Playing,
                'turn_number' => $turn,
                'turn_phase' => TurnPhase::Entry,
                'turn_ends_at' => now()->addSeconds($game->turn_seconds),
            ]);

            $now = now();
            Move::insert($game->boats()->whereNull('destroyed_turn')->pluck('id')->map(fn (int $id) => [
                'game_id' => $game->id,
                'boat_id' => $id,
                'turn_number' => $turn,
                'resolved' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all());
        });
    }

    /** Save one boat's commands for the current turn. Blank stays null until the turn resolves. */
    public static function enter(Player $player, Boat $boat, ?string $first, ?string $second): Move
    {
        if ($boat->player_id !== $player->id) {
            abort(404);
        }

        $game = $player->game;
        self::resolveIfDue($game);
        $game->refresh();

        if ($game->status !== GameStatus::Playing || $game->turn_phase !== TurnPhase::Entry
            || now()->greaterThan($game->turn_ends_at->copy()->addSeconds(self::GRACE_SECONDS))) {
            throw ValidationException::withMessages(['commands' => 'Time is up for this turn.']);
        }
        if (! $boat->isAfloat()) {
            throw ValidationException::withMessages(['commands' => "{$boat->label()} has been destroyed."]);
        }

        $commands = [];
        foreach ([$first, $second] as $raw) {
            $blank = $raw === null || trim($raw) === '';
            $normalized = Command::normalize($raw);
            if ($normalized === null) {
                throw ValidationException::withMessages(['commands' => 'Commands must be f, r, l or 0.']);
            }
            $commands[] = $blank ? null : $normalized;
        }

        $move = Move::where('boat_id', $boat->id)->where('turn_number', $game->turn_number)->firstOrFail();
        $move->update(['command_1' => $commands[0], 'command_2' => $commands[1]]);

        return $move;
    }

    /** The teacher ends entry now; identical to the timer running out. */
    public static function endEarly(Game $game): void
    {
        self::resolve($game, force: true);
    }

    /** Called on every page load and poll: resolves the turn once its timer has run out. */
    public static function resolveIfDue(Game $game): void
    {
        if ($game->status === GameStatus::Playing && $game->turn_phase === TurnPhase::Entry
            && $game->turn_ends_at !== null && now()->greaterThanOrEqualTo($game->turn_ends_at->copy()->addSeconds(self::GRACE_SECONDS))) {
            self::resolve($game, force: false);
        }
    }

    public static function declareLastTurn(Game $game, bool $declared): void
    {
        if ($game->status === GameStatus::Lobby || $game->status === GameStatus::Finished) {
            throw ValidationException::withMessages(['turn' => $game->status === GameStatus::Lobby ? 'Start the game first.' : 'The game is over.']);
        }
        $game->update(['last_turn_declared' => $declared]);
    }

    /** Side whose moves are shown first this turn: Greek on odd turns, Persian on even (visual only). */
    public static function firstSide(int $turn): Side
    {
        return $turn % 2 === 1 ? Side::Greek : Side::Persian;
    }

    private static function resolve(Game $game, bool $force): void
    {
        DB::transaction(function () use ($game, $force) {
            // Lock so two polls arriving together cannot resolve the same turn twice.
            $game = Game::whereKey($game->id)->lockForUpdate()->firstOrFail();
            if ($game->status !== GameStatus::Playing || $game->turn_phase !== TurnPhase::Entry) {
                if ($force) {
                    throw ValidationException::withMessages(['turn' => 'No turn is running.']);
                }

                return;
            }

            $turn = $game->turn_number;
            $moves = Move::with('boat.player.civilization')->where('game_id', $game->id)
                ->where('turn_number', $turn)->where('resolved', false)->get();

            // 1. Movement: both sides' commands are applied before any kills.
            $log = [];
            $afloat = [];
            foreach ($moves as $move) {
                $boat = $move->boat;
                $commands = [Command::normalize($move->command_1), Command::normalize($move->command_2)];
                $result = Movement::apply($boat->row, $boat->col, $boat->facing, $commands);

                $move->update([
                    'command_1' => $commands[0],
                    'command_2' => $commands[1],
                    'resolved' => true,
                    'from_row' => $boat->row,
                    'from_col' => $boat->col,
                    'from_facing' => $boat->facing,
                    'to_row' => $result['row'],
                    'to_col' => $result['col'],
                    'to_facing' => $result['facing'],
                    'exploded_at_command' => $result['explodedAtCommand'],
                ]);
                $boat->fill(['row' => $result['row'], 'col' => $result['col'], 'facing' => $result['facing']]);

                if ($result['exploded']) {
                    // Explodes at once: no part in this turn's attacks, and no points for anyone.
                    $boat->fill(['destroyed_turn' => $turn, 'fate' => 'exploded']);
                    $log[] = ['type' => 'explosion', 'boat' => $boat->id, 'label' => $boat->label(), 'side' => $boat->side->value];
                } else {
                    $afloat[$boat->id] = $boat;
                }
                $boat->save();
            }

            // 2. Combat among the boats still afloat.
            $combat = Combat::resolve(
                array_values(array_map(fn (Boat $b) => [
                    'id' => $b->id, 'side' => $b->side, 'civ' => $b->player->civilization_id,
                    'row' => $b->row, 'col' => $b->col, 'facing' => $b->facing,
                ], $afloat)),
                fn () => app(CoinFlipper::class)->flip(),
            );

            $now = now();
            foreach ($combat['kills'] as $k) {
                Kill::create([
                    'game_id' => $game->id, 'turn_number' => $turn, 'victim_boat_id' => $k['victim'],
                    'killer_boat_id' => $k['killer'], 'civilization_id' => $k['civ'], 'kind' => $k['kind'],
                ]);
                $log[] = [
                    'type' => $k['kind'] === 'clean' ? 'kill' : 'flip_kill',
                    'killer' => $k['killer'], 'killerLabel' => $afloat[$k['killer']]->label(),
                    'victim' => $k['victim'], 'victimLabel' => $afloat[$k['victim']]->label(),
                ];
            }
            foreach ($combat['flips'] as $flip) {
                if (! $flip['effective']) {
                    // Winner's flip did nothing because the loser was already sunk by a clean kill.
                    $loser = $flip['winner'] === $flip['greek'] ? $flip['persian'] : $flip['greek'];
                    $log[] = [
                        'type' => 'flip_no_effect',
                        'killer' => $flip['winner'], 'killerLabel' => $afloat[$flip['winner']]->label(),
                        'victim' => $loser, 'victimLabel' => $afloat[$loser]->label(),
                    ];
                }
            }
            foreach ($combat['sunk'] as $id) {
                $afloat[$id]->update(['destroyed_turn' => $turn, 'fate' => 'sunk']);
                unset($afloat[$id]);
            }

            // 3. End of game: after the declared last turn, or when a side has no boats left.
            $sidesLeft = $game->boats()->whereNull('destroyed_turn')->distinct()->pluck('side')->all();
            $endReason = $game->last_turn_declared ? 'last_turn' : (count($sidesLeft) < 2 ? 'wiped_out' : null);

            $update = [
                'turn_phase' => TurnPhase::Review,
                'turn_ends_at' => null,
                'turn_log' => [
                    'killers' => $combat['killers'],
                    'sunk' => $combat['sunk'],
                    'exploded' => array_values(array_column(array_filter($log, fn ($e) => $e['type'] === 'explosion'), 'boat')),
                    'events' => $log,
                ],
            ];

            if ($endReason !== null) {
                $statue = Combat::statue(array_values(array_map(
                    fn (Boat $b) => ['side' => $b->side, 'row' => $b->row, 'col' => $b->col],
                    $afloat,
                )));
                if ($statue['winner'] !== 'tie') {
                    Civilization::where('game_id', $game->id)->where('side', $statue['winner'])
                        ->update(['statue_points' => Rules::STATUE_POINTS]);
                }
                $update += [
                    'status' => GameStatus::Finished,
                    'statue_winner' => $statue['winner'],
                    'end_reason' => $endReason,
                ];
                $update['turn_log']['statue'] = $statue;
            }

            $game->update($update);
        });
    }
}
