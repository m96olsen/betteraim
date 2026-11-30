<?php

namespace App\Http\Controllers;

use App\Models\Discipline;
use App\Support\Analysis;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalysisController extends Controller
{
    public const PERIODS = ['30' => '30 dagar', '90' => '90 dagar', '365' => '1 år', 'alla' => 'Allt'];

    public function index(Request $request): View
    {
        $user = $request->user();

        // grenar där skytten har sessioner, flest först
        $counts = $user->shootingSessions()->selectRaw('discipline_id, count(*) as n')
            ->groupBy('discipline_id')->orderByDesc('n')->pluck('n', 'discipline_id');
        $disciplines = Discipline::whereIn('id', $counts->keys())->get()->sortByDesc(fn ($d) => $counts[$d->id])->values();

        if ($disciplines->isEmpty()) {
            return view('analysis.index', ['empty' => true]);
        }

        $discipline = $disciplines->firstWhere('id', $request->query('gren')) ?? $disciplines->first();
        $period = array_key_exists($request->query('period', ''), self::PERIODS) ? $request->query('period') : 'alla';
        $data = Analysis::build($user, $discipline, $period === 'alla' ? null : (int) $period);

        return view('analysis.index', [
            'empty' => false,
            'disciplines' => $disciplines,
            'discipline' => $discipline,
            'period' => $period,
            'periods' => self::PERIODS,
            'a' => $data,
        ]);
    }
}
