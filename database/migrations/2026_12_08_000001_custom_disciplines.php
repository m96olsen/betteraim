<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Egna tävlingsformer (docs/beslut.md #3, tillägg): en gren kan ägas av en användare,
// och varje moment kan ha egen tavla (t.ex. standardpistol + snabbskjutning i samma form).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('disciplines', function (Blueprint $table) {
            $table->foreignId('owner_id')->nullable()->after('id')->constrained('users')->cascadeOnDelete();
        });
        Schema::table('discipline_stages', function (Blueprint $table) {
            $table->string('target_id')->nullable()->after('discipline_id');   // null = grenens tavla
            $table->foreign('target_id')->references('id')->on('targets');
            $table->boolean('time_per_shot')->default(false)->after('time_limit_s'); // duell: tid per skott
        });
    }

    public function down(): void
    {
        Schema::table('discipline_stages', function (Blueprint $table) {
            $table->dropForeign(['target_id']);
            $table->dropColumn(['target_id', 'time_per_shot']);
        });
        Schema::table('disciplines', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_id');
        });
    }
};
