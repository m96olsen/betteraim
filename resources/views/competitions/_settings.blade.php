{{-- Fält för att skapa/ändra en tävling. $c = befintlig tävling eller null --}}
@php($inp = 'w-full rounded-xl border border-neutral-700 bg-neutral-900 px-3 py-2.5 text-base')
<label class="block">
    <span class="mb-1 block text-sm text-neutral-300">Namn</span>
    <input name="name" value="{{ old('name', $c?->name) }}" required placeholder="t.ex. Klubbmästerskap mil-snabb" class="{{ $inp }}">
    @error('name')<span class="text-sm text-red-400">{{ $message }}</span>@enderror
</label>
@unless($c)
<label class="block">
    <span class="mb-1 block text-sm text-neutral-300">Gren</span>
    <select name="discipline_id" class="{{ $inp }}">
        @foreach($disciplines as $d)
            <option value="{{ $d->id }}" @selected(old('discipline_id') === $d->id)>{{ $d->name }} ({{ $d->totalShots() }} skott)</option>
        @endforeach
    </select>
    <a href="{{ route('disciplines.index') }}" class="mt-1 inline-block text-xs text-yellow-400 underline">Egna tävlingsformer …</a>
</label>
@endunless
<div class="grid grid-cols-2 gap-3">
    <label class="block">
        <span class="mb-1 block text-sm text-neutral-300">Datum</span>
        <input type="date" name="date" value="{{ old('date', $c?->date?->toDateString() ?? now()->toDateString()) }}" required class="{{ $inp }}">
    </label>
    <label class="block">
        <span class="mb-1 block text-sm text-neutral-300">Antal banor (max {{ config('betteraim.max_lanes') }})</span>
        <input type="number" name="lanes" min="1" max="{{ config('betteraim.max_lanes') }}" value="{{ old('lanes', $c?->lanes ?? 20) }}" required class="{{ $inp }}">
        @error('lanes')<span class="text-sm text-red-400">{{ $message }}</span>@enderror
    </label>
</div>
<label class="block">
    <span class="mb-1 block text-sm text-neutral-300">Plats (valfritt)</span>
    <input name="location" value="{{ old('location', $c?->location) }}" placeholder="t.ex. GPSSK" class="{{ $inp }}">
</label>
<label class="flex items-start gap-3 rounded-xl border border-neutral-800 bg-neutral-900 p-3">
    <input type="checkbox" name="use_classes" value="1" class="mt-1 size-5 accent-yellow-400" @checked(old('use_classes', $c?->use_classes))>
    <span>
        <span class="block text-sm font-semibold">Använd klasser</span>
        <span class="block text-xs text-neutral-400">Deltagarna anger klass ({{ implode(', ', config('betteraim.classes')) }}) utöver vapengrupp.</span>
    </span>
</label>
