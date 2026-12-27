<?php

namespace App\Http\Controllers;

use App\Models\Discipline;
use App\Models\ShootingSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SessionController extends Controller
{
    public const CALIBERS = [
        '4.5' => 'Luft 4,5 mm',
        '5.6' => '.22 lr (5,6 mm)',
        '7.65' => '.32 (7,65 mm)',
        '9.0' => '9 mm',
        '9.1' => '.38 / .357 (9,1 mm)',
        '11.5' => '.45 (11,5 mm)',
    ];

    public function create(Request $request): View
    {
        $disciplines = Discipline::visibleTo($request->user())->with('stages')
            ->orderByRaw('owner_id is not null')->orderBy('category')->orderBy('sort')->orderBy('name')->get();

        return view('sessions.create', [
            'disciplines' => $disciplines,
            'selected' => $request->query('gren'),
            'calibers' => self::CALIBERS,
            'lastCaliber' => optional($request->user()->shootingSessions()->latest('started_at')->first())->caliber_mm,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'discipline_id' => ['required', Rule::in(Discipline::visibleTo($request->user())->pluck('id')->all())],
            'kind' => ['required', Rule::in(['training', 'competition'])],
            'caliber_mm' => ['required', Rule::in(array_keys(self::CALIBERS))],
            'location' => ['nullable', 'string', 'max:255'],
        ], [
            'discipline_id.required' => 'Välj en gren.',
        ]);

        $session = $request->user()->shootingSessions()->create($data + ['started_at' => now()]);

        return redirect()->route('sessions.show', $session);
    }

    public function show(Request $request, ShootingSession $session): View
    {
        $this->authorizeOwner($request, $session);
        $session->load('discipline.stages', 'discipline.target', 'series.shots');

        $plan = $session->discipline->plan();
        $byOrd = $session->series->keyBy('ord');
        $next = collect($plan)->first(fn ($p) => ! $byOrd->has($p['ord']));

        return view('sessions.show', [
            'session' => $session,
            'plan' => $plan,
            'byOrd' => $byOrd,
            'next' => $next,
        ]);
    }

    public function destroy(Request $request, ShootingSession $session): RedirectResponse
    {
        $this->authorizeOwner($request, $session);
        $session->delete();

        return redirect()->route('dashboard')->with('status', 'Sessionen är borttagen.');
    }

    public static function authorizeOwner(Request $request, ShootingSession $session): void
    {
        abort_unless($session->user_id === $request->user()->id, 404);
    }
}
