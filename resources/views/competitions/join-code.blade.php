@extends('layouts.app', ['title' => 'Anslut till tävling'])

@section('content')
<a href="{{ route('competitions.index') }}" class="text-sm text-neutral-400 hover:text-neutral-200">← Tävlingar</a>
<h1 class="mb-2 mt-2 text-2xl font-semibold">Anslut till tävling</h1>
<p class="mb-6 text-sm text-neutral-400">Skriv koden du fått av arrangören.</p>
<form method="POST" action="{{ route('competitions.join.lookup') }}" class="space-y-4">
    @csrf
    <input name="code" value="{{ old('code') }}" required autocomplete="off" autocapitalize="characters" maxlength="8" placeholder="ABC123"
        class="w-full rounded-xl border bg-neutral-900 px-3 py-4 text-center font-mono text-3xl uppercase tracking-[0.3em] {{ $errors->has('code') ? 'border-red-500' : 'border-neutral-700' }}">
    @error('code')<p class="text-sm text-red-400">{{ $message }}</p>@enderror
    <button class="w-full rounded-xl bg-yellow-400 px-4 py-3 font-semibold text-neutral-950 hover:bg-yellow-300">Fortsätt</button>
</form>
@endsection
