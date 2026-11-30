@extends('layouts.app', ['title' => 'Analys'])

@section('content')
<a href="{{ route('dashboard') }}" class="text-sm text-neutral-400 hover:text-neutral-200">← Hem</a>
<h1 class="mb-2 mt-2 text-2xl font-semibold">Analysera resultat</h1>
<p class="mb-6 text-sm text-neutral-400">Resultatutveckling, samlad träffbild och jämförelse mellan moment kommer här. Dina sessioner hittills:</p>
@forelse($sessions as $s)
    <div class="mb-2">@include('sessions._card', ['s' => $s])</div>
@empty
    <div class="rounded-2xl border border-dashed border-neutral-800 p-6 text-center text-sm text-neutral-500">Inga sessioner att analysera än.</div>
@endforelse
@endsection
