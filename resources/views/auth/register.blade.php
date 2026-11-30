@extends('layouts.app', ['title' => 'Skapa konto'])

@section('content')
<h1 class="mb-6 text-2xl font-semibold">Skapa konto</h1>
<form method="POST" action="{{ route('register') }}" class="space-y-4">
    @csrf
    @include('auth._field', ['name' => 'name', 'label' => 'Namn', 'autocomplete' => 'name', 'required' => true])
    @include('auth._field', ['name' => 'email', 'label' => 'E-post', 'type' => 'email', 'autocomplete' => 'email', 'required' => true])
    @include('auth._field', ['name' => 'club', 'label' => 'Klubb (valfritt)', 'autocomplete' => 'organization'])
    @include('auth._field', ['name' => 'password', 'label' => 'Lösenord (minst 8 tecken)', 'type' => 'password', 'autocomplete' => 'new-password', 'required' => true])
    @include('auth._field', ['name' => 'password_confirmation', 'label' => 'Upprepa lösenord', 'type' => 'password', 'autocomplete' => 'new-password', 'required' => true])
    <button class="w-full rounded-xl bg-yellow-400 px-4 py-3 font-semibold text-neutral-950 hover:bg-yellow-300">Skapa konto</button>
</form>
<p class="mt-6 text-center text-sm text-neutral-400">
    Har du redan ett konto? <a href="{{ route('login') }}" class="text-yellow-400 hover:underline">Logga in</a>
</p>
@endsection
