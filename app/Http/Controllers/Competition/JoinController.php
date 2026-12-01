<?php

namespace App\Http\Controllers\Competition;

use App\Http\Controllers\Controller;
use App\Models\Competition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Befintliga användare ansluter till en tävling med kod eller länk. */
class JoinController extends Controller
{
    public function form(): View
    {
        return view('competitions.join-code');
    }

    public function lookup(Request $request): RedirectResponse
    {
        $code = Str::upper(preg_replace('/\s+/', '', (string) $request->input('code')));

        return Competition::where('join_code', $code)->exists()
            ? redirect()->route('competitions.join', $code)
            : back()->withErrors(['code' => 'Ingen tävling med den koden.'])->withInput();
    }

    public function show(Request $request, string $code): View|RedirectResponse
    {
        $competition = Competition::where('join_code', Str::upper($code))->with('discipline', 'organizer')->firstOrFail();
        if ($competition->entries()->where('user_id', $request->user()->id)->exists()) {
            return redirect()->route('competitions.show', $competition)->with('status', 'Du är redan anmäld.');
        }

        return view('competitions.join', [
            'competition' => $competition,
            'user' => $request->user(),
            'groups' => config('betteraim.weapon_groups'),
            'classes' => config('betteraim.classes'),
        ]);
    }

    public function store(Request $request, string $code): RedirectResponse
    {
        $competition = Competition::where('join_code', Str::upper($code))->firstOrFail();
        $user = $request->user();
        if ($competition->entries()->where('user_id', $user->id)->exists()) {
            return redirect()->route('competitions.show', $competition);   // en start per skytt
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'club' => ['nullable', 'string', 'max:120'],
            'weapon_group' => ['required', Rule::in(config('betteraim.weapon_groups'))],
            'class' => ['nullable', Rule::in(config('betteraim.classes'))],
        ], ['weapon_group.required' => 'Välj vapengrupp.']);
        if (! $competition->use_classes) $data['class'] = null;

        $lane = $competition->freeLanes()[0] ?? null;
        $competition->entries()->create($data + ['user_id' => $user->id, 'lane' => $lane]);

        return redirect()->route('competitions.show', $competition)
            ->with('status', $lane ? "Du är anmäld och har fått bana $lane." : 'Du är anmäld. Organisatören tilldelar bana.');
    }
}
