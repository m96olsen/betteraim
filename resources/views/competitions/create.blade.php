@extends('layouts.app', ['title' => 'Skapa tävling'])

@section('content')
<a href="{{ route('competitions.index') }}" class="text-sm text-neutral-400 hover:text-neutral-200">← Tävlingar</a>
<h1 class="mb-6 mt-2 text-2xl font-semibold">Skapa tävling</h1>
<form method="POST" action="{{ route('competitions.store') }}" class="space-y-4">
    @csrf
    @include('competitions._settings', ['c' => null])
    <p class="text-xs text-neutral-500">Ett skjutlag. Varje deltagare får en bana och skjuter grenens alla serier.</p>
    <button class="w-full rounded-xl bg-yellow-400 px-4 py-3 font-semibold text-neutral-950 hover:bg-yellow-300">Skapa</button>
</form>
@endsection
