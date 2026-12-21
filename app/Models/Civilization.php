<?php

namespace App\Models;

use App\Enums\Side;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Civilization extends Model
{
    protected $fillable = ['game_id', 'name', 'normalized_name', 'side'];

    protected function casts(): array
    {
        return ['side' => Side::class];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function players(): HasMany
    {
        return $this->hasMany(Player::class)->orderBy('id');
    }
}
