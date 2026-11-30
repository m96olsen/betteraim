<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalysisController extends Controller
{
    public function index(Request $request): View
    {
        $sessions = $request->user()->shootingSessions()
            ->with('discipline.stages', 'discipline.target', 'series.shots')
            ->latest('started_at')->get();

        return view('analysis.index', ['sessions' => $sessions]);
    }
}
