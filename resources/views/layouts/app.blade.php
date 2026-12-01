<!DOCTYPE html>
<html lang="sv">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0a0a0a">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' – ' : '' }}BetterAim</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-neutral-950 text-neutral-100 antialiased">
    <header class="sticky top-0 z-10 border-b border-neutral-800 bg-neutral-950/90 backdrop-blur">
        <div class="mx-auto flex {{ ($wide ?? false) ? 'max-w-5xl' : 'max-w-xl' }} items-center justify-between px-4 py-3">
            <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-semibold tracking-tight">
                <span class="inline-block size-5 rounded-full border-4 border-yellow-400"></span>
                Better<span class="text-yellow-400">Aim</span>
            </a>
            @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="rounded-lg px-3 py-1.5 text-sm text-neutral-400 hover:bg-neutral-800 hover:text-neutral-100">Logga ut</button>
                </form>
            @endauth
        </div>
    </header>

    <main class="mx-auto {{ ($wide ?? false) ? 'max-w-5xl' : 'max-w-xl' }} px-4 py-6 pb-[max(1.5rem,env(safe-area-inset-bottom))]">
        @yield('content')
    </main>
</body>
</html>
