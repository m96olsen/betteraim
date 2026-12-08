@extends('layouts.app', ['title' => 'Ny session'])

@section('content')
<a href="{{ route('dashboard') }}" class="text-sm text-neutral-400 hover:text-neutral-200">← Hem</a>
<h1 class="mb-6 mt-2 text-2xl font-semibold">Ny session</h1>

<form method="POST" action="{{ route('sessions.store') }}" class="space-y-6">
    @csrf
    <fieldset>
        <legend class="mb-2 text-sm text-neutral-300">Gren</legend>
        @error('discipline_id') <p class="mb-2 text-sm text-red-400">{{ $message }}</p> @enderror
        @php($cats = ['nationell' => 'Nationellt', 'sport' => 'Sportskytte'])
        <div class="space-y-2">
            @foreach($disciplines as $d)
                <label class="flex cursor-pointer items-center justify-between gap-3 rounded-2xl border border-neutral-800 bg-neutral-900 p-4 has-[:checked]:border-yellow-400">
                    <span>
                        <span class="block font-semibold">{{ $d->name }}</span>
                        <span class="block text-xs text-neutral-400">{{ $d->categoryLabel() }} · {{ (int) $d->distance_m }} m · {{ $d->totalShots() }} skott</span>
                    </span>
                    <input type="radio" name="discipline_id" value="{{ $d->id }}" class="size-5 accent-yellow-400"
                        @checked(old('discipline_id', $selected) === $d->id || ($loop->first && !old('discipline_id') && !$selected))>
                </label>
            @endforeach
        </div>
        <a href="{{ route('disciplines.index') }}" class="mt-2 inline-block text-sm text-yellow-400 underline">Egna tävlingsformer …</a>
    </fieldset>

    <fieldset>
        <legend class="mb-2 text-sm text-neutral-300">Typ</legend>
        <div class="grid grid-cols-2 gap-2">
            @foreach(['training' => 'Träning', 'competition' => 'Tävling'] as $val => $label)
                <label class="cursor-pointer rounded-xl border border-neutral-800 bg-neutral-900 px-4 py-3 text-center font-semibold has-[:checked]:border-yellow-400 has-[:checked]:text-yellow-300">
                    <input type="radio" name="kind" value="{{ $val }}" class="sr-only" @checked(old('kind', 'training') === $val)>
                    {{ $label }}
                </label>
            @endforeach
        </div>
    </fieldset>

    <label class="block">
        <span class="mb-1 block text-sm text-neutral-300">Kaliber</span>
        @php($cal = old('caliber_mm', $lastCaliber !== null ? rtrim(rtrim(number_format($lastCaliber, 2, '.', ''), '0'), '.') : '5.6'))
        <select name="caliber_mm" class="w-full rounded-xl border border-neutral-700 bg-neutral-900 px-3 py-3 text-base">
            @foreach($calibers as $val => $label)
                <option value="{{ $val }}" @selected((string) $cal === (string) $val || (float) $cal === (float) $val)>{{ $label }}</option>
            @endforeach
        </select>
    </label>

    <label class="block">
        <span class="mb-1 block text-sm text-neutral-300">Plats (valfritt)</span>
        <input name="location" value="{{ old('location') }}" placeholder="t.ex. GPSSK" class="w-full rounded-xl border border-neutral-700 bg-neutral-900 px-3 py-3 text-base">
    </label>

    <button class="w-full rounded-xl bg-yellow-400 px-4 py-3 font-semibold text-neutral-950 hover:bg-yellow-300">Starta</button>
</form>
@endsection
