@extends('layouts.app', ['title' => $competition->name, 'wide' => true])

@php
    $c = $competition;
    $inp = 'rounded-lg border border-neutral-700 bg-neutral-950 px-2 py-1.5 text-sm';
    $fmtLanes = fn ($l) => \App\Models\CompetitionMarker::formatLanes($l);
    $laneMarker = [];
    foreach ($c->markers as $m) foreach ($m->lanes as $l) $laneMarker[$l] = $m->user->name;
@endphp

@section('content')
<a href="{{ route('competitions.index') }}" class="text-sm text-neutral-400 hover:text-neutral-200">← Tävlingar</a>
@include('auth._status')
@if($errors->any())
    <div class="mt-3 rounded-xl border border-red-800 bg-red-950 px-4 py-3 text-sm text-red-200">
        @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
    </div>
@endif

<div class="mt-2 flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl font-semibold">{{ $c->name }}</h1>
        <p class="text-sm text-neutral-400">
            {{ $c->discipline->name }} · {{ $c->date->locale('sv')->isoFormat('dddd D MMMM YYYY') }}{{ $c->location ? ' · '.$c->location : '' }}
            · {{ $c->lanes }} banor · {{ $c->use_classes ? 'med klasser' : 'utan klasser' }} · {{ $c->statusLabel() }}
        </p>
    </div>
    {{-- Anslutning --}}
    <div class="rounded-2xl border border-neutral-800 bg-neutral-900 px-4 py-3">
        <div class="text-xs text-neutral-400">Anslutningskod</div>
        <div class="font-mono text-3xl font-semibold tracking-[0.2em] text-yellow-400">{{ $c->join_code }}</div>
        <button type="button" class="mt-1 text-xs text-neutral-400 underline" onclick="navigator.clipboard.writeText('{{ $c->joinUrl() }}').then(() => this.textContent = 'Länken är kopierad')">Kopiera länk: {{ $c->joinUrl() }}</button>
    </div>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
    {{-- Deltagare --}}
    <section class="lg:col-span-2">
        <div class="mb-2 flex items-center justify-between">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-neutral-400">Deltagare ({{ $c->entries->count() }} / {{ $c->lanes }})</h2>
            @if($c->entries->whereNull('lane')->count())
                <form method="POST" action="{{ route('competitions.entries.assign', $c) }}">@csrf
                    <button class="rounded-lg border border-neutral-700 px-3 py-1.5 text-xs">Ge {{ $c->entries->whereNull('lane')->count() }} deltagare utan bana en ledig bana</button>
                </form>
            @endif
        </div>

        {{-- Lägg till --}}
        <form method="POST" action="{{ route('competitions.entries.store', $c) }}" class="mb-3 flex flex-wrap items-end gap-2 rounded-2xl border border-neutral-800 bg-neutral-900 p-3">
            @csrf
            <label class="min-w-40 flex-1"><span class="mb-1 block text-xs text-neutral-400">Namn</span>
                <input name="name" required class="{{ $inp }} w-full" placeholder="För- och efternamn"></label>
            <label class="min-w-32 flex-1"><span class="mb-1 block text-xs text-neutral-400">Klubb</span>
                <input name="club" class="{{ $inp }} w-full"></label>
            <label><span class="mb-1 block text-xs text-neutral-400">Vapengrupp</span>
                <select name="weapon_group" required class="{{ $inp }}">
                    <option value="">–</option>
                    @foreach($groups as $g)<option>{{ $g }}</option>@endforeach
                </select></label>
            @if($c->use_classes)
                <label><span class="mb-1 block text-xs text-neutral-400">Klass</span>
                    <select name="class" class="{{ $inp }}">
                        <option value="">–</option>
                        @foreach($classes as $k)<option>{{ $k }}</option>@endforeach
                    </select></label>
            @endif
            <label><span class="mb-1 block text-xs text-neutral-400">Bana</span>
                <select name="lane" class="{{ $inp }}">
                    @foreach($freeLanes as $l)<option value="{{ $l }}">{{ $l }}</option>@endforeach
                    <option value="">ingen</option>
                </select></label>
            <button class="rounded-lg bg-yellow-400 px-3 py-1.5 text-sm font-semibold text-neutral-950">Lägg till</button>
        </form>

        <div class="overflow-x-auto rounded-2xl border border-neutral-800">
            <table class="w-full text-sm">
                <thead class="bg-neutral-900 text-xs text-neutral-400">
                    <tr>
                        <th class="px-3 py-2 text-left font-normal">Bana</th>
                        <th class="px-3 py-2 text-left font-normal">Namn</th>
                        <th class="px-3 py-2 text-left font-normal">Klubb</th>
                        <th class="px-3 py-2 text-left font-normal">Klass</th>
                        <th class="px-3 py-2 text-left font-normal">Markör</th>
                        <th class="px-3 py-2"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-800">
                    @forelse($c->entries as $e)
                        <tr class="align-top">
                            <td class="px-3 py-2 font-semibold tabular-nums">{{ $e->lane ?? '–' }}</td>
                            <td class="px-3 py-2">{{ $e->name }}
                                @if($e->user_id)<span class="ml-1 rounded bg-neutral-800 px-1.5 py-0.5 text-[10px] text-neutral-300" title="Har BetterAim-konto">konto</span>@endif
                            </td>
                            <td class="px-3 py-2 text-neutral-400">{{ $e->club }}</td>
                            <td class="px-3 py-2">{{ $e->classLabel() }}</td>
                            <td class="px-3 py-2 text-xs {{ $e->lane && !isset($laneMarker[$e->lane]) ? 'text-orange-300' : 'text-neutral-400' }}">{{ $e->lane ? ($laneMarker[$e->lane] ?? 'saknas') : '' }}</td>
                            <td class="px-3 py-2 text-right">
                                <details class="relative inline-block text-left">
                                    <summary class="cursor-pointer list-none text-xs text-neutral-400 hover:text-neutral-100">Ändra</summary>
                                    <div class="absolute right-0 z-10 mt-1 w-72 space-y-2 rounded-xl border border-neutral-700 bg-neutral-900 p-3 shadow-xl">
                                        <form method="POST" action="{{ route('competitions.entries.update', [$c, $e]) }}" class="space-y-2">
                                            @csrf @method('PUT')
                                            <input name="name" value="{{ $e->name }}" required class="{{ $inp }} w-full">
                                            <input name="club" value="{{ $e->club }}" placeholder="Klubb" class="{{ $inp }} w-full">
                                            <div class="flex gap-2">
                                                <select name="weapon_group" class="{{ $inp }}">@foreach($groups as $g)<option @selected($e->weapon_group === $g)>{{ $g }}</option>@endforeach</select>
                                                @if($c->use_classes)
                                                    <select name="class" class="{{ $inp }}"><option value="">–</option>@foreach($classes as $k)<option @selected($e->class === $k)>{{ $k }}</option>@endforeach</select>
                                                @endif
                                                <select name="lane" class="{{ $inp }}">
                                                    @if($e->lane)<option value="{{ $e->lane }}" selected>Bana {{ $e->lane }}</option>@endif
                                                    @foreach($freeLanes as $l)<option value="{{ $l }}">Bana {{ $l }}</option>@endforeach
                                                    <option value="" @selected(!$e->lane)>Ingen bana</option>
                                                </select>
                                            </div>
                                            <button class="w-full rounded-lg bg-yellow-400 px-3 py-1.5 text-sm font-semibold text-neutral-950">Spara</button>
                                        </form>
                                        <form method="POST" action="{{ route('competitions.entries.destroy', [$c, $e]) }}">
                                            @csrf @method('DELETE')
                                            <button class="w-full rounded-lg border border-red-800 px-3 py-1.5 text-sm text-red-300">Ta bort {{ $e->name }}</button>
                                        </form>
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-6 text-center text-neutral-500">Inga deltagare än. Lägg till ovan eller dela anslutningskoden.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Markörer --}}
    <section>
        <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-neutral-400">Markörer</h2>
        @if($uncovered)
            <div class="mb-3 rounded-xl border border-orange-800 bg-orange-950 px-3 py-2 text-sm text-orange-200">Banor utan markör: {{ $fmtLanes($uncovered) }}</div>
        @elseif($c->entries->whereNotNull('lane')->count())
            <div class="mb-3 rounded-xl border border-green-800 bg-green-950 px-3 py-2 text-sm text-green-200">Alla banor med deltagare har en markör.</div>
        @endif

        <div class="space-y-2">
            @foreach($c->markers as $m)
                <div class="rounded-2xl border border-neutral-800 bg-neutral-900 p-3">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold">{{ $m->user->name }}</span>
                        <form method="POST" action="{{ route('competitions.markers.destroy', [$c, $m]) }}">@csrf @method('DELETE')
                            <button class="text-xs text-neutral-500 hover:text-red-300">Ta bort</button></form>
                    </div>
                    <form method="POST" action="{{ route('competitions.markers.update', [$c, $m]) }}" class="mt-2 flex gap-2">
                        @csrf @method('PUT')
                        <input name="lanes" value="{{ $fmtLanes($m->lanes) }}" class="{{ $inp }} min-w-0 flex-1" aria-label="Banor">
                        <button class="rounded-lg border border-neutral-700 px-2.5 text-xs">Spara</button>
                    </form>
                </div>
            @endforeach
        </div>

        <form method="POST" action="{{ route('competitions.markers.store', $c) }}" class="mt-3 space-y-2 rounded-2xl border border-dashed border-neutral-700 p-3">
            @csrf
            <div class="text-xs text-neutral-400">Ny markör (du själv eller deltagare med konto)</div>
            <select name="user_id" class="{{ $inp }} w-full" required>
                <option value="">Välj …</option>
                @foreach($candidates as $u)<option value="{{ $u->id }}">{{ $u->name }}{{ $u->id === $c->organizer_id ? ' (du)' : '' }}</option>@endforeach
            </select>
            <input name="lanes" value="{{ old('lanes') }}" placeholder="Banor, t.ex. 1-10" class="{{ $inp }} w-full" required>
            <button class="w-full rounded-lg bg-yellow-400 px-3 py-1.5 text-sm font-semibold text-neutral-950">Lägg till markör</button>
        </form>

        <details class="mt-8 rounded-2xl border border-neutral-800 bg-neutral-900">
            <summary class="cursor-pointer px-4 py-3 text-sm text-neutral-300">Inställningar</summary>
            <form method="POST" action="{{ route('competitions.update', $c) }}" class="space-y-3 px-4 pb-4">
                @csrf @method('PUT')
                @include('competitions._settings', ['c' => $c])
                <button class="w-full rounded-lg bg-yellow-400 px-3 py-2 text-sm font-semibold text-neutral-950">Spara inställningar</button>
            </form>
            <form method="POST" action="{{ route('competitions.destroy', $c) }}" class="px-4 pb-4">
                @csrf @method('DELETE')
                <button class="w-full rounded-lg border border-red-800 px-3 py-2 text-sm text-red-300">Ta bort tävlingen</button>
            </form>
        </details>
    </section>
</div>
@endsection
