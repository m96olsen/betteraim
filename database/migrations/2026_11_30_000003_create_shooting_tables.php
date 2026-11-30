<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Skottkoordinater är sanningen, bilder är tillfälliga (docs/beslut.md #2)
return new class extends Migration
{
    public function up(): void
    {
        // "shooting_sessions" – tabellen "sessions" används av Laravel för inloggning
        Schema::create('shooting_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('discipline_id');
            $table->foreign('discipline_id')->references('id')->on('disciplines');
            $table->string('kind');                          // training | competition
            $table->timestamp('started_at')->useCurrent();
            $table->string('location')->nullable();
            $table->decimal('caliber_mm', 5, 2);             // t.ex. 5.6 (.22), 9.0
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'started_at']);
        });

        Schema::create('series', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('shooting_session_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('ord');
            $table->unsignedSmallInteger('stage_ord')->nullable();
            $table->decimal('time_limit_s', 7, 2)->nullable();
            $table->text('notes')->nullable();               // skyttens känsla, t.ex. "ryckte"
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
            $table->unique(['shooting_session_id', 'ord']);
        });

        Schema::create('shots', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('series_id')->constrained('series')->cascadeOnDelete();
            $table->unsignedSmallInteger('ord');
            $table->decimal('x_mm', 7, 2);                   // från centrum, + höger
            $table->decimal('y_mm', 7, 2);                   // från centrum, + upp
            $table->unsignedSmallInteger('score')->nullable(); // härlett, kan räknas om
            $table->boolean('inner_ten')->default(false);
            $table->string('source')->default('manual');     // manual | auto | auto_corrected
            $table->float('confidence')->nullable();
            $table->decimal('t_s', 7, 2)->nullable();
            $table->unique(['series_id', 'ord']);
        });

        Schema::create('series_images', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('series_id')->constrained('series')->cascadeOnDelete();
            $table->string('storage_path');
            $table->timestamp('expires_at');
            $table->boolean('share_for_training')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('series_images');
        Schema::dropIfExists('shots');
        Schema::dropIfExists('series');
        Schema::dropIfExists('shooting_sessions');
    }
};
