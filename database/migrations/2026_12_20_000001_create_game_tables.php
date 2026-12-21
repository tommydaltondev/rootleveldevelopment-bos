<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('games', function (Blueprint $table) {
            $table->id();
            $table->string('code', 8)->unique();
            $table->string('teacher_token_hash', 64);
            $table->string('mode', 16);
            $table->string('status', 16)->index();
            $table->unsignedSmallInteger('turn_seconds');
            $table->unsignedTinyInteger('boats_per_player');
            $table->timestamps();
        });

        Schema::create('civilizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->string('name', 64);
            $table->string('normalized_name', 64);
            $table->string('side', 16)->nullable();
            $table->timestamps();

            $table->unique(['game_id', 'normalized_name']);
        });

        Schema::create('players', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('civilization_id')->constrained()->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->string('typed_name', 64);
            $table->timestamps();
        });

        Schema::create('boats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('player_id')->constrained()->cascadeOnDelete();
            $table->string('side', 16);
            $table->unsignedTinyInteger('number');
            $table->timestamps();

            $table->unique(['game_id', 'side', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('boats');
        Schema::dropIfExists('players');
        Schema::dropIfExists('civilizations');
        Schema::dropIfExists('games');
    }
};
