<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Grenkatalog. Körs vid varje publicering och är idempotent (upsert).
 * VERIFIERA mått och tider mot SvSF:s regelverk.
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $rings = [];
        for ($score = 10; $score >= 1; $score--) {
            $rings[] = ['score' => $score, 'diameter_mm' => (11 - $score) * 50];
        }

        DB::table('targets')->upsert([
            [
                'id' => 'issf_25m_precision',
                'name' => 'ISSF 25 m precisionstavla',
                'rings' => json_encode($rings),
                'inner_ten_diameter_mm' => 25,
                'notes' => 'Verifiera mått',
            ],
        ], ['id'], ['name', 'rings', 'inner_ten_diameter_mm', 'notes']);

        DB::table('disciplines')->upsert([
            [
                'id' => 'standardpistol',
                'name' => 'Standardpistol',
                'category' => 'sport',
                'target_id' => 'issf_25m_precision',
                'distance_m' => 25,
                'description' => '4 serier à 5 skott på vardera 150 s, 20 s och 10 s',
                'active' => true,
                'sort' => 10,
            ],
        ], ['id'], ['name', 'category', 'target_id', 'distance_m', 'description', 'active', 'sort']);

        DB::table('discipline_stages')->upsert([
            ['discipline_id' => 'standardpistol', 'ord' => 1, 'name' => '150 s', 'series_count' => 4, 'shots_per_series' => 5, 'time_limit_s' => 150],
            ['discipline_id' => 'standardpistol', 'ord' => 2, 'name' => '20 s',  'series_count' => 4, 'shots_per_series' => 5, 'time_limit_s' => 20],
            ['discipline_id' => 'standardpistol', 'ord' => 3, 'name' => '10 s',  'series_count' => 4, 'shots_per_series' => 5, 'time_limit_s' => 10],
        ], ['discipline_id', 'ord'], ['name', 'series_count', 'shots_per_series', 'time_limit_s']);
    }
}
