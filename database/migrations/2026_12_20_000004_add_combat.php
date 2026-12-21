<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Combat and scoring (PM-0007). Boats no longer get stuck: hitting the edge or
 * the island explodes them (Jason). Points come from the kills table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('boats', function (Blueprint $table) {
            $table->dropColumn('stuck');
        });
        Schema::table('boats', function (Blueprint $table) {
            $table->unsignedSmallInteger('destroyed_turn')->nullable();
            $table->string('fate', 16)->nullable(); // exploded | sunk
        });

        Schema::table('moves', function (Blueprint $table) {
            $table->dropColumn('stuck_at_command');
        });
        Schema::table('moves', function (Blueprint $table) {
            $table->unsignedTinyInteger('exploded_at_command')->nullable();
        });

        // One row per boat that sank another this turn. A civilization scores
        // one point per enemy boat it sank, however many of its boats took part.
        Schema::create('kills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('turn_number');
            $table->foreignId('victim_boat_id')->constrained('boats')->cascadeOnDelete();
            $table->foreignId('killer_boat_id')->constrained('boats')->cascadeOnDelete();
            $table->foreignId('civilization_id')->constrained()->cascadeOnDelete(); // the killer's
            $table->string('kind', 8); // clean | coin
            $table->timestamps();

            $table->unique(['victim_boat_id', 'killer_boat_id']);
            $table->index(['game_id', 'civilization_id']);
        });

        Schema::table('civilizations', function (Blueprint $table) {
            $table->unsignedTinyInteger('statue_points')->default(0);
        });

        Schema::table('games', function (Blueprint $table) {
            $table->json('turn_log')->nullable(); // what happened in the latest resolved turn
            $table->string('statue_winner', 8)->nullable(); // greek | persian | tie
            $table->string('end_reason', 16)->nullable(); // last_turn | wiped_out
        });
    }

    public function down(): void
    {
        Schema::table('games', fn (Blueprint $table) => $table->dropColumn(['turn_log', 'statue_winner', 'end_reason']));
        Schema::table('civilizations', fn (Blueprint $table) => $table->dropColumn('statue_points'));
        Schema::dropIfExists('kills');
        Schema::table('moves', fn (Blueprint $table) => $table->dropColumn('exploded_at_command'));
        Schema::table('moves', fn (Blueprint $table) => $table->unsignedTinyInteger('stuck_at_command')->nullable());
        Schema::table('boats', fn (Blueprint $table) => $table->dropColumn(['destroyed_turn', 'fate']));
        Schema::table('boats', fn (Blueprint $table) => $table->boolean('stuck')->default(false));
    }
};
