@extends('layouts.app', ['title' => 'Tävlingar'])

@section('content')
<a href="{{ route('dashboard') }}" class="text-sm text-neutral-400 hover:text-neutral-200">← Hem</a>
@include('auth._status')
<h1 class="mb-4 mt-2 text-2xl font-semibold">Tävlingar</h1>

<div class="grid grid-cols-2 gap-2">
    <a href="{{ route('competitions.create') }}" class="rounded-2xl bg-yellow-400 p-4 text-center font-semibold text-neutral-950 hover:bg-yellow-300">Skapa tävling</a>
    <a href="{{ route('competitions.join.form') }}" class="rounded-2xl border border-neutral-700 bg-neutral-900 p-4 text-center font-semibold hover:border-neutral-600">Anslut med kod</a>
</div>

@php($row = function ($c, $extra = '') {
    return '<a href="'.route('competitions.show', $c).'" class="mb-2 flex items-center justify-between gap-3 rounded-2xl border border-neutral-800 bg-neutral-900 px-4 py-3 hover:border-neutral-700">'
        .'<span class="min-w-0"><span class="block truncate font-semibold">'.e($c->name).'</span>'
        .'<span class="block text-xs text-neutral-400">'.e($c->discipline->name).' · '.e($c->date->locale('sv')->isoFormat('D MMM YYYY')).$extra.'</span></span>'
        .'<span class="shrink-0 text-xs text-neutral-500">'.e($c->statusLabel()).'</span></a>';
})

<section class="mt-8">
    <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-neutral-400">Som arrangör</h2>
    @forelse($organized as $c)
        {!! $row($c, ' · '.$c->entries_count.'/'.$c->lanes.' deltagare') !!}
    @empty
        <p class="text-sm text-neutral-500">Inga tävlingar än.</p>
    @endforelse
</section>

<section class="mt-8">
    <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-neutral-400">Som deltagare eller markör</h2>
    @forelse($joined as $c)
        {!! $row($c) !!}
    @empty
        <p class="text-sm text-neutral-500">Du är inte med i någon tävling. Fått en kod? Tryck på <em>Anslut med kod</em>.</p>
    @endforelse
</section>
@endsection
