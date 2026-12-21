<?php

namespace App\Games\Salamis\Models;

use App\Games\Salamis\Enums\Facing;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Move extends Model
{
    protected $fillable = [
        'game_id', 'boat_id', 'turn_number', 'command_1', 'command_2', 'resolved',
        'from_row', 'from_col', 'from_facing', 'to_row', 'to_col', 'to_facing', 'exploded_at_command',
    ];

    protected function casts(): array
    {
        return [
            'turn_number' => 'integer',
            'resolved' => 'boolean',
            'from_facing' => Facing::class,
            'to_facing' => Facing::class,
        ];
    }

    public function boat(): BelongsTo
    {
        return $this->belongsTo(Boat::class);
    }
}
