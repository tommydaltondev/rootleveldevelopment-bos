<?php

namespace App\Games\Salamis\Models;

use App\Games\Salamis\Enums\Side;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Civilization extends Model
{
    protected $fillable = ['game_id', 'name', 'normalized_name', 'side', 'statue_points'];

    protected function casts(): array
    {
        return ['side' => Side::class, 'statue_points' => 'integer'];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function players(): HasMany
    {
        return $this->hasMany(Player::class)->orderBy('id');
    }

    public function kills(): HasMany
    {
        return $this->hasMany(Kill::class);
    }

    /** One point per enemy boat this civilization sank, plus statue points (game end only). */
    public function killPoints(): int
    {
        return $this->kills()->distinct()->count('victim_boat_id');
    }
}
