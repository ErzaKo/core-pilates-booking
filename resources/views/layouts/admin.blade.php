<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin') · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-50 text-gray-900 antialiased">
    {{-- Basic layout; the real design comes in the admin UI task. --}}
    @auth
        <header class="flex items-center justify-between border-b bg-white px-6 py-3">
            <a href="{{ route('admin.dashboard') }}" class="font-semibold">{{ config('app.name') }} · Admin</a>
            <form method="POST" action="{{ route('admin.logout') }}" class="flex items-center gap-3">
                @csrf
                <span class="text-sm">{{ auth()->user()->name }}</span>
                <button type="submit" class="text-sm underline">Dil</button>
            </form>
        </header>
    @endauth

    <main class="mx-auto max-w-5xl p-6">
        @yield('content')
    </main>
</body>
</html>
