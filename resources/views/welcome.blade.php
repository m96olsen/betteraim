@extends('layouts.app')

@section('content')
<section class="py-10 text-center">
    <div class="mx-auto mb-8 grid size-40 place-items-center rounded-full border-[10px] border-neutral-700">
        <div class="grid size-24 place-items-center rounded-full border-[10px] border-neutral-500">
            <div class="size-8 rounded-full bg-yellow-400"></div>
        </div>
    </div>
    <h1 class="text-3xl font-semibold tracking-tight">Skjut bättre, serie för serie</h1>
    <p class="mx-auto mt-3 max-w-sm text-neutral-400">
        Registrera träffar, följ dina resultat och se vad som behöver ändras i tekniken.
        För sport- och nationellt pistolskytte.
    </p>
    <div class="mt-8 flex flex-col gap-3">
        <a href="{{ route('register') }}" class="rounded-xl bg-yellow-400 px-4 py-3 font-semibold text-neutral-950 hover:bg-yellow-300">Skapa konto</a>
        <a href="{{ route('login') }}" class="rounded-xl border border-neutral-700 px-4 py-3 font-semibold hover:bg-neutral-900">Logga in</a>
    </div>
</section>
@endsection
