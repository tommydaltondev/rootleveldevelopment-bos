<?php

namespace App\Models;

use App\Enums\GameMode;
use App\Enums\GameStatus;
use App\Enums\TurnPhase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Game extends Model
{
    /** Unambiguous characters for spoken/typed game codes (no 0/O, 1/I/L). */
    private const CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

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
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
        } while (self::where('code', $code)->exists());

        return $code;
    }

    public static function newToken(): string
    {
        return Str::random(40);
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public function teacherTokenMatches(?string $token): bool
    {
        return $token !== null && hash_equals($this->teacher_token_hash, self::hashToken($token));
    }
}
