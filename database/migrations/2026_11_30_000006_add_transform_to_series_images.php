<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('series_images', function (Blueprint $table) {
            // Koppling mm -> bildpunkt i den uppriktade bilden: {"size","px_per_mm","cx","cy"}
            $table->json('transform')->nullable()->after('storage_path');
        });
    }

    public function down(): void
    {
        Schema::table('series_images', function (Blueprint $table) {
            $table->dropColumn('transform');
        });
    }
};
