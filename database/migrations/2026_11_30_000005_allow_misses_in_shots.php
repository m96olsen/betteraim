<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Bom (skott utanför tavlan / ej träff) saknar koordinater
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shots', function (Blueprint $table) {
            $table->decimal('x_mm', 7, 2)->nullable()->change();
            $table->decimal('y_mm', 7, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('shots', function (Blueprint $table) {
            $table->decimal('x_mm', 7, 2)->nullable(false)->change();
            $table->decimal('y_mm', 7, 2)->nullable(false)->change();
        });
    }
};
