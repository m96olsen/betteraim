@extends('layouts.app', ['title' => 'Egna tävlingsformer'])

@php($fmt = fn ($s) => rtrim(rtrim(number_format((float) $s, 1, ',', ''), '0'), ','))
@section('content')
<a href="{{ route('dashboard') }}" class="text-sm text-neutral-400 hover:text-neutral-200">← Hem</a>
@include('auth._status')
<h1 class="mt-2 text-2xl font-semibold">Egna tävlingsformer</h1>
<p class="mb-5 mt-1 text-sm text-neutral-400">Sätt ihop en egen form av serier från standardgrenarna, t.ex. en klubbserie med både standardpistol och snabbskjutning.</p>

<a href="{{ route('disciplines.create') }}" class="block rounded-2xl bg-yellow-400 p-4 text-center font-semibold text-neutral-950 hover:bg-yellow-300">Skapa tävlingsform</a>

<div class="mt-6 space-y-3">
    @forelse($own as $d)
        <div class="rounded-2xl border border-neutral-800 bg-neutral-900 p-4">
            <div class="flex items-baseline justify-between gap-3">
                <div class="font-semibold">{{ $d->name }}</div>
                <div class="text-sm text-neutral-400">{{ $d->totalShots() }} skott · max {{ $d->maxScore() }}</div>
            </div>
            <ol class="mt-2 space-y-1 text-sm text-neutral-300">
                @foreach($d->stages as $s)
                    <li class="flex justify-between gap-3">
                        <span>{{ $s->series_count }} × {{ $s->name }}{{ $s->is_practice ? ' (prov)' : '' }}</span>
                        <span class="text-neutral-500">{{ $s->shots_per_series }} skott</span>
                    </li>
                @endforeach
            </ol>
            <div class="mt-3 flex items-center justify-between">
                <a href="{{ route('sessions.create', ['gren' => $d->id]) }}" class="rounded-xl border border-neutral-700 px-3 py-2 text-sm font-semibold">Starta session</a>
                <form method="POST" action="{{ route('disciplines.destroy', $d) }}">
                    @csrf @method('DELETE')
                    <button class="text-sm text-neutral-500 hover:text-red-300">Ta bort</button>
                </form>
            </div>
        </div>
    @empty
        <p class="text-sm text-neutral-500">Du har inga egna tävlingsformer än.</p>
    @endforelse
</div>
@endsection
