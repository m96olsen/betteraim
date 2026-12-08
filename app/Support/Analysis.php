<?php

namespace App\Support;

use App\Models\Discipline;
use App\Models\ShootingSession;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Analys av en skytts sessioner i en gren. Allt räknas från x/y (docs/beslut.md #2).
 * Provserier räknas inte.
 */
class Analysis
{
    public static function build(User $user, Discipline $discipline, ?int $days): array
    {
        $discipline->loadMissing('stages', 'target');
        $plan = collect($discipline->plan())->keyBy('ord');

        $sessions = $user->shootingSessions()
            ->where('discipline_id', $discipline->id)
            ->when($days, fn ($q) => $q->where('started_at', '>=', now()->subDays($days)))
            ->with('series.shots')
            ->orderBy('started_at')
            ->get()
            ->each(fn (ShootingSession $s) => $s->setRelation('discipline', $discipline));

        $shots = collect();
        $perSession = [];
        foreach ($sessions as $s) {
            $sum = 0; $seriesCount = 0;
            foreach ($s->series as $ser) {
                $p = $plan->get($ser->ord);
                if (! $p || $p['is_practice']) continue;
                $seriesCount++;
                foreach ($ser->shots as $shot) {
                    $sum += $shot->score;
                    $shots->push([
                        'x' => $shot->x_mm, 'y' => $shot->y_mm, 'score' => $shot->score, 'inner' => $shot->inner_ten,
                        'stage' => $p['stage_ord'], 'stage_name' => $p['stage_name'], 'target' => $p['target_id'],
                        'session' => $s->started_at->locale('sv')->isoFormat('D MMM'),
                        'series' => $p['series_in_stage'], 'nr' => $shot->ord,
                    ]);
                }
            }
            if ($seriesCount === 0) continue;
            $perSession[] = [
                'id' => $s->id,
                'date' => $s->started_at,
                'label' => $s->started_at->locale('sv')->isoFormat('D MMM YYYY'),
                'total' => $sum,
                'series' => $seriesCount,
                'complete' => $seriesCount === $plan->where('is_practice', false)->count(),
                'avg' => round($sum / $seriesCount, 1),
                'kind' => $s->kindLabel(),
            ];
        }

        // Färgplats per moment räknas inom varje tavla (högst 3 validerade färger; fler blir grå, slot 0)
        $perTarget = [];
        $stages = $discipline->stages->where('is_practice', false)->values()->map(function ($st) use ($shots, $discipline, &$perTarget) {
            $target = $st->target_id ?? $discipline->target_id;
            $n = $perTarget[$target] = ($perTarget[$target] ?? 0) + 1;

            return ['ord' => $st->ord, 'name' => $st->name, 'target' => $target, 'slot' => $n <= 3 ? $n : 0]
                + self::stats($shots->where('stage', $st->ord));
        });
        $targets = $discipline->targets();

        $complete = collect($perSession)->where('complete', true);

        return [
            'sessions' => $perSession,
            'shots' => $shots->values(),
            'overall' => self::stats($shots),
            'stages' => $stages,
            // en träffbild per tavla som används
            'plots' => $stages->pluck('target')->unique()->values()->map(fn ($tid) => [
                'target' => $targets[$tid],
                'stages' => $stages->where('target', $tid)->values(),
                'shots' => $shots->where('target', $tid)->values(),
                'stats' => self::stats($shots->where('target', $tid)),
            ]),
            'per_series_max' => (int) $discipline->stages->where('is_practice', false)
                ->max(fn ($st) => $st->shots_per_series * (int) collect($targets[$st->target_id ?? $discipline->target_id]->rings)->max('score')),
            'best' => $complete->sortByDesc('total')->first(),
            'latest' => collect($perSession)->last(),
            // jämför bara moment som skjuts på samma tavla
            'drift' => self::drift($stages->where('target', ($stages->first() ?? [])['target'] ?? null)->values()),
        ];
    }

    /** Medelträffpunkt, spridning och poäng för en grupp skott. */
    public static function stats(Collection $shots): array
    {
        $hits = $shots->filter(fn ($s) => $s['x'] !== null)->values();
        $n = $shots->count();
        if ($hits->isEmpty()) {
            return ['n' => $n, 'hits' => 0, 'mpi' => null, 'mr' => null, 'cep' => null,
                'avg_shot' => $n ? round($shots->avg('score'), 2) : null, 'tens' => 0, 'tens_share' => 0, 'misses' => $n];
        }
        $mx = $hits->avg('x'); $my = $hits->avg('y');
        $r = $hits->map(fn ($s) => hypot($s['x'] - $mx, $s['y'] - $my))->sort()->values();
        $tens = $shots->where('score', 10)->count();

        return [
            'n' => $n,
            'hits' => $hits->count(),
            'mpi' => [round($mx, 1), round($my, 1)],
            'mr' => round($r->avg(), 1),                                   // medelradie från MTP
            'cep' => round($r[intdiv($r->count() - 1, 2)], 1),             // hälften av skotten innanför
            'avg_shot' => round($shots->avg('score'), 2),
            'tens' => $tens,
            'tens_share' => $n ? round(100 * $tens / $n) : 0,
            'misses' => $n - $hits->count(),
        ];
    }

    /** Hur medelträffpunkten flyttar sig från första till sista momentet. */
    private static function drift(Collection $stages): ?array
    {
        $withMpi = $stages->filter(fn ($s) => $s['mpi'] !== null)->values();
        if ($withMpi->count() < 2) return null;
        $a = $withMpi->first(); $b = $withMpi->last();
        $dx = $b['mpi'][0] - $a['mpi'][0]; $dy = $b['mpi'][1] - $a['mpi'][1];

        return ['from' => $a['name'], 'to' => $b['name'], 'dx' => round($dx, 1), 'dy' => round($dy, 1),
            'dist' => round(hypot($dx, $dy), 1), 'mr_from' => $a['mr'], 'mr_to' => $b['mr']];
    }

    /** "12 mm vänster, 5 mm lågt" – eller "i centrum". */
    public static function direction(?array $v, float $tol = 2.0): string
    {
        if (! $v) return '–';
        $parts = [];
        if (abs($v[0]) >= $tol) $parts[] = round(abs($v[0])).' mm '.($v[0] > 0 ? 'höger' : 'vänster');
        if (abs($v[1]) >= $tol) $parts[] = round(abs($v[1])).' mm '.($v[1] > 0 ? 'högt' : 'lågt');

        return $parts ? implode(', ', $parts) : 'i centrum';
    }
}
