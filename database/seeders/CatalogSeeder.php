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

        // Duelltavla = ISSF 25 m snabbpistoltavla (bekräftat av Henrik). Ringar 5–10.
        $rapid = [];
        foreach ([10 => 100, 9 => 180, 8 => 260, 7 => 340, 6 => 420, 5 => 500] as $score => $d) {
            $rapid[] = ['score' => $score, 'diameter_mm' => $d];
        }

        // ISSF 10 m luftpistoltavla: tian Ø11,5 mm, +16 mm per ring, inner-tia Ø5 mm. VERIFIERA mått.
        $air = [];
        for ($score = 10; $score >= 1; $score--) {
            $air[] = ['score' => $score, 'diameter_mm' => 11.5 + (10 - $score) * 16];
        }

        DB::table('targets')->upsert([
            [
                'id' => 'issf_10m_air_pistol',
                'name' => 'ISSF 10 m luftpistoltavla',
                'rings' => json_encode($air),
                'inner_ten_diameter_mm' => 5,
                'notes' => 'Svart spegel 7–10 (Ø59,5 mm). Verifiera mått',
            ],
            [
                'id' => 'issf_25m_rapid',
                'name' => 'Duelltavla (ISSF 25 m snabbpistol)',
                'rings' => json_encode($rapid),
                'inner_ten_diameter_mm' => 50,
                'notes' => 'Verifiera mått',
            ],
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
            [
                'id' => 'snabbskjutning_duell',
                'name' => 'Snabbskjutning / Duell',
                'category' => 'sport',
                'target_id' => 'issf_25m_rapid',
                'distance_m' => 25,
                'description' => '6 serier à 5 skott, tavlan visas 3 s per skott',
                'active' => true,
                'sort' => 20,
            ],
            [
                'id' => 'luftpistol_10m',
                'name' => 'Luftpistol 10 m',
                'category' => 'sport',
                'target_id' => 'issf_10m_air_pistol',
                'distance_m' => 10,
                'description' => 'Provskott + 6 serier à 10 skott (60 skott), 75 min',
                'active' => true,
                'sort' => 30,
            ],
            [
                'id' => 'mil_snabb',
                'name' => 'Militär snabbmatch',
                'category' => 'nationell',
                'target_id' => 'issf_25m_rapid',
                'distance_m' => 25,
                'description' => 'Helmatch: provserie + 3 omgångar à 4 serier om 5 skott på 10, 8 och 6 s',
                'active' => true,
                'sort' => 10,
            ],
        ], ['id'], ['name', 'category', 'target_id', 'distance_m', 'description', 'active', 'sort']);

        DB::table('discipline_stages')->upsert([
            ['discipline_id' => 'standardpistol', 'ord' => 1, 'name' => '150 s', 'series_count' => 4, 'shots_per_series' => 5, 'time_limit_s' => 150, 'is_practice' => false],
            ['discipline_id' => 'standardpistol', 'ord' => 2, 'name' => '20 s',  'series_count' => 4, 'shots_per_series' => 5, 'time_limit_s' => 20,  'is_practice' => false],
            ['discipline_id' => 'standardpistol', 'ord' => 3, 'name' => '10 s',  'series_count' => 4, 'shots_per_series' => 5, 'time_limit_s' => 10,  'is_practice' => false],

            // Snabbskjutning / Duell: 5 skott per serie, 3 s per skott (antal serier: VERIFIERA)
            ['discipline_id' => 'snabbskjutning_duell', 'ord' => 1, 'name' => '5×3 s', 'series_count' => 6, 'shots_per_series' => 5, 'time_limit_s' => 3, 'is_practice' => false],

            // Luftpistol 10 m: provserie + 6×10, ingen tid per serie (75 min för hela matchen)
            ['discipline_id' => 'luftpistol_10m', 'ord' => 0, 'name' => 'Provserie', 'series_count' => 1, 'shots_per_series' => 10, 'time_limit_s' => null, 'is_practice' => true],
            ['discipline_id' => 'luftpistol_10m', 'ord' => 1, 'name' => '10 skott', 'series_count' => 6, 'shots_per_series' => 10, 'time_limit_s' => null, 'is_practice' => false],

            // Mil-snabb helmatch (uppgifter från Henrik, 2026-11-30)
            ['discipline_id' => 'mil_snabb', 'ord' => 0, 'name' => 'Provserie', 'series_count' => 1, 'shots_per_series' => 5, 'time_limit_s' => 10, 'is_practice' => true],
            ['discipline_id' => 'mil_snabb', 'ord' => 1, 'name' => '10 s',      'series_count' => 4, 'shots_per_series' => 5, 'time_limit_s' => 10, 'is_practice' => false],
            ['discipline_id' => 'mil_snabb', 'ord' => 2, 'name' => '8 s',       'series_count' => 4, 'shots_per_series' => 5, 'time_limit_s' => 8,  'is_practice' => false],
            ['discipline_id' => 'mil_snabb', 'ord' => 3, 'name' => '6 s',       'series_count' => 4, 'shots_per_series' => 5, 'time_limit_s' => 6,  'is_practice' => false],
        ], ['discipline_id', 'ord'], ['name', 'series_count', 'shots_per_series', 'time_limit_s', 'is_practice']);

        DB::table('discipline_stages')->where('discipline_id', 'snabbskjutning_duell')->update(['time_per_shot' => true]);
    }
}
