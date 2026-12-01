<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Tävlingar på bana (docs/beslut.md #6): ett skjutlag, upp till 30 banor, en start per skytt
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competitions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('organizer_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('discipline_id');
            $table->foreign('discipline_id')->references('id')->on('disciplines');
            $table->date('date');
            $table->string('location')->nullable();
            $table->unsignedSmallInteger('lanes');                 // antal banor, 1–30
            $table->boolean('use_classes')->default(false);        // klass (1, 2, 3, VY, VÄ, Dam) valbart
            $table->string('join_code', 8)->unique();
            $table->string('status')->default('setup');            // setup | running | finished
            $table->timestamps();
        });

        Schema::create('competition_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('competition_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('club')->nullable();
            $table->string('weapon_group', 4);                     // A | B | C | R
            $table->string('class', 8)->nullable();                // 1 | 2 | 3 | VY | VÄ | Dam
            $table->unsignedSmallInteger('lane')->nullable();
            $table->timestamps();
            $table->unique(['competition_id', 'lane']);
            $table->unique(['competition_id', 'user_id']);         // en start per skytt
        });

        Schema::create('competition_markers', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('competition_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->json('lanes');                                 // [1, 2, 3, …]
            $table->timestamps();
            $table->unique(['competition_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competition_markers');
        Schema::dropIfExists('competition_entries');
        Schema::dropIfExists('competitions');
    }
};
