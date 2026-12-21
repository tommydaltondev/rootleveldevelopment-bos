<?php

namespace App\Games\Salamis\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One boat sinking an enemy boat, by a clean kill or a coin flip. */
class Kill extends Model
{
    protected $fillable = ['game_id', 'turn_number', 'victim_boat_id', 'killer_boat_id', 'civilization_id', 'kind'];

    public function victim(): BelongsTo
    {
        return $this->belongsTo(Boat::class, 'victim_boat_id');
    }

    public function killer(): BelongsTo
    {
        return $this->belongsTo(Boat::class, 'killer_boat_id');
    }
}
