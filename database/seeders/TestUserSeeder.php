<?php

namespace Database\Seeders;

use App\Models\Discipline;
use App\Models\User;
use App\Support\Scoring;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Testanvändare "Christoffer" (inloggning test / test) med en full mil-snabb-session.
 * Skotten kommer från träffdetekteringens testbilder (tools/detection/testbilder/facit.json):
 * provserie = referens1.jpg, serie 1–10 = test01–test10, serie 11–12 = test01–test02 igen.
 * Skapar sessionen bara om användaren saknar sessioner (rör inte det man testat själv).
 */
class TestUserSeeder extends Seeder
{
    private const NOTE = 'Testsession genererad från testbilderna';

    /** Uppriktade foton (database/seeders/testdata) per serie, i planens ordning */
    private const IMAGES = [
        'referens1.jpg',
        'test01.jpg', 'test02.jpg', 'test03.jpg', 'test04.jpg',
        'test05.jpg', 'test06.jpg', 'test07.jpg', 'test08.jpg',
        'test09.jpg', 'test10.jpg', 'test01.jpg', 'test02.jpg',
    ];

    /** x/y i mm per serie, i planens ordning */
    private const SERIES = [
            // Provserie: referens1.jpg (riktig bild)
            [[-15.0, 53.6], [22.0, 28.3], [-43.5, 11.0], [11.8, 5.2], [-50.9, 3.5]],
            // test01.jpg
            [[35.4, 56.9], [0.8, -11.9], [71.8, 27.3], [-8.5, 18.5], [-8.2, -21.1]],
            // test02.jpg
            [[-37.2, -25.2], [-17.7, -33.7], [-20.1, -50.3], [-20.1, 38.6], [4.3, -82.2]],
            // test03.jpg
            [[21.2, -69.3], [-13.9, -20.0], [33.4, -20.4], [13.8, -31.3], [-17.5, -40.9]],
            // test04.jpg
            [[5.7, -54.9], [4.8, 4.4], [-38.4, 47.5], [35.3, 61.4], [-45.5, 7.7]],
            // test05.jpg
            [[-6.5, 14.4], [-23.6, -13.2], [28.8, 56.5], [4.6, 46.9], [16.5, 1.8]],
            // test06.jpg
            [[6.0, 85.5], [-84.4, 59.5], [10.4, 20.2], [10.4, -38.8], [-0.5, 43.2]],
            // test07.jpg
            [[9.5, -22.8], [52.3, -2.1], [16.5, 2.4], [32.0, 13.6], [19.8, -46.7]],
            // test08.jpg
            [[6.1, -0.6], [-29.1, -5.2], [1.9, 15.2], [52.6, 9.6], [-41.6, 4.6]],
            // test09.jpg
            [[-4.8, 58.6], [0.2, 13.2], [36.4, 72.5], [25.6, 21.2], [44.6, 6.0]],
            // test10.jpg
            [[-34.1, 17.7], [16.4, 20.6], [-59.8, 47.0], [-37.3, 65.7], [-30.8, 115.4]],
            // test01.jpg
            [[35.4, 56.9], [0.8, -11.9], [71.8, 27.3], [-8.5, 18.5], [-8.2, -21.1]],
            // test02.jpg
            [[-37.2, -25.2], [-17.7, -33.7], [-20.1, -50.3], [-20.1, 38.6], [4.3, -82.2]],
    ];

