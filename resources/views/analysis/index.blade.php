@extends('layouts.app', ['title' => 'Analys'])

@section('content')
<style>
    /* Diagramfärger: validerade (dataviz-skillens validator) mot kortytan #171717, alla par */
    .viz { --surface: #171717; --grid: #2a2a2a; --ink-2: #a3a3a3; --ring: #3f3f46;
           --series-1: #338ced; --series-2: #e76624; --series-3: #00a888; --series-0: #9ca3af; }
</style>

<a href="{{ route('dashboard') }}" class="text-sm text-neutral-400 hover:text-neutral-200">← Hem</a>
<h1 class="mb-4 mt-2 text-2xl font-semibold">Analysera resultat</h1>

@if($empty)
    <div class="rounded-2xl border border-dashed border-neutral-800 p-6 text-center text-sm text-neutral-500">
        Inga sessioner att analysera än. <a href="{{ route('sessions.create') }}" class="text-yellow-400 underline">Starta en session</a>.
    </div>
@else
@php
    $fmt = fn ($v, $d = 1) => $v === null ? '–' : rtrim(rtrim(number_format((float) $v, $d, ',', ''), '0'), ',');
    $o = $a['overall'];
    $sess = $a['sessions'];
    $perSeriesMax = $a['per_series_max'];
@endphp

{{-- Filter: en rad ovanför diagrammen --}}
<form method="GET" class="viz mb-5 flex gap-2" id="filters">
    <select name="gren" class="min-w-0 flex-1 rounded-xl border border-neutral-700 bg-neutral-900 px-3 py-2 text-sm" onchange="this.form.submit()">
        @foreach($disciplines as $d)
            <option value="{{ $d->id }}" @selected($d->id === $discipline->id)>{{ $d->name }}</option>
        @endforeach
    </select>
    <select name="period" class="rounded-xl border border-neutral-700 bg-neutral-900 px-3 py-2 text-sm" onchange="this.form.submit()">
        @foreach($periods as $k => $label)
            <option value="{{ $k }}" @selected($k === $period)>{{ $label }}</option>
        @endforeach
    </select>
    <noscript><button class="rounded-xl border border-neutral-700 px-3 text-sm">Visa</button></noscript>
</form>

@if(empty($sess))
    <div class="rounded-2xl border border-dashed border-neutral-800 p-6 text-center text-sm text-neutral-500">Inga sessioner i vald period.</div>
@else

{{-- Nyckeltal --}}
<div class="grid grid-cols-2 gap-2">
    <div class="rounded-2xl border border-neutral-800 bg-neutral-900 p-4">
        <div class="text-xs text-neutral-400">Senaste</div>
        <div class="text-2xl font-semibold tabular-nums">{{ $a['latest']['total'] }}</div>
        <div class="text-xs text-neutral-500">{{ $a['latest']['label'] }}{{ $a['latest']['complete'] ? '' : ' · ofullständig' }}</div>
    </div>
    <div class="rounded-2xl border border-neutral-800 bg-neutral-900 p-4">
        <div class="text-xs text-neutral-400">Personbästa</div>
        <div class="text-2xl font-semibold tabular-nums">{{ $a['best']['total'] ?? '–' }}</div>
        <div class="text-xs text-neutral-500">{{ $a['best']['label'] ?? 'ingen hel match än' }}</div>
    </div>
    <div class="rounded-2xl border border-neutral-800 bg-neutral-900 p-4">
        <div class="text-xs text-neutral-400">Snitt per skott</div>
        <div class="text-2xl font-semibold tabular-nums">{{ $fmt($o['avg_shot'], 2) }}</div>
        <div class="text-xs text-neutral-500">{{ $o['n'] }} skott · {{ $o['tens_share'] }} % tior</div>
    </div>
    <div class="rounded-2xl border border-neutral-800 bg-neutral-900 p-4">
        <div class="text-xs text-neutral-400">Spridning</div>
        <div class="text-2xl font-semibold tabular-nums">{{ $fmt($o['mr']) }} <span class="text-sm font-normal text-neutral-400">mm</span></div>
        <div class="text-xs text-neutral-500">medelavstånd från medelträffpunkten</div>
    </div>
</div>

{{-- Resultatutveckling --}}
<section class="viz mt-8">
    <h2 class="mb-1 text-sm font-semibold uppercase tracking-wide text-neutral-400">Resultatutveckling</h2>
    @if(count($sess) < 2)
        <div class="rounded-2xl border border-neutral-800 bg-neutral-900 p-4 text-sm text-neutral-400">
            En session hittills ({{ $sess[0]['label'] }}: {{ $sess[0]['total'] }} poäng, snitt {{ $fmt($sess[0]['avg']) }} per serie). Kurvan visas från två sessioner.
        </div>
    @else
        @php
            $W = 640; $H = 220; $pl = 40; $pr = 16; $pt = 14; $pb = 30;
            $vals = array_column($sess, 'avg');
            $lo = max(0, floor(min($vals)) - 1); $hi = min($perSeriesMax, ceil(max($vals)) + 1);
            if ($hi - $lo < 4) { $hi = min($perSeriesMax, $lo + 4); $lo = $hi - 4; }
            $n = count($sess);
            $px = fn ($i) => $pl + ($n === 1 ? 0 : $i * ($W - $pl - $pr) / ($n - 1));
            $py = fn ($v) => $pt + ($hi - $v) * ($H - $pt - $pb) / ($hi - $lo);
            $step = ($hi - $lo) <= 6 ? 1 : 2;
            $path = collect($sess)->map(fn ($s, $i) => ($i ? 'L' : 'M').round($px($i), 1).' '.round($py($s['avg']), 1))->join(' ');
        @endphp
        <p class="mb-2 text-xs text-neutral-500">Snitt per serie (max {{ $perSeriesMax }}). Tryck på en punkt för detaljer.</p>
        <div class="rounded-2xl border border-neutral-800 bg-neutral-900 p-2">
            <svg viewBox="0 0 {{ $W }} {{ $H }}" class="block w-full" role="img" aria-label="Snitt per serie per session">
                @for($v = $lo; $v <= $hi; $v += $step)
                    <line x1="{{ $pl }}" x2="{{ $W - $pr }}" y1="{{ $py($v) }}" y2="{{ $py($v) }}" stroke="var(--grid)" stroke-width="1"/>
                    <text x="{{ $pl - 8 }}" y="{{ $py($v) }}" fill="var(--ink-2)" font-size="12" text-anchor="end" dominant-baseline="middle">{{ $v }}</text>
                @endfor
                <text x="{{ $px(0) }}" y="{{ $H - 8 }}" fill="var(--ink-2)" font-size="12">{{ $sess[0]['date']->locale('sv')->isoFormat('D MMM') }}</text>
                <text x="{{ $px($n - 1) }}" y="{{ $H - 8 }}" fill="var(--ink-2)" font-size="12" text-anchor="end">{{ $sess[$n - 1]['date']->locale('sv')->isoFormat('D MMM') }}</text>
                <path d="{{ $path }}" fill="none" stroke="var(--series-1)" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>
                @foreach($sess as $i => $s)
                    <g class="pt cursor-pointer" data-info="{{ $s['label'] }} · {{ $s['kind'] }} · {{ $s['total'] }} poäng · snitt {{ $fmt($s['avg']) }} per serie{{ $s['complete'] ? '' : ' (ofullständig)' }}">
                        <circle cx="{{ $px($i) }}" cy="{{ $py($s['avg']) }}" r="16" fill="transparent"/>
                        <circle cx="{{ $px($i) }}" cy="{{ $py($s['avg']) }}" r="5" fill="var(--series-1)" stroke="var(--surface)" stroke-width="2"/>
                    </g>
                @endforeach
            </svg>
        </div>
        <p class="info mt-2 min-h-5 text-xs text-neutral-300"></p>
    @endif
</section>

{{-- Samlad träffbild --}}
@foreach($a['plots'] as $plot)
<section class="viz mt-8">
    <h2 class="mb-1 text-sm font-semibold uppercase tracking-wide text-neutral-400">Samlad träffbild{{ $a['plots']->count() > 1 ? ' · '.$plot['target']->name : '' }}</h2>
    @php
        $o = $plot['stats'];
        $rings = collect($plot['target']->rings)->sortByDesc('diameter_mm')->values();
        $inner = $plot['target']->inner_ten_diameter_mm;
        $hits = $plot['shots']->filter(fn ($s) => $s['x'] !== null);
        $maxR = $hits->map(fn ($s) => hypot($s['x'], $s['y']))->max() ?? 0;
        $r9 = ($rings[max(0, $rings->count() - 2)]['diameter_mm'] ?? 200) / 2;
        $VR = max($r9 * 1.25, $maxR + 15);
        $dot = $VR / 42; $sw = $VR / 200;
    @endphp
    <p class="mb-2 text-xs text-neutral-500">
        {{ $o['hits'] }} träffar{{ $o['misses'] ? ', '.$o['misses'].' bom' : '' }}. Medelträffpunkt:
        <span class="text-neutral-200">{{ \App\Support\Analysis::direction($o['mpi']) }}</span>.
    </p>
    <div class="rounded-2xl border border-neutral-800 bg-neutral-900 p-2">
        <svg viewBox="{{ -$VR }} {{ -$VR }} {{ 2 * $VR }} {{ 2 * $VR }}" class="block aspect-square w-full" role="img" aria-label="Alla träffar med medelträffpunkt per moment">
            @foreach($rings as $r)
                <circle r="{{ $r['diameter_mm'] / 2 }}" fill="#0f0f0f" stroke="var(--ring)" stroke-width="{{ $sw }}"/>
            @endforeach
            @if($inner)<circle r="{{ $inner / 2 }}" fill="none" stroke="var(--ring)" stroke-width="{{ $sw }}" stroke-dasharray="{{ $VR / 60 }} {{ $VR / 90 }}"/>@endif
            @foreach($rings as $i => $r)
                @php($next = $rings[$i + 1] ?? null)
                @if($next && ($r['diameter_mm'] + $next['diameter_mm']) / 4 < $VR)
                    <text y="{{ -($r['diameter_mm'] + $next['diameter_mm']) / 4 }}" fill="var(--ink-2)" font-size="{{ $VR / 18 }}" text-anchor="middle" dominant-baseline="central" opacity=".5">{{ $r['score'] }}</text>
                @endif
            @endforeach
            @if($o['mr'])
                <circle cx="{{ $o['mpi'][0] }}" cy="{{ -$o['mpi'][1] }}" r="{{ $o['mr'] }}" fill="none" stroke="#e5e5e5" stroke-width="{{ $sw * 1.5 }}" stroke-dasharray="{{ $VR / 40 }} {{ $VR / 60 }}" opacity=".7"/>
            @endif
            @foreach($hits as $s)
                @php($slot = $plot['stages']->firstWhere('ord', $s['stage'])['slot'] ?? 0)
                <circle class="pt cursor-pointer" cx="{{ $s['x'] }}" cy="{{ -$s['y'] }}" r="{{ $dot }}" fill="var(--series-{{ $slot }})" stroke="var(--surface)" stroke-width="{{ $sw * 2 }}"
                    data-info="{{ $s['session'] }} · {{ $s['stage_name'] }}, serie {{ $s['series'] }}, skott {{ $s['nr'] }} · {{ $s['score'] }}{{ $s['inner'] ? '*' : '' }}"/>
            @endforeach
            @foreach($plot['stages'] as $st)
                @if($st['mpi'])
                    @php($c = 'var(--series-'.$st['slot'].')')
                    <g stroke="var(--surface)" stroke-width="{{ $sw * 6 }}" stroke-linecap="round">
                        <line x1="{{ $st['mpi'][0] - $dot * 2 }}" x2="{{ $st['mpi'][0] + $dot * 2 }}" y1="{{ -$st['mpi'][1] }}" y2="{{ -$st['mpi'][1] }}"/>
                        <line x1="{{ $st['mpi'][0] }}" x2="{{ $st['mpi'][0] }}" y1="{{ -$st['mpi'][1] - $dot * 2 }}" y2="{{ -$st['mpi'][1] + $dot * 2 }}"/>
                    </g>
                    <g stroke="{{ $c }}" stroke-width="{{ $sw * 3 }}" stroke-linecap="round" class="pt cursor-pointer"
                       data-info="Medelträffpunkt {{ $st['name'] }}: {{ \App\Support\Analysis::direction($st['mpi']) }}">
                        <line x1="{{ $st['mpi'][0] - $dot * 2 }}" x2="{{ $st['mpi'][0] + $dot * 2 }}" y1="{{ -$st['mpi'][1] }}" y2="{{ -$st['mpi'][1] }}"/>
                        <line x1="{{ $st['mpi'][0] }}" x2="{{ $st['mpi'][0] }}" y1="{{ -$st['mpi'][1] - $dot * 2 }}" y2="{{ -$st['mpi'][1] + $dot * 2 }}"/>
                    </g>
                @endif
            @endforeach
        </svg>
    </div>
    <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-neutral-300">
        @foreach($plot['stages'] as $st)
            <span class="inline-flex items-center gap-1.5"><span class="inline-block size-2.5 rounded-full" style="background: var(--series-{{ $st['slot'] }})"></span>{{ $st['name'] }}</span>
        @endforeach
        <span class="inline-flex items-center gap-1.5 text-neutral-400">＋ medelträffpunkt</span>
        <span class="inline-flex items-center gap-1.5 text-neutral-400"><span class="inline-block size-3 rounded-full border border-dashed border-neutral-300"></span>spridning</span>
    </div>
    <p class="info mt-2 min-h-5 text-xs text-neutral-300"></p>
</section>
@endforeach
@php($o = $a['overall'])


{{-- Jämförelse mellan moment --}}
<section class="mt-8">
    <h2 class="mb-1 text-sm font-semibold uppercase tracking-wide text-neutral-400">Moment för moment</h2>
    @if($a['drift'])
        @php($d = $a['drift'])
        <p class="mb-3 text-sm text-neutral-300">
            Från {{ $d['from'] }} till {{ $d['to'] }} flyttar medelträffpunkten
            <span class="font-semibold text-neutral-100">{{ $d['dist'] < 2 ? 'nästan inte alls' : $fmt($d['dist']).' mm ('.\App\Support\Analysis::direction([$d['dx'], $d['dy']]).')' }}</span>
            och spridningen går från {{ $fmt($d['mr_from']) }} till {{ $fmt($d['mr_to']) }} mm.
        </p>
    @endif
    <div class="viz overflow-hidden rounded-2xl border border-neutral-800">
        <table class="w-full text-sm">
            <thead class="bg-neutral-900 text-xs text-neutral-400">
                <tr>
                    <th class="px-3 py-2 text-left font-normal">Moment</th>
                    <th class="px-2 py-2 text-right font-normal">Snitt/skott</th>
                    <th class="px-2 py-2 text-right font-normal">Tior</th>
                    <th class="px-3 py-2 text-right font-normal">Spridning</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-800">
                @foreach($a['stages'] as $st)
                    <tr>
                        <td class="px-3 py-2">
                            <span class="inline-flex items-center gap-1.5"><span class="inline-block size-2.5 rounded-full" style="background: var(--series-{{ $st['slot'] }})"></span>{{ $st['name'] }}</span>
                            <div class="text-xs text-neutral-500">MTP: {{ \App\Support\Analysis::direction($st['mpi']) }}</div>
                        </td>
                        <td class="px-2 py-2 text-right tabular-nums">{{ $fmt($st['avg_shot'], 2) }}</td>
                        <td class="px-2 py-2 text-right tabular-nums">{{ $st['tens_share'] }} %</td>
                        <td class="px-3 py-2 text-right tabular-nums">{{ $fmt($st['mr']) }} mm</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="mt-2 text-xs text-neutral-500">MTP = medelträffpunkt. Spridning = medelavstånd från MTP. Provserier räknas inte.</p>
</section>

{{-- Sessioner i urvalet --}}
<section class="mt-8">
    <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-neutral-400">Sessioner</h2>
    @foreach(array_reverse($sess) as $s)
        <a href="{{ route('sessions.show', $s['id']) }}" class="mb-2 flex items-center justify-between rounded-2xl border border-neutral-800 bg-neutral-900 px-4 py-3 hover:border-neutral-700">
            <span class="text-sm">{{ $s['label'] }} <span class="text-neutral-500">· {{ $s['kind'] }}{{ $s['complete'] ? '' : ' · '.$s['series'].' serier' }}</span></span>
            <span class="font-semibold tabular-nums">{{ $s['total'] }}</span>
        </a>
    @endforeach
</section>

<script>
    // Tryck/hovra på en punkt -> detaljer på raden under diagrammet
    document.querySelectorAll('.viz').forEach(sec => {
        const info = sec.querySelector('.info');
        if (!info) return;
        sec.querySelectorAll('.pt').forEach(p => {
            const show = () => { info.textContent = p.dataset.info; };
            p.addEventListener('mouseenter', show);
            p.addEventListener('click', show);
        });
    });
</script>
@endif
@endif
@endsection
