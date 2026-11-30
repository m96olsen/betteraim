<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Grenkatalog: grenar är data, inte kod (docs/beslut.md #3)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('targets', function (Blueprint $table) {
            $table->string('id')->primary();                 // t.ex. issf_25m_precision
            $table->string('name');
            $table->json('rings');                           // [{"score":10,"diameter_mm":50}, ...]
            $table->decimal('inner_ten_diameter_mm', 6, 2)->nullable();
            $table->text('notes')->nullable();
        });

        Schema::create('disciplines', function (Blueprint $table) {
            $table->string('id')->primary();                 // t.ex. standardpistol
            $table->string('name');
            $table->string('category');                      // sport | nationell
            $table->string('target_id');
            $table->foreign('target_id')->references('id')->on('targets');
            $table->decimal('distance_m', 6, 2);
            $table->text('description')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
        });

        Schema::create('discipline_stages', function (Blueprint $table) {
            $table->id();
            $table->string('discipline_id');
            $table->foreign('discipline_id')->references('id')->on('disciplines')->cascadeOnDelete();
            $table->unsignedSmallInteger('ord');
            $table->string('name');
            $table->unsignedSmallInteger('series_count');
            $table->unsignedSmallInteger('shots_per_series');
            $table->decimal('time_limit_s', 7, 2)->nullable(); // null = ingen tidsgräns
            $table->unique(['discipline_id', 'ord']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discipline_stages');
        Schema::dropIfExists('disciplines');
        Schema::dropIfExists('targets');
    }
};