    public function run(): void
    {
        $user = User::firstOrNew(['email' => 'test']);
        if (! $user->exists) {
            $user->forceFill([
                'name' => 'Christoffer',
                'password' => 'test',
                'email_verified_at' => now(),
            ])->save();
        }

        $this->extraSessions($user);

        // Exempel på egen tävlingsform: GPSSK:s tisdagsserie (standardpistol + snabbskjutning)
        if (! Discipline::where('owner_id', $user->id)->where('name', 'GPSSK tisdagsserie')->exists()) {
            Discipline::createCustom($user, 'GPSSK tisdagsserie', [
                ['template' => 'standardpistol:1', 'count' => 2],
                ['template' => 'standardpistol:2', 'count' => 2],
                ['template' => 'standardpistol:3', 'count' => 2],
                ['template' => 'snabbskjutning_duell:1', 'count' => 3],
            ]);
        }

        if ($user->shootingSessions()->where('notes', self::NOTE)->exists()) {
            $this->attachImages($user);

            return;
        }

        $discipline = Discipline::with('stages', 'target')->findOrFail('mil_snabb');
        $plan = $discipline->plan();

        DB::transaction(function () use ($user, $discipline, $plan) {
            $session = $user->shootingSessions()->create([
                'discipline_id' => $discipline->id,
                'kind' => 'training',
                'caliber_mm' => 5.6,
                'location' => 'GPSSK',
                'started_at' => now()->subDay()->setTime(18, 30),
                'notes' => self::NOTE,
            ]);

            foreach ($plan as $i => $step) {
                $series = $session->series()->create([
                    'ord' => $step['ord'],
                    'stage_ord' => $step['stage_ord'],
                    'time_limit_s' => $step['time_limit_s'],
                    'confirmed_at' => now(),
                ]);
                foreach (self::SERIES[$i] ?? [] as $k => [$x, $y]) {
                    $r = Scoring::score($discipline->target, 5.6, $x, $y);
                    $series->shots()->create([
                        'ord' => $k + 1, 'x_mm' => $x, 'y_mm' => $y,
                        'score' => $r['score'], 'inner_ten' => $r['inner_ten'], 'source' => 'auto',
                    ]);
                }
            }
        });

        $this->attachImages($user);
    }

    /**
     * 8 extra sessioner över ~60 dagar (database/seeders/testdata/sessions.json):
     * stigande resultat, sämre på kortare tider. Skapas en gång var (känns igen på anteckningen).
     */
    private function extraSessions(User $user): void
    {
        $dir = database_path('seeders/testdata');
        $data = json_decode(File::get("$dir/sessions.json"), true);
        $discipline = Discipline::with('stages', 'target')->findOrFail('mil_snabb');
        $plan = $discipline->plan();

        foreach ($data['sessions'] as $k => $def) {
            $note = sprintf('Testsession %d av %d', $k + 1, count($data['sessions']));
            if (! $user->shootingSessions()->where('notes', $note)->exists()) {
                DB::transaction(function () use ($user, $discipline, $plan, $def, $data, $note) {
                    $session = $user->shootingSessions()->create([
                        'discipline_id' => $discipline->id,
                        'kind' => $def['kind'],
                        'caliber_mm' => 5.6,
                        'location' => $def['location'],
                        'started_at' => now()->subDays($def['days_ago'])->setTime(18, 30),
                        'notes' => $note,
                    ]);
                    foreach ($plan as $i => $step) {
                        $series = $session->series()->create([
                            'ord' => $step['ord'], 'stage_ord' => $step['stage_ord'],
                            'time_limit_s' => $step['time_limit_s'], 'confirmed_at' => $session->started_at,
                        ]);
                        foreach ($data['shots'][$def['images'][$i]] ?? [] as $n => [$x, $y]) {
                            $r = Scoring::score($discipline->target, 5.6, $x, $y);
                            $series->shots()->create([
                                'ord' => $n + 1, 'x_mm' => $x, 'y_mm' => $y,
                                'score' => $r['score'], 'inner_ten' => $r['inner_ten'], 'source' => 'auto',
                            ]);
                        }
                    }
                });
            }
            $session = $user->shootingSessions()->where('notes', $note)->first();
            $this->attachTo($session, $def['images']);
        }
    }

    /** Lägger till foton på testsessionens serier som saknar foto. */
    private function attachImages(User $user): void
    {
        foreach ($user->shootingSessions()->where('notes', self::NOTE)->get() as $session) {
            $this->attachTo($session, self::IMAGES);
        }
    }

    /** Foton bara så länge de inte gått ut (30 dagar efter sessionen), som i verkligheten. */
    private function attachTo(\App\Models\ShootingSession $session, array $images): void
    {
        $dir = database_path('seeders/testdata');
        $transform = json_decode(File::get("$dir/transform.json"), true);
        $expires = $session->started_at->copy()->addDays(\App\Models\SeriesImage::DAYS);
        if ($expires->isPast()) {
            return;
        }
        foreach ([$session] as $session) {
            foreach ($session->series()->get() as $series) {
                if ($series->image()->exists()) {
                    continue;
                }
                $file = $images[$series->ord - 1] ?? null;
                if (! $file || ! File::exists("$dir/$file")) {
                    continue;
                }
                $path = "series-images/{$session->id}/{$series->ord}.jpg";
                Storage::disk('local')->put($path, File::get("$dir/$file"));
                $series->image()->create([
                    'storage_path' => $path,
                    'transform' => $transform,
                    'expires_at' => $expires,
                ]);
            }
        }
    }
}
