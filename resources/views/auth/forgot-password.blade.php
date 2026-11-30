@extends('layouts.app', ['title' => 'Glömt lösenord'])

@section('content')
<h1 class="mb-2 text-2xl font-semibold">Glömt lösenordet?</h1>
<p class="mb-6 text-sm text-neutral-400">Skriv din e-postadress så skickar vi en länk där du kan välja ett nytt lösenord.</p>
@include('auth._status')
<form method="POST" action="{{ route('password.email') }}" class="space-y-4">
    @csrf
    @include('auth._field', ['name' => 'email', 'label' => 'E-post', 'type' => 'email', 'autocomplete' => 'email', 'required' => true])
    <button class="w-full rounded-xl bg-yellow-400 px-4 py-3 font-semibold text-neutral-950 hover:bg-yellow-300">Skicka länk</button>
</form>
<p class="mt-6 text-center text-sm text-neutral-400"><a href="{{ route('login') }}" class="text-yellow-400 hover:underline">Tillbaka till inloggning</a></p>
@endsection
