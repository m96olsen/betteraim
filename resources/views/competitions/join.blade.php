@extends('layouts.app', ['title' => 'Anmälan'])

@php($inp = 'w-full rounded-xl border border-neutral-700 bg-neutral-900 px-3 py-3 text-base')
@section('content')
<a href="{{ route('competitions.index') }}" class="text-sm text-neutral-400 hover:text-neutral-200">← Tävlingar</a>
<h1 class="mt-2 text-2xl font-semibold">{{ $competition->name }}</h1>
<p class="mb-6 text-sm text-neutral-400">
    {{ $competition->discipline->name }} · {{ $competition->date->locale('sv')->isoFormat('dddd D MMMM YYYY') }}{{ $competition->location ? ' · '.$competition->location : '' }}
    · arrangör {{ $competition->organizer->name }}
</p>

<form method="POST" action="{{ route('competitions.join.store', $competition->join_code) }}" class="space-y-4">
    @csrf
    <label class="block"><span class="mb-1 block text-sm text-neutral-300">Namn i resultatlistan</span>
        <input name="name" value="{{ old('name', $user->name) }}" required class="{{ $inp }}"></label>
    <label class="block"><span class="mb-1 block text-sm text-neutral-300">Klubb</span>
        <input name="club" value="{{ old('club', $user->club) }}" class="{{ $inp }}"></label>

    <fieldset>
        <legend class="mb-2 text-sm text-neutral-300">Vapengrupp</legend>
        @error('weapon_group')<p class="mb-2 text-sm text-red-400">{{ $message }}</p>@enderror
        <div class="grid grid-cols-4 gap-2">
            @foreach($groups as $g)
                <label class="cursor-pointer rounded-xl border border-neutral-800 bg-neutral-900 py-3 text-center text-lg font-semibold has-[:checked]:border-yellow-400 has-[:checked]:text-yellow-300">
                    <input type="radio" name="weapon_group" value="{{ $g }}" class="sr-only" @checked(old('weapon_group') === $g)>{{ $g }}
                </label>
            @endforeach
        </div>
    </fieldset>

    @if($competition->use_classes)
        <fieldset>
            <legend class="mb-2 text-sm text-neutral-300">Klass</legend>
            <div class="grid grid-cols-3 gap-2">
                @foreach($classes as $k)
                    <label class="cursor-pointer rounded-xl border border-neutral-800 bg-neutral-900 py-2.5 text-center font-semibold has-[:checked]:border-yellow-400 has-[:checked]:text-yellow-300">
                        <input type="radio" name="class" value="{{ $k }}" class="sr-only" @checked(old('class') === $k)>{{ $k }}
                    </label>
                @endforeach
            </div>
        </fieldset>
    @endif

    <p class="text-xs text-neutral-500">Ditt namn, din klubb och dina resultat visas i tävlingens resultatlista.</p>
    <button class="w-full rounded-xl bg-yellow-400 px-4 py-3 font-semibold text-neutral-950 hover:bg-yellow-300">Anmäl mig</button>
</form>
@endsection
