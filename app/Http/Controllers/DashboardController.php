<?php

namespace App\Http\Controllers;

use App\Models\Discipline;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $disciplines = Discipline::query()
            ->where('active', true)
            ->with('stages')
            ->orderBy('category')
            ->orderBy('sort')
            ->get()
            ->groupBy('category');

        return view('dashboard', [
            'user' => $request->user(),
            'disciplines' => $disciplines,
        ]);
    }
}
