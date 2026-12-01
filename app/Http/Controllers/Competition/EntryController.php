<?php

namespace App\Http\Controllers\Competition;

use App\Http\Controllers\Controller;
use App\Models\Competition;
use App\Models\CompetitionEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Organisatören hanterar deltagare och banor. */
class EntryController extends Controller
{
    public function store(Request $request, Competition $competition): RedirectResponse
    {
        abort_unless($competition->isOrganizer($request->user()), 404);
        $data = $this->validated($request, $competition);
        $data['lane'] ??= $competition->freeLanes()[0] ?? null;
        $competition->entries()->create($data);

        return back()->with('status', "{$data['name']} är tillagd".($data['lane'] ? " på bana {$data['lane']}." : ' (ingen ledig bana).'));
    }

    public function update(Request $request, Competition $competition, CompetitionEntry $entry): RedirectResponse
    {
        abort_unless($competition->isOrganizer($request->user()) && $entry->competition_id === $competition->id, 404);
        $entry->update($this->validated($request, $competition, $entry));

        return back()->with('status', "{$entry->name} är uppdaterad.");
    }

    public function destroy(Request $request, Competition $competition, CompetitionEntry $entry): RedirectResponse
    {
        abort_unless($competition->isOrganizer($request->user()) && $entry->competition_id === $competition->id, 404);
        $entry->delete();

        return back()->with('status', "{$entry->name} är borttagen.");
    }

    /** Ger deltagare utan bana nästa lediga bana, i anmälningsordning. */
    public function assignLanes(Request $request, Competition $competition): RedirectResponse
    {
        abort_unless($competition->isOrganizer($request->user()), 404);
        $free = $competition->freeLanes();
        $n = 0;
        foreach ($competition->entries()->whereNull('lane')->orderBy('created_at')->get() as $e) {
            if (! $free) break;
            $e->update(['lane' => array_shift($free)]);
            $n++;
        }

        return back()->with('status', $n ? "$n deltagare fick bana." : 'Inga deltagare utan bana (eller inga lediga banor).');
    }

    private function validated(Request $request, Competition $competition, ?CompetitionEntry $entry = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'club' => ['nullable', 'string', 'max:120'],
            'weapon_group' => ['required', Rule::in(config('betteraim.weapon_groups'))],
            'class' => ['nullable', Rule::in(config('betteraim.classes'))],
            'lane' => ['nullable', 'integer', 'min:1', 'max:'.$competition->lanes,
                Rule::unique('competition_entries', 'lane')->where('competition_id', $competition->id)->ignore($entry?->id)],
        ], [
            'name.required' => 'Fyll i namn.',
            'weapon_group.required' => 'Välj vapengrupp.',
            'lane.unique' => 'Banan är redan upptagen.',
        ]);
        if (! $competition->use_classes) $data['class'] = null;

        return $data;
    }
}
