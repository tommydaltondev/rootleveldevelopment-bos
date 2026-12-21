<?php

namespace App\Games\Salamis;

use App\Games\Salamis\Enums\GameMode;
use App\Games\Salamis\Enums\GameStatus;
use App\Games\Salamis\Enums\Side;
use App\Games\Salamis\Models\Boat;
use App\Games\Salamis\Models\Civilization;
use App\Games\Salamis\Models\Game;
use App\Games\Salamis\Models\Player;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Lobby actions: creating a game, students joining, the teacher grouping
 * civilizations and assigning sides, and starting the game.
 */
final class Lobby
{
    /** @return array{0: Game, 1: string} the game and the teacher's raw token */
    public static function create(GameMode $mode, int $turnSeconds, int $boatsPerPlayer): array
    {
        $token = Game::newToken();
        $game = Game::create([
            'code' => Game::generateCode(),
            'teacher_token_hash' => Game::hashToken($token),
            'mode' => $mode,
            'status' => GameStatus::Lobby,
            'turn_seconds' => $turnSeconds,
            'boats_per_player' => $boatsPerPlayer,
        ]);

        return [$game, $token];
    }

    /** @return array{0: Player, 1: string} the player and their raw seat token */
    public static function join(Game $game, string $typedName): array
    {
        $clean = CivilizationName::clean($typedName);
        $normalized = CivilizationName::normalize($typedName);

        return DB::transaction(function () use ($game, $clean, $normalized) {
            $game = Game::whereKey($game->id)->lockForUpdate()->firstOrFail();
            self::ensureLobby($game, 'civilization_name');

            if ($game->players()->count() >= Rules::MAX_PLAYERS) {
                throw ValidationException::withMessages([
                    'civilization_name' => 'This game is full ('.Rules::MAX_PLAYERS.' students).',
                ]);
            }

            $civ = Civilization::firstOrCreate(
                ['game_id' => $game->id, 'normalized_name' => $normalized],
                ['name' => $clean],
            );

            $token = Game::newToken();
            $player = Player::create([
                'game_id' => $game->id,
                'civilization_id' => $civ->id,
                'token_hash' => Game::hashToken($token),
                'typed_name' => $clean,
            ]);

            return [$player, $token];
        });
    }

    /**
     * Fix a civilization name. If the new name matches another civilization
     * (ignoring capitalization and spaces), the two are merged; the other
     * civilization's side is kept.
     */
    public static function renameCivilization(Civilization $civ, string $newName): Civilization
    {
        $clean = CivilizationName::clean($newName);
        $normalized = CivilizationName::normalize($newName);

        return DB::transaction(function () use ($civ, $clean, $normalized) {
            self::ensureLobby($civ->game, 'name');

            $target = Civilization::where('game_id', $civ->game_id)
                ->where('normalized_name', $normalized)
                ->whereKeyNot($civ->id)
                ->first();

            if ($target === null) {
                $civ->update(['name' => $clean, 'normalized_name' => $normalized]);

                return $civ;
            }

            Player::where('civilization_id', $civ->id)->update(['civilization_id' => $target->id]);
            $civ->delete();

            return $target;
        });
    }

    public static function assignSide(Civilization $civ, ?Side $side): void
    {
        self::ensureLobby($civ->game, 'side');
        $civ->update(['side' => $side]);
    }

    public static function removePlayer(Player $player): void
    {
        DB::transaction(function () use ($player) {
            self::ensureLobby($player->game, 'player');
            $civ = $player->civilization;
            $player->delete();
            if ($civ->players()->doesntExist()) {
                $civ->delete();
            }
        });
    }

    /** @return list<string> problems preventing the game from starting */
    public static function problems(Game $game): array
    {
        $civs = $game->civilizations()->withCount('players')->get();

        if ($civs->isEmpty()) {
            return ['No students have joined yet.'];
        }

        return SetupValidator::problems(
            $game->mode,
            $civs->map(fn (Civilization $c) => [
                'name' => $c->name,
                'side' => $c->side,
                'students' => $c->players_count,
            ])->all(),
            $game->boats_per_player,
        );
    }

    /** Validate the setup, allocate boat IDs, and move the game to placement. */
    public static function start(Game $game): void
    {
        DB::transaction(function () use ($game) {
            $game = Game::whereKey($game->id)->lockForUpdate()->firstOrFail();
            self::ensureLobby($game, 'start');

            $problems = self::problems($game);
            if ($problems !== []) {
                throw ValidationException::withMessages(['start' => $problems]);
            }

            foreach (Side::cases() as $side) {
                // Allocation order: civilizations in creation order, then players in join order.
                $playerIds = Player::query()
                    ->join('civilizations', 'civilizations.id', '=', 'players.civilization_id')
                    ->where('players.game_id', $game->id)
                    ->where('civilizations.side', $side->value)
                    ->orderBy('civilizations.id')
                    ->orderBy('players.id')
                    ->pluck('players.id')
                    ->all();

                foreach (BoatAllocator::allocate($playerIds, $game->boats_per_player) as $playerId => $numbers) {
                    foreach ($numbers as $number) {
                        Boat::create([
                            'game_id' => $game->id,
                            'player_id' => $playerId,
                            'side' => $side,
                            'number' => $number,
                        ]);
                    }
                }
            }

            $game->update(['status' => GameStatus::Placement]);
        });
    }

    private static function ensureLobby(Game $game, string $field): void
    {
        if ($game->status !== GameStatus::Lobby) {
            throw ValidationException::withMessages([
                $field => 'This game has already started; the lobby is closed.',
            ]);
        }
    }
}
