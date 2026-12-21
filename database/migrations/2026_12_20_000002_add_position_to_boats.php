<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('boats', function (Blueprint $table) {
            // Intersection coordinates 0-16; row 0 is north (Persian side).
            $table->unsignedTinyInteger('row')->nullable()->after('number');
            $table->unsignedTinyInteger('col')->nullable()->after('row');
            $table->string('facing', 8)->nullable()->after('col');
        });
    }

    public function down(): void
    {
        Schema::table('boats', function (Blueprint $table) {
            $table->dropColumn(['row', 'col', 'facing']);
        });
    }
};
