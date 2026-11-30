@extends('layouts.app', ['title' => 'Logga in'])

@section('content')
<h1 class="mb-6 text-2xl font-semibold">Logga in</h1>
@include('auth._status')
<form method="POST" action="{{ route('login') }}" class="space-y-4">
    @csrf
    @include('auth._field', ['name' => 'email', 'label' => 'E-post', 'type' => 'text', 'autocomplete' => 'username', 'required' => true])
    @include('auth._field', ['name' => 'password', 'label' => 'Lösenord', 'type' => 'password', 'autocomplete' => 'current-password', 'required' => true])
    <label class="flex items-center gap-2 text-sm text-neutral-300">
        <input type="checkbox" name="remember" value="1" checked class="size-4 accent-yellow-400">
        Kom ihåg mig på den här enheten
    </label>
    <button class="w-full rounded-xl bg-yellow-400 px-4 py-3 font-semibold text-neutral-950 hover:bg-yellow-300">Logga in</button>
    <p class="text-center text-sm"><a href="{{ route('password.request') }}" class="text-neutral-400 hover:text-yellow-400">Glömt lösenordet?</a></p>
</form>
<p class="mt-6 text-center text-sm text-neutral-400">
    Inget konto än? <a href="{{ route('register') }}" class="text-yellow-400 hover:underline">Skapa konto</a>
</p>
@endsection
