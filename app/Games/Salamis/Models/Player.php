<?php

namespace App\Games\Salamis\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A student seat. No personal information is stored: only the civilization
 * name the student typed. Students reach their seat through a private link
 * containing a random token (only its hash is stored).
 */
class Player extends Model
{
    protected $fillable = ['game_id', 'civilization_id', 'token_hash', 'typed_name', 'rejoin_code_hash', 'rejoin_expires_at'];

    protected $hidden = ['token_hash', 'rejoin_code_hash'];

    protected function casts(): array
    {
        return ['rejoin_expires_at' => 'datetime'];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function civilization(): BelongsTo
    {
        return $this->belongsTo(Civilization::class);
    }

    public function boats(): HasMany
    {
        return $this->hasMany(Boat::class)->orderBy('number');
    }

    public static function findByToken(string $token): ?self
    {
        return self::where('token_hash', Game::hashToken($token))->first();
    }
}
