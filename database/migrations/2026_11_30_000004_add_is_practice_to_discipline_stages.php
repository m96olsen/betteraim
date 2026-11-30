<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('discipline_stages', function (Blueprint $table) {
            // Provserie: skjuts men räknas inte i resultatet
            $table->boolean('is_practice')->default(false)->after('time_limit_s');
        });
    }

    public function down(): void
    {
        Schema::table('discipline_stages', function (Blueprint $table) {
            $table->dropColumn('is_practice');
        });
    }
};
