<?php

namespace App\Models;

use App\Enums\Side;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Boat extends Model
{
    protected $fillable = ['game_id', 'player_id', 'side', 'number'];

    protected function casts(): array
    {
        return ['side' => Side::class, 'number' => 'integer'];
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    /** Faction-number ID shown everywhere, e.g. "G3" or "P24". */
    public function label(): string
    {
        return $this->side->prefix().$this->number;
    }
}
