<?php

namespace App\Games\Salamis\Models;

use App\Games\Salamis\Enums\GameMode;
use App\Games\Salamis\Enums\GameStatus;
use App\Games\Salamis\Enums\TurnPhase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Support\AccessCodes;

class Game extends Model
{
    /** Unambiguous characters for spoken/typed game codes (no 0/O, 1/I/L). */
    protected $fillable = [
        'code', 'teacher_token_hash', 'mode', 'status', 'turn_seconds', 'boats_per_player',
        'turn_number', 'turn_phase', 'turn_ends_at', 'last_turn_declared', 'turn_log', 'statue_winner', 'end_reason',
    ];

    protected $hidden = ['teacher_token_hash'];

    protected function casts(): array
    {
        return [
            'mode' => GameMode::class,
            'status' => GameStatus::class,
            'turn_seconds' => 'integer',
            'boats_per_player' => 'integer',
            'turn_number' => 'integer',
            'turn_phase' => TurnPhase::class,
            'turn_ends_at' => 'datetime',
            'last_turn_declared' => 'boolean',
            'turn_log' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function civilizations(): HasMany
    {
        return $this->hasMany(Civilization::class)->orderBy('id');
    }

    public function players(): HasMany
    {
        return $this->hasMany(Player::class)->orderBy('id');
    }

    public function boats(): HasMany
    {
        return $this->hasMany(Boat::class);
    }

    public function moves(): HasMany
    {
        return $this->hasMany(Move::class);
    }

    public static function generateCode(): string
    {
        do {
            $code = AccessCodes::short(6);
        } while (self::where('code', $code)->exists());

        return $code;
    }

    public static function newToken(): string
    {
        return AccessCodes::token();
    }

    public static function hashToken(string $token): string
    {
        return AccessCodes::hash($token);
    }

    public function teacherTokenMatches(?string $token): bool
    {
        return $token !== null && hash_equals($this->teacher_token_hash, self::hashToken($token));
    }
}
