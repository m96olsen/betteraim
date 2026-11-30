@extends('layouts.app', ['title' => 'Nytt lösenord'])

@section('content')
<h1 class="mb-6 text-2xl font-semibold">Välj nytt lösenord</h1>
<form method="POST" action="{{ route('password.update') }}" class="space-y-4">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <label class="block">
        <span class="mb-1 block text-sm text-neutral-300">E-post</span>
        <input name="email" type="email" value="{{ old('email', $email) }}" autocomplete="email" required
               class="w-full rounded-xl border bg-neutral-900 px-3 py-3 text-base outline-none focus:border-yellow-400 {{ $errors->has('email') ? 'border-red-500' : 'border-neutral-700' }}">
        @error('email') <span class="mt-1 block text-sm text-red-400">{{ $message }}</span> @enderror
    </label>
    @include('auth._field', ['name' => 'password', 'label' => 'Nytt lösenord (minst 8 tecken)', 'type' => 'password', 'autocomplete' => 'new-password', 'required' => true])
    @include('auth._field', ['name' => 'password_confirmation', 'label' => 'Upprepa lösenord', 'type' => 'password', 'autocomplete' => 'new-password', 'required' => true])
    <button class="w-full rounded-xl bg-yellow-400 px-4 py-3 font-semibold text-neutral-950 hover:bg-yellow-300">Spara nytt lösenord</button>
</form>
@endsection
