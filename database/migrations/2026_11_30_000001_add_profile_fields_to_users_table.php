<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('club')->nullable()->after('email');
            // Nivå för betalning (docs/beslut.md #5): free | premium
            $table->string('tier')->default('free')->after('club');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['club', 'tier']);
        });
    }
};
