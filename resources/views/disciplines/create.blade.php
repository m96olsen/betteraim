@extends('layouts.app', ['title' => 'Skapa tävlingsform'])

@php($inp = 'rounded-xl border border-neutral-700 bg-neutral-900 px-3 py-2.5 text-base')
@section('content')
<a href="{{ route('disciplines.index') }}" class="text-sm text-neutral-400 hover:text-neutral-200">← Egna tävlingsformer</a>
<h1 class="mb-5 mt-2 text-2xl font-semibold">Skapa tävlingsform</h1>

@if($errors->any())
    <div class="mb-4 rounded-xl border border-red-800 bg-red-950 px-4 py-3 text-sm text-red-200">
        @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
    </div>
@endif

<form method="POST" action="{{ route('disciplines.store') }}" class="space-y-5" id="form">
    @csrf
    <label class="block">
        <span class="mb-1 block text-sm text-neutral-300">Namn</span>
        <input name="name" value="{{ old('name') }}" required maxlength="80" placeholder="t.ex. GPSSK tisdagsserie" class="{{ $inp }} w-full">
    </label>

    <div>
        <div class="mb-2 text-sm text-neutral-300">Moment, i den ordning de skjuts</div>
        <div id="rows" class="space-y-2"></div>
        <button type="button" id="add" class="mt-2 w-full rounded-xl border border-dashed border-neutral-600 px-4 py-3 text-sm font-semibold text-neutral-200">+ Lägg till moment</button>
    </div>

    <div class="rounded-2xl border border-neutral-800 bg-neutral-900 px-4 py-3 text-sm text-neutral-300" id="summary"></div>

    <button class="w-full rounded-xl bg-yellow-400 px-4 py-3 font-semibold text-neutral-950 hover:bg-yellow-300">Spara tävlingsform</button>
</form>

<template id="rowTpl">
    <div class="row rounded-2xl border border-neutral-800 bg-neutral-900 p-3">
        <div class="flex items-center gap-2">
            <span class="nr grid size-7 shrink-0 place-items-center rounded-full bg-neutral-800 text-xs font-semibold"></span>
            <select class="tpl {{ $inp }} min-w-0 flex-1" aria-label="Serietyp">
                @foreach($templates as $t)
                    <option value="{{ $t['key'] }}" data-shots="{{ $t['shots'] }}">{{ $t['label'] }}</option>
                @endforeach
            </select>
            <button type="button" class="del size-11 shrink-0 rounded-xl text-neutral-500 hover:text-red-300" aria-label="Ta bort moment">✕</button>
        </div>
        <div class="mt-2 flex items-center justify-between gap-3 pl-9">
            <label class="flex items-center gap-2 text-sm text-neutral-300">Antal serier
                <input type="number" class="cnt {{ $inp }} w-20" min="1" max="20" value="2">
            </label>
            <label class="flex items-center gap-2 text-sm text-neutral-400">
                <input type="checkbox" class="prac size-5 accent-yellow-400" value="1"> Provserie (räknas inte)
            </label>
        </div>
    </div>
</template>

<script>
(() => {
    const rows = document.getElementById('rows'), tpl = document.getElementById('rowTpl');
    function refresh() {
        let series = 0, shots = 0;
        [...rows.children].forEach((r, i) => {
            r.querySelector('.nr').textContent = i + 1;
            r.querySelector('.tpl').name = `rows[${i}][template]`;
            r.querySelector('.cnt').name = `rows[${i}][count]`;
            r.querySelector('.prac').name = `rows[${i}][practice]`;
            if (!r.querySelector('.prac').checked) {
                const n = Math.max(0, parseInt(r.querySelector('.cnt').value) || 0);
                series += n;
                shots += n * parseInt(r.querySelector('.tpl').selectedOptions[0].dataset.shots);
            }
        });
        document.getElementById('summary').textContent = rows.children.length
            ? `Totalt ${series} serier, ${shots} skott (provserier oräknade).`
            : 'Lägg till minst ett moment.';
    }
    function add(key, count) {
        const r = tpl.content.firstElementChild.cloneNode(true);
        if (key) r.querySelector('.tpl').value = key;
        if (count) r.querySelector('.cnt').value = count;
        r.querySelector('.del').addEventListener('click', () => { r.remove(); refresh(); });
        r.addEventListener('input', refresh);
        rows.appendChild(r);
        refresh();
    }
    document.getElementById('add').addEventListener('click', () => add());
    add();
})();
</script>
@endsection
