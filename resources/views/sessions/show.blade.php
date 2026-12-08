@extends('layouts.app', ['title' => $session->discipline->name])

@php($fmt = fn ($s) => rtrim(rtrim(number_format((float) $s, 1, ',', ''), '0'), ','))
@section('content')
<a href="{{ route('dashboard') }}" class="text-sm text-neutral-400 hover:text-neutral-200">← Hem</a>
@include('auth._status')
<div class="mt-2 flex items-end justify-between gap-3">
    <div>
        <h1 class="text-2xl font-semibold">{{ $session->discipline->name }}</h1>
        <p class="text-sm text-neutral-400">
            {{ $session->kindLabel() }} · {{ $session->started_at->locale('sv')->isoFormat('D MMM YYYY, HH:mm') }}
            · {{ $fmt($session->caliber_mm) }} mm{{ $session->location ? ' · '.$session->location : '' }}
        </p>
    </div>
    <div class="text-right">
        <div class="text-3xl font-semibold tabular-nums">{{ $session->total() }}</div>
        <div class="text-xs text-neutral-500">av {{ $session->discipline->maxScore() }}</div>
    </div>
</div>

@if($next)
    <a href="{{ route('series.edit', [$session, $next['ord']]) }}" class="mt-6 block rounded-2xl bg-yellow-400 p-4 text-center font-semibold text-neutral-950 hover:bg-yellow-300">
        Registrera {{ $next['is_practice'] ? 'provserie' : 'serie '.$next['series_in_stage'].' av '.$next['series_count'] }}
        · {{ $next['stage_name'] }}
    </a>
@else
    <div class="mt-6 rounded-2xl border border-green-800 bg-green-950 p-4 text-center text-green-200">Alla serier registrerade.</div>
@endif

@foreach(collect($plan)->groupBy('stage_ord') as $stageOrd => $steps)
    @php($first = $steps->first())
    @php($stageSum = $steps->sum(fn ($p) => optional($byOrd->get($p['ord']))->shots?->sum('score') ?? 0))
    <section class="mt-6">
        <div class="mb-2 flex items-baseline justify-between">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-neutral-400">
                {{ $first['is_practice'] ? 'Provserie' : $first['stage_name'] }}
                @if($first['time_limit_s']) <span class="font-normal normal-case text-neutral-500">· {{ $fmt($first['time_limit_s']) }} s per {{ $first['time_per_shot'] ? 'skott' : 'serie' }}</span>@endif
            </h2>
            @unless($first['is_practice'])<span class="text-sm tabular-nums text-neutral-400">{{ $stageSum }}</span>@endunless
        </div>
        <div class="divide-y divide-neutral-800 overflow-hidden rounded-2xl border border-neutral-800 bg-neutral-900">
            @foreach($steps as $p)
                @php($ser = $byOrd->get($p['ord']))
                <a href="{{ route('series.edit', [$session, $p['ord']]) }}" class="flex items-center justify-between px-4 py-3 hover:bg-neutral-800/60">
                    <span class="text-sm">{{ $p['is_practice'] ? 'Provserie' : 'Serie '.$p['series_in_stage'] }}</span>
                    @if($ser)
                        <span class="flex items-center gap-3">
                            <span class="text-xs text-neutral-500 tabular-nums">{{ $ser->shots->map(fn ($s) => $s->x_mm === null ? '0' : $s->score.($s->inner_ten ? '*' : ''))->join(' ') }}</span>
                            <span class="w-8 text-right font-semibold tabular-nums">{{ $ser->shots->sum('score') }}</span>
                        </span>
                    @else
                        <span class="text-sm text-neutral-500">–</span>
                    @endif
                </a>
            @endforeach
        </div>
    </section>
@endforeach

<details class="mt-10 text-sm">
    <summary class="cursor-pointer text-neutral-500">Ta bort session</summary>
    <form method="POST" action="{{ route('sessions.destroy', $session) }}" class="mt-3">
        @csrf @method('DELETE')
        <button class="rounded-xl border border-red-800 px-4 py-2 text-red-300 hover:bg-red-950">Ja, ta bort sessionen och alla serier</button>
    </form>
</details>
@endsection
