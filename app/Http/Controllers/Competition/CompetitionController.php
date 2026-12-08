<?php

namespace App\Http\Controllers\Competition;

use App\Http\Controllers\Controller;
use App\Models\Competition;
use App\Models\CompetitionMarker;
use App\Models\Discipline;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CompetitionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('competitions.index', [
            'organized' => Competition::where('organizer_id', $user->id)->with('discipline')->withCount('entries')->latest('date')->get(),
            'joined' => Competition::where(fn ($w) => $w
                    ->whereHas('entries', fn ($q) => $q->where('user_id', $user->id))
                    ->orWhereHas('markers', fn ($q) => $q->where('user_id', $user->id)))
                ->where('organizer_id', '!=', $user->id)->with('discipline')->latest('date')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('competitions.create', [
            'disciplines' => Discipline::visibleTo($request->user())->with('stages')
                ->orderByRaw('owner_id is not null')->orderBy('category')->orderBy('sort')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $competition = Competition::create($data + [
            'organizer_id' => $request->user()->id,
            'join_code' => Competition::newJoinCode(),
        ]);

        return redirect()->route('competitions.show', $competition)->with('status', 'Tävlingen är skapad. Lägg till deltagare och markörer.');
    }

    public function show(Request $request, Competition $competition): View
    {
        $competition->load('discipline.stages', 'entries.user', 'markers.user', 'organizer');
        $user = $request->user();

        if (! $competition->isOrganizer($user)) {
            $entry = $competition->entries->firstWhere('user_id', $user->id);
            $marker = $competition->markers->firstWhere('user_id', $user->id);
            abort_unless($entry || $marker, 404);

            return view('competitions.participant', compact('competition', 'entry', 'marker'));
        }

        $covered = $competition->markers->flatMap(fn ($m) => $m->lanes)->unique()->all();
        $usedLanes = $competition->entries->pluck('lane')->filter()->all();
        $uncovered = array_values(array_diff($usedLanes, $covered));

        // kandidater till markör: organisatören + deltagare med konto som inte redan är markörer
        $markerUserIds = $competition->markers->pluck('user_id')->all();
        $candidates = collect([$competition->organizer])
            ->merge($competition->entries->pluck('user')->filter())
            ->unique('id')->reject(fn ($u) => in_array($u->id, $markerUserIds, true))->values();

        return view('competitions.manage', [
            'competition' => $competition,
            'freeLanes' => $competition->freeLanes(),
            'uncovered' => $uncovered,
            'candidates' => $candidates,
            'groups' => config('betteraim.weapon_groups'),
            'classes' => config('betteraim.classes'),
        ]);
    }

    public function update(Request $request, Competition $competition): RedirectResponse
    {
        abort_unless($competition->isOrganizer($request->user()), 404);
        $data = $this->validated($request, $competition);
        $maxLane = (int) $competition->entries()->max('lane');
        if ($data['lanes'] < $maxLane) {
            return back()->withErrors(['lanes' => "Bana $maxLane används – minska inte under det."])->withInput();
        }
        $competition->update($data);

        return back()->with('status', 'Inställningarna är sparade.');
    }

    public function destroy(Request $request, Competition $competition): RedirectResponse
    {
        abort_unless($competition->isOrganizer($request->user()), 404);
        $competition->delete();

        return redirect()->route('competitions.index')->with('status', 'Tävlingen är borttagen.');
    }

    private function validated(Request $request, ?Competition $competition = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'discipline_id' => [$competition ? 'sometimes' : 'required', Rule::in(Discipline::visibleTo($request->user())->pluck('id')->all())],
            'date' => ['required', 'date'],
            'location' => ['nullable', 'string', 'max:120'],
            'lanes' => ['required', 'integer', 'min:1', 'max:'.config('betteraim.max_lanes')],
        ], [
            'name.required' => 'Ge tävlingen ett namn.',
            'date.required' => 'Ange datum.',
            'lanes.max' => 'Högst :max banor.',
        ]);
        $data['use_classes'] = $request->boolean('use_classes');

        return $data;
    }
}
