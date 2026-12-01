<?php

namespace App\Http\Controllers\Competition;

use App\Http\Controllers\Controller;
use App\Models\Competition;
use App\Models\CompetitionMarker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Organisatören utser markörer och fördelar banor mellan dem. */
class MarkerController extends Controller
{
    public function store(Request $request, Competition $competition): RedirectResponse
    {
        abort_unless($competition->isOrganizer($request->user()), 404);
        $request->validate(['user_id' => ['required', 'integer']], ['user_id.required' => 'Välj vem som ska markera.']);
        $userId = (int) $request->input('user_id');
        $allowed = $userId === $competition->organizer_id || $competition->entries()->where('user_id', $userId)->exists();
        abort_unless($allowed, 422);

        $lanes = $this->lanes($request, $competition);
        if (is_string($lanes)) return back()->withErrors(['marker_lanes' => $lanes])->withInput();

        $competition->markers()->updateOrCreate(['user_id' => $userId], ['lanes' => $lanes]);

        return back()->with('status', 'Markören är tillagd för bana '.CompetitionMarker::formatLanes($lanes).'.');
    }

    public function update(Request $request, Competition $competition, CompetitionMarker $marker): RedirectResponse
    {
        abort_unless($competition->isOrganizer($request->user()) && $marker->competition_id === $competition->id, 404);
        $lanes = $this->lanes($request, $competition, $marker);
        if (is_string($lanes)) return back()->withErrors(["marker_lanes_{$marker->id}" => $lanes]);
        $marker->update(['lanes' => $lanes]);

        return back()->with('status', 'Banorna är uppdaterade.');
    }

    public function destroy(Request $request, Competition $competition, CompetitionMarker $marker): RedirectResponse
    {
        abort_unless($competition->isOrganizer($request->user()) && $marker->competition_id === $competition->id, 404);
        $marker->delete();

        return back()->with('status', 'Markören är borttagen.');
    }

    /** @return array<int>|string banor, eller ett felmeddelande */
    private function lanes(Request $request, Competition $competition, ?CompetitionMarker $self = null): array|string
    {
        $lanes = CompetitionMarker::parseLanes((string) $request->input('lanes', ''), $competition->lanes);
        if ($lanes === null) return "Skriv banor som t.ex. 1-10, 12 (mellan 1 och {$competition->lanes}).";

        $taken = $competition->markers()->when($self, fn ($q) => $q->where('id', '!=', $self->id))->get()
            ->flatMap(fn ($m) => $m->lanes)->all();
        $overlap = array_values(array_intersect($lanes, $taken));
        if ($overlap) return 'Bana '.CompetitionMarker::formatLanes($overlap).' har redan en markör.';

        return $lanes;
    }
}
