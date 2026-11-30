{{-- Kort för en session i listor. Kräver $s (ShootingSession med discipline, series.shots) --}}
@php($done = $s->series->count())
@php($planCount = count($s->discipline->plan()))
<a href="{{ route('sessions.show', $s) }}" class="flex items-center justify-between gap-3 rounded-2xl border border-neutral-800 bg-neutral-900 px-4 py-3 hover:border-neutral-700">
    <div class="min-w-0">
        <div class="truncate font-semibold">{{ $s->discipline->name }}</div>
        <div class="text-xs text-neutral-400">
            {{ $s->started_at->locale('sv')->isoFormat('D MMM YYYY, HH:mm') }} · {{ $s->kindLabel() }}
            @if($done < $planCount) · <span class="text-yellow-400">{{ $done }}/{{ $planCount }} serier</span>@endif
        </div>
    </div>
    <div class="shrink-0 text-right">
        <div class="text-xl font-semibold tabular-nums">{{ $s->total() }}</div>
        <div class="text-xs text-neutral-500">av {{ $s->discipline->maxScore() }}</div>
    </div>
</a>
