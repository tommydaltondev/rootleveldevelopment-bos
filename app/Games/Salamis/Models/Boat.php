<?php

namespace App\Games\Salamis\Models;

use App\Games\Salamis\Enums\Facing;
use App\Games\Salamis\Enums\Side;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Boat extends Model
{
    protected $fillable = ['game_id', 'player_id', 'side', 'number', 'row', 'col', 'facing', 'destroyed_turn', 'fate'];

    protected function casts(): array
    {
        return [
            'side' => Side::class,
            'number' => 'integer',
            'row' => 'integer',
            'col' => 'integer',
            'facing' => Facing::class,
            'destroyed_turn' => 'integer',
        ];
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

    public function isAfloat(): bool
    {
        return $this->destroyed_turn === null;
    }

    public function isPlaced(): bool
    {
        return $this->row !== null && $this->col !== null && $this->facing !== null;
    }

    /** Board data for this boat. */
    public function toBoard(): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label(),
            'side' => $this->side->value,
            'row' => $this->row,
            'col' => $this->col,
            'facing' => $this->facing?->value,
            'fate' => $this->fate, // null while afloat; exploded | sunk
        ];
    }
}
