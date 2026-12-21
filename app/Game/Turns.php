<?php

namespace App\Game;

use App\Enums\GameStatus;
use App\Enums\Side;
use App\Enums\TurnPhase;
use App\Models\Boat;
use App\Models\Game;
use App\Models\Move;
use App\Models\Player;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The turn cycle (Jason): every student enters two commands per boat at the
 * same time; one timer ends entry for both sides (the teacher may end it
 * early, which works exactly like the timer running out); any blank becomes 0;
 * then all boats move. Kills and scoring come later (PM-0007).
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
        if ($game->status === GameStatus::Playing && $game->turn_phase === TurnPhase::Entry) {
            return 'This turn is still running.';
        }
        $unplaced = $game->boats()->where(fn ($q) => $q->whereNull('row')->orWhereNull('col')->orWhereNull('facing'))->count();
        if ($unplaced > 0) {
            return "{$unplaced} boat(s) still need to be placed.";
        }

        return null;
    }

    public static function begin(Game $game): void
    {
        DB::transaction(function () use ($game) {
            $game = Game::whereKey($game->id)->lockForUpdate()->firstOrFail();
            if ($problem = self::beginProblem($game)) {
                throw ValidationException::withMessages(['turn' => $problem]);
            }

            $turn = $game->turn_number + 1;
            $game->update([
                'status' => GameStatus::Playing,
                'turn_number' => $turn,
                'turn_phase' => TurnPhase::Entry,
                'turn_ends_at' => now()->addSeconds($game->turn_seconds),
            ]);

            $now = now();
            Move::insert($game->boats()->pluck('id')->map(fn (int $id) => [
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
        if ($boat->stuck) {
            throw ValidationException::withMessages(['commands' => "{$boat->label()} is stuck and cannot move."]);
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
        if ($game->status === GameStatus::Lobby) {
            throw ValidationException::withMessages(['turn' => 'Start the game first.']);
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

            $moves = Move::with('boat')->where('game_id', $game->id)
                ->where('turn_number', $game->turn_number)->where('resolved', false)->get();

            // Both sides' commands are applied before anything else happens;
            // only end positions matter, so the order here does not change the result.
            foreach ($moves as $move) {
                $boat = $move->boat;
                $commands = [Command::normalize($move->command_1), Command::normalize($move->command_2)];
                $result = Movement::apply($boat->row, $boat->col, $boat->facing, $commands, $boat->stuck);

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
                    'stuck_at_command' => $result['stuckAtCommand'],
                ]);
                $boat->update([
                    'row' => $result['row'],
                    'col' => $result['col'],
                    'facing' => $result['facing'],
                    'stuck' => $result['stuck'],
                ]);
            }

            $game->update(['turn_phase' => TurnPhase::Review, 'turn_ends_at' => null]);
        });
    }
}
