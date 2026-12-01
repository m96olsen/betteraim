@extends('layouts.app', ['title' => $competition->name])

@section('content')
<a href="{{ route('competitions.index') }}" class="text-sm text-neutral-400 hover:text-neutral-200">← Tävlingar</a>
@include('auth._status')
<h1 class="mt-2 text-2xl font-semibold">{{ $competition->name }}</h1>
<p class="text-sm text-neutral-400">
    {{ $competition->discipline->name }} · {{ $competition->date->locale('sv')->isoFormat('dddd D MMMM YYYY') }}{{ $competition->location ? ' · '.$competition->location : '' }}
    · arrangör {{ $competition->organizer->name }}
</p>

@if($entry)
    <div class="mt-6 rounded-2xl border border-neutral-800 bg-neutral-900 p-5">
        <div class="text-xs text-neutral-400">Din start</div>
        <div class="mt-1 flex items-end justify-between">
            <div>
                <div class="text-lg font-semibold">{{ $entry->name }}</div>
                <div class="text-sm text-neutral-400">{{ $entry->classLabel() }}{{ $entry->club ? ' · '.$entry->club : '' }}</div>
            </div>
            <div class="text-right">
                <div class="text-xs text-neutral-400">Bana</div>
                <div class="text-4xl font-semibold tabular-nums text-yellow-400">{{ $entry->lane ?? '–' }}</div>
            </div>
        </div>
        @unless($entry->lane)<p class="mt-2 text-xs text-neutral-500">Arrangören tilldelar bana.</p>@endunless
    </div>
@endif

@if($marker)
    <div class="mt-4 rounded-2xl border border-yellow-400/60 bg-neutral-900 p-5">
        <div class="text-xs text-neutral-400">Du är markör</div>
        <div class="mt-1 text-lg font-semibold">Bana {{ \App\Models\CompetitionMarker::formatLanes($marker->lanes) }}</div>
        <p class="mt-2 text-sm text-neutral-400">När tävlingen startar markerar du dina banor här: bana för bana, med kameran.</p>
        <button disabled class="mt-3 w-full rounded-xl bg-yellow-400/20 px-4 py-3 font-semibold text-yellow-300/70">Börja markera (kommer i nästa steg)</button>
    </div>
@endif
@endsection
