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

<div class="mt-6 grid gap-3">
    <a href="{{ route('sessions.create') }}" class="flex items-center gap-4 rounded-2xl bg-yellow-400 p-5 text-neutral-950 hover:bg-yellow-300">
        <span class="grid size-12 shrink-0 place-items-center rounded-full border-4 border-neutral-950">
            <span class="size-3 rounded-full bg-neutral-950"></span>
        </span>
        <span>
            <span class="block text-lg font-semibold">Starta ny session</span>
            <span class="block text-sm opacity-80">Träning eller tävling</span>
        </span>
    </a>
    <a href="{{ route('analysis.index') }}" class="flex items-center gap-4 rounded-2xl border border-neutral-700 bg-neutral-900 p-5 hover:border-neutral-600">
        <span class="grid size-12 shrink-0 place-items-end gap-1 rounded-xl bg-neutral-800 p-2.5">
            <span class="flex h-full items-end gap-1">
                <span class="h-2/5 w-1.5 rounded-sm bg-yellow-400"></span>
                <span class="h-3/5 w-1.5 rounded-sm bg-yellow-400"></span>
                <span class="h-full w-1.5 rounded-sm bg-yellow-400"></span>
            </span>
        </span>
        <span>
            <span class="block text-lg font-semibold">Analysera resultat</span>
            <span class="block text-sm text-neutral-400">Utveckling, träffbild och teknik</span>
        </span>
    </a>
</div>

<a href="{{ route('competitions.index') }}" class="mt-3 flex items-center justify-between rounded-2xl border border-neutral-800 bg-neutral-900 px-5 py-3 hover:border-neutral-700">
    <span><span class="font-semibold">Tävlingar</span> <span class="text-sm text-neutral-400">· arrangera, anmäl dig eller markera</span></span>
    <span class="text-neutral-500">→</span>
</a>

<section class="mt-8">
    <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-neutral-400">Senaste sessioner</h2>
    @forelse($recent as $s)
        <div class="mb-2">@include('sessions._card', ['s' => $s])</div>
    @empty
        <div class="rounded-2xl border border-dashed border-neutral-800 p-6 text-center text-sm text-neutral-500">
            Inga sessioner än. Starta din första!
        </div>
    @endforelse
</section>
@endsection
