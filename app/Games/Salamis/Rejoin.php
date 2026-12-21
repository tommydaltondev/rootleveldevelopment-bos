<?php

namespace App\Games\Salamis;

use App\Games\Salamis\Models\Game;
use App\Games\Salamis\Models\Player;
use App\Support\AccessCodes;
use Illuminate\Validation\ValidationException;

/**
 * A student who lost their page gets back in with a short code from the
 * teacher. The code works once and expires; using it replaces the seat's
 * private link, so the old link (if still open somewhere) stops working.
 */
final class Rejoin
{
    public const CODE_LENGTH = 6;
    public const VALID_MINUTES = 10;

    /** @return string the code to show the teacher (only its hash is stored) */
    public static function issue(Player $player): string
    {
        $code = AccessCodes::short(self::CODE_LENGTH);

        $player->update([
            'rejoin_code_hash' => Game::hashToken($player->game_id.':'.$code),
            'rejoin_expires_at' => now()->addMinutes(self::VALID_MINUTES),
        ]);

        return $code;
    }

    /** @return string the seat's new private token */
    public static function redeem(Game $game, string $code): string
    {
        $code = strtoupper(preg_replace('/\s+/', '', $code));
        $player = Player::where('game_id', $game->id)
            ->where('rejoin_code_hash', Game::hashToken($game->id.':'.$code))
            ->where('rejoin_expires_at', '>', now())
            ->first();

        if ($player === null) {
            throw ValidationException::withMessages([
                'rejoin_code' => 'That rejoin code is not valid. Ask your teacher for a new one.',
            ]);
        }

        $token = Game::newToken();
        $player->update([
            'token_hash' => Game::hashToken($token),
            'rejoin_code_hash' => null,
            'rejoin_expires_at' => null,
        ]);

        return $token;
    }
}
