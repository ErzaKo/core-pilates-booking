<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#fbf7f1">
    <title>@yield('title', 'Admin') · Core Pilates</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=fraunces:400,500,600|manrope:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-cream font-sans text-espresso antialiased">
    @auth
        <header class="sticky top-0 z-20 border-b border-linen bg-cream/90 backdrop-blur">
            <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-x-6 gap-y-3 px-4 py-3 sm:px-6">
                <a href="{{ route('admin.dashboard') }}" class="focus-ring flex items-center gap-3 rounded-lg">
                    <img src="{{ asset('images/logo.png') }}" alt="Core Pilates Studio" class="h-8 w-auto" width="1000" height="412">
                    <span class="hidden rounded-full bg-sand px-2.5 py-0.5 text-xs font-semibold uppercase tracking-wider text-taupe sm:inline">Admin</span>
                </a>

                <form method="POST" action="{{ route('admin.logout') }}" class="flex items-center gap-2 sm:order-last sm:gap-3">
                    @csrf
                    <a href="{{ route('home') }}" target="_blank" rel="noopener" title="Hap faqen që shohin klientet (në një skedë të re)"
                       class="focus-ring inline-flex items-center gap-1.5 rounded-full border border-linen bg-white/70 px-2.5 py-1.5 text-sm font-medium text-taupe-dark transition hover:border-taupe sm:px-3">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>
                        <span class="sr-only sm:not-sr-only">Faqja e rezervimeve</span>
                    </a>
                    <a href="{{ route('admin.password.edit') }}" title="Ndrysho fjalëkalimin"
                       class="focus-ring hidden items-center gap-1.5 rounded-full px-2 py-1 text-sm text-taupe-dark transition hover:text-espresso sm:inline-flex">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                        {{ auth()->user()->name }}
                    </a>
                    <a href="{{ route('admin.password.edit') }}" aria-label="Llogaria: ndrysho fjalëkalimin"
                       class="focus-ring grid h-8 w-8 place-items-center rounded-full bg-ring text-xs font-bold text-taupe-dark sm:hidden">
                        {{ \App\Support\Initials::from(auth()->user()->name) }}
                    </a>
                    <button type="submit" class="focus-ring rounded-full border border-linen bg-white/70 px-3 py-1.5 text-sm font-medium text-taupe-dark transition hover:border-taupe">
                        Dil
                    </button>
                </form>

                <nav class="flex w-full gap-1 rounded-full bg-sand p-1 sm:w-auto" aria-label="Menyja">
                    @php
                        $links = [
                            ['route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'label' => 'Orari ditor', 'badge' => null],
                            ['route' => 'admin.memberships.index', 'active' => 'admin.memberships.*', 'label' => 'Pako mujore', 'badge' => $pendingPayments ?: null],
                            ['route' => 'admin.settings.index', 'active' => 'admin.settings.*', 'label' => 'Cilësimet', 'badge' => null],
                        ];
                    @endphp
                    @foreach ($links as $link)
                        @php
                            $isActive = request()->routeIs($link['active']);
                        @endphp
                        <a href="{{ route($link['route']) }}" @if ($isActive) aria-current="page" @endif
                           @class([
                               'focus-ring flex flex-1 items-center justify-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-2 text-sm font-semibold transition sm:flex-none sm:px-4',
                               'bg-white text-espresso shadow-sm' => $isActive,
                               'text-taupe hover:text-espresso' => ! $isActive,
                           ])>
                            {{ $link['label'] }}
                            @if ($link['badge'])
                                <span class="grid h-5 min-w-5 place-items-center rounded-full bg-wood px-1.5 text-[0.7rem] font-bold text-white"
                                      title="{{ $link['badge'] }} në pritje të pagesës">{{ $link['badge'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </nav>
            </div>
        </header>
    @endauth

    <main class="mx-auto max-w-5xl px-4 pb-16 pt-6 sm:px-6 sm:pt-8">
        @if (session('status'))
            <div role="status" x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)" x-transition.opacity
                 class="mb-6 flex items-start gap-3 rounded-2xl border border-taupe/20 bg-white p-4 shadow-sm">
                <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-taupe text-cream">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>
                </span>
                <p class="flex-1 text-sm font-medium">{{ session('status') }}</p>
                <button type="button" @click="show = false" class="focus-ring rounded text-taupe hover:text-espresso" aria-label="Mbyll">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>
        @endif

        @error('booking')
            <div role="alert" class="mb-6 flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-red-800">
                <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/></svg>
                <p class="text-sm font-medium">{{ $message }}</p>
            </div>
        @enderror

        @yield('content')
    </main>
</body>
</html>
