<?php

namespace App\Http\Controllers;

use App\Models\ShootingSession;
use App\Support\Scoring;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class SeriesController extends Controller
{
    public function edit(Request $request, ShootingSession $session, int $ord): View
    {
        SessionController::authorizeOwner($request, $session);
        $session->load('discipline.stages', 'discipline.target', 'series.shots');

        $plan = collect($session->discipline->plan());
        $step = $plan->firstWhere('ord', $ord);
        abort_unless($step, 404);

        $series = $session->series->firstWhere('ord', $ord);
        $image = $series?->image;

        return view('series.edit', [
            'image' => $image ? [
                'url' => route('series.image', [$session, $ord]),
                'transform' => $image->transform,
                'expires' => $image->expires_at->locale('sv')->isoFormat('D MMM'),
            ] : null,
            'imageExpired' => $series && ! $image && $series->confirmed_at && $series->created_at->lt(now()->subDays(\App\Models\SeriesImage::DAYS)),
            'session' => $session,
            'step' => $step,
            'total' => $plan->count(),
            'series' => $series,
            'shots' => $series ? $series->shots->map(fn ($s) => ['x' => $s->x_mm, 'y' => $s->y_mm])->values() : collect(),
            'target' => \App\Models\Target::findOrFail($step['target_id']),
        ]);
    }

    public function image(Request $request, ShootingSession $session, int $ord): StreamedResponse
    {
        SessionController::authorizeOwner($request, $session);
        $series = $session->series()->where('ord', $ord)->firstOrFail();
        $image = $series->image;
        abort_unless($image && Storage::disk('local')->exists($image->storage_path), 404);

        return Storage::disk('local')->response($image->storage_path, null, [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function update(Request $request, ShootingSession $session, int $ord): RedirectResponse
    {
        SessionController::authorizeOwner($request, $session);
        $session->load('discipline.stages', 'discipline.target');

        $plan = collect($session->discipline->plan());
        $step = $plan->firstWhere('ord', $ord);
        abort_unless($step, 404);

        $data = $request->validate([
            'shots' => ['required', 'json'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'max:4096'],
            'transform' => ['nullable', 'required_with:image', 'json'],
        ]);
        $shots = collect(json_decode($data['shots'], true))->take($step['shots'])->values();
        $target = \App\Models\Target::findOrFail($step['target_id']);

        DB::transaction(function () use ($request, $session, $ord, $step, $data, $shots, $target) {
            $series = $session->series()->updateOrCreate(
                ['ord' => $ord],
                [
                    'stage_ord' => $step['stage_ord'],
                    'time_limit_s' => $step['time_limit_s'],
                    'notes' => $data['notes'] ?? null,
                    'confirmed_at' => now(),
                ]
            );
            $series->shots()->delete();
            foreach ($shots as $i => $s) {
                $x = isset($s['x']) && is_numeric($s['x']) ? round((float) $s['x'], 2) : null;
                $y = isset($s['y']) && is_numeric($s['y']) ? round((float) $s['y'], 2) : null;
                $r = Scoring::score($target, $session->caliber_mm, $x, $y);
                $src = in_array($s['src'] ?? null, ['auto', 'manual', 'auto_corrected'], true) ? $s['src'] : 'manual';
                $series->shots()->create([
                    'ord' => $i + 1, 'x_mm' => $x, 'y_mm' => $y,
                    'score' => $r['score'], 'inner_ten' => $r['inner_ten'], 'source' => $src,
                    'confidence' => isset($s['conf']) && is_numeric($s['conf']) ? (float) $s['conf'] : null,
                ]);
            }

            // Uppriktat foto av tavlan (docs/beslut.md #2): ersätter tidigare foto, sparas 30 dagar
            if ($request->hasFile('image')) {
                $t = json_decode($data['transform'], true);
                $transform = [
                    'size' => (int) ($t['size'] ?? 1000),
                    'px_per_mm' => (float) ($t['px_per_mm'] ?? 0),
                    'cx' => (float) ($t['cx'] ?? 500),
                    'cy' => (float) ($t['cy'] ?? 500),
                ];
                foreach ($series->images()->get() as $old) {
                    Storage::disk('local')->delete($old->storage_path);
                    $old->delete();
                }
                $path = $request->file('image')->storeAs("series-images/{$session->id}", "{$ord}-".now()->format('YmdHis').'.jpg', 'local');
                $series->images()->create([
                    'storage_path' => $path,
                    'transform' => $transform,
                    'expires_at' => now()->addDays(\App\Models\SeriesImage::DAYS),
                ]);
            }
        });

        $next = $plan->firstWhere('ord', $ord + 1);
        if ($request->input('then') === 'next' && $next) {
            return redirect()->route('series.edit', [$session, $next['ord']]);
        }

        return redirect()->route('sessions.show', $session);
    }
}
