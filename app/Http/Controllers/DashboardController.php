<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $recent = $request->user()->shootingSessions()
            ->with('discipline.stages', 'discipline.target', 'series.shots')
            ->latest('started_at')->limit(5)->get();

        return view('dashboard', [
            'user' => $request->user(),
            'recent' => $recent,
        ]);
    }
}
