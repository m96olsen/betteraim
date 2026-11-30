@extends('layouts.app', ['title' => 'Hem'])

@section('content')
@include('auth._status')
@unless($user->hasVerifiedEmail())
    <div class="mb-4 rounded-xl border border-yellow-800 bg-yellow-950/60 px-4 py-3 text-sm text-yellow-100">
        Bekräfta din e-postadress via länken vi skickade till {{ $user->email }}.
        <form method="POST" action="{{ route('verification.send') }}" class="mt-2">
            @csrf
            <button class="font-semibold text-yellow-300 underline">Skicka mejlet igen</button>
        </form>
    </div>
@endunless
<h1 class="text-2xl font-semibold">Hej {{ \Illuminate\Support\Str::before($user->name, ' ') }}!</h1>
@if($user->club)
    <p class="text-sm text-neutral-400">{{ $user->club }}</p>
@endif

<section class="mt-8">
    <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-neutral-400">Starta session</h2>

    @php($categories = ['sport' => 'Sportskytte', 'nationell' => 'Nationellt'])
    @forelse($disciplines as $category => $items)
        <h3 class="mb-2 mt-4 text-sm text-neutral-500">{{ $categories[$category] ?? ucfirst($category) }}</h3>
        <div class="space-y-3">
            @foreach($items as $discipline)
                <div class="rounded-2xl border border-neutral-800 bg-neutral-900 p-4">
                    <div class="flex items-baseline justify-between gap-3">
                        <div class="font-semibold">{{ $discipline->name }}</div>
                        <div class="text-sm text-neutral-400">{{ rtrim(rtrim(number_format($discipline->distance_m, 1, ',', ''), '0'), ',') }} m · {{ $discipline->totalShots() }} skott</div>
                    </div>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach($discipline->stages as $stage)
                            <span class="rounded-full px-2.5 py-1 text-xs {{ $stage->is_practice ? 'border border-neutral-700 text-neutral-400' : 'bg-neutral-800 text-neutral-300' }}">
                                @if($stage->is_practice)
                                    {{ $stage->name }} · {{ rtrim(rtrim(number_format($stage->time_limit_s, 1, ',', ''), '0'), ',') }} s
                                @else
                                    {{ $stage->series_count }}×{{ $stage->shots_per_series }} · {{ $stage->name }}
                                @endif
                            </span>
                        @endforeach
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-2">
                        <button disabled class="rounded-xl bg-yellow-400/20 px-3 py-2 text-sm font-semibold text-yellow-300/70">Träning</button>
                        <button disabled class="rounded-xl border border-neutral-700 px-3 py-2 text-sm font-semibold text-neutral-500">Tävling</button>
                    </div>
                </div>
            @endforeach
        </div>
    @empty
        <p class="text-neutral-400">Inga grenar inlagda än.</p>
    @endforelse
    <p class="mt-3 text-xs text-neutral-500">Sessioner och träffregistrering kommer i nästa steg.</p>
</section>

<section class="mt-8">
    <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-neutral-400">Historik</h2>
    <div class="rounded-2xl border border-dashed border-neutral-800 p-6 text-center text-sm text-neutral-500">
        Inga sessioner än.
    </div>
</section>
@endsection
