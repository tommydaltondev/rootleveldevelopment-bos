<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->unsignedSmallInteger('turn_number')->default(0);
            $table->string('turn_phase', 16)->nullable(); // entry | review
            $table->timestamp('turn_ends_at')->nullable();
            $table->boolean('last_turn_declared')->default(false);
        });

        Schema::table('boats', function (Blueprint $table) {
            $table->boolean('stuck')->default(false);
        });

        // A short, single-use code the teacher gives a student who lost their page.
        Schema::table('players', function (Blueprint $table) {
            $table->string('rejoin_code_hash', 64)->nullable()->index();
            $table->timestamp('rejoin_expires_at')->nullable();
        });

        // One row per boat per turn: what was entered and what happened.
        Schema::create('moves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('boat_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('turn_number');
            $table->char('command_1', 1)->nullable(); // as entered; null = left blank
            $table->char('command_2', 1)->nullable();
            $table->boolean('resolved')->default(false);
            $table->unsignedTinyInteger('from_row')->nullable();
            $table->unsignedTinyInteger('from_col')->nullable();
            $table->string('from_facing', 8)->nullable();
            $table->unsignedTinyInteger('to_row')->nullable();
            $table->unsignedTinyInteger('to_col')->nullable();
            $table->string('to_facing', 8)->nullable();
            $table->unsignedTinyInteger('stuck_at_command')->nullable();
            $table->timestamps();

            $table->unique(['boat_id', 'turn_number']);
            $table->index(['game_id', 'turn_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moves');
        Schema::table('players', fn (Blueprint $table) => $table->dropColumn(['rejoin_code_hash', 'rejoin_expires_at']));
        Schema::table('boats', fn (Blueprint $table) => $table->dropColumn('stuck'));
        Schema::table('games', fn (Blueprint $table) => $table->dropColumn(['turn_number', 'turn_phase', 'turn_ends_at', 'last_turn_declared']));
    }
};
