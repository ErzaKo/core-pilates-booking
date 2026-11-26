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
        <header class="flex flex-wrap items-center justify-between gap-3 border-b bg-white px-6 py-3">
            <nav class="flex items-center gap-4">
                <span class="font-semibold">{{ config('app.name') }}</span>
                <a href="{{ route('admin.dashboard') }}" @class(['underline' => request()->routeIs('admin.dashboard')])>Orari ditor</a>
                <a href="{{ route('admin.memberships.index') }}" @class(['underline' => request()->routeIs('admin.memberships.*')])>Pako mujore</a>
            </nav>
            <form method="POST" action="{{ route('admin.logout') }}" class="flex items-center gap-3">
                @csrf
                <span class="text-sm">{{ auth()->user()->name }}</span>
                <button type="submit" class="text-sm underline">Dil</button>
            </form>
        </header>
    @endauth

    <main class="mx-auto max-w-5xl p-6">
        @if (session('status'))
            <p role="status" class="mb-4 rounded border border-green-300 bg-green-50 p-3">{{ session('status') }}</p>
        @endif

        @error('booking')
            <p role="alert" class="mb-4 rounded border border-red-300 bg-red-50 p-3">{{ $message }}</p>
        @enderror

        @yield('content')
    </main>
</body>
</html>
