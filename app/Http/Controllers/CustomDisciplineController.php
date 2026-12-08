<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\Discipline;
use App\Models\ShootingSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Egna tävlingsformer: byggs moment för moment av standardgrenarnas serier. */
class CustomDisciplineController extends Controller
{
    public function index(Request $request): View
    {
        return view('disciplines.index', [
            'own' => Discipline::where('owner_id', $request->user()->id)->where('active', true)->with('stages')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        // Mallar: varje moment i standardgrenarna (inte provserier – det kryssar man i själv)
        $templates = Discipline::whereNull('owner_id')->where('active', true)->with('stages', 'target')
            ->orderBy('category')->orderBy('sort')->get()
            ->flatMap(fn (Discipline $d) => $d->stages->where('is_practice', false)->map(fn ($s) => [
                'key' => $d->id.':'.$s->ord,
                'label' => $d->name.' · '.$s->name,
                'shots' => $s->shots_per_series,
            ]))->values();

        return view('disciplines.create', ['templates' => $templates]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'rows' => ['required', 'array', 'min:1', 'max:20'],
            'rows.*.template' => ['required', 'string', 'max:80'],
            'rows.*.count' => ['required', 'integer', 'min:1', 'max:20'],
            'rows.*.practice' => ['nullable'],
        ], [
            'name.required' => 'Ge tävlingsformen ett namn.',
            'rows.required' => 'Lägg till minst ett moment.',
        ]);

        $rows = collect($data['rows'])->map(fn ($r) => [
            'template' => $r['template'], 'count' => (int) $r['count'], 'practice' => ! empty($r['practice']),
        ])->all();
        $d = Discipline::createCustom($request->user(), $data['name'], $rows);

        return redirect()->route('disciplines.index')->with('status', "{$d->name} är skapad. Den finns nu bland grenarna när du startar en session eller tävling.");
    }

    public function destroy(Request $request, Discipline $discipline): RedirectResponse
    {
        abort_unless($discipline->owner_id === $request->user()->id, 404);

        $used = ShootingSession::where('discipline_id', $discipline->id)->exists()
            || Competition::where('discipline_id', $discipline->id)->exists();
        if ($used) {
            // används av sessioner/tävlingar: göm den, men behåll så att resultaten finns kvar
            $discipline->forceFill(['active' => false])->save();
        } else {
            $discipline->delete();
        }

        return back()->with('status', "{$discipline->name} är borttagen.".($used ? ' Tidigare resultat finns kvar.' : ''));
    }
}
