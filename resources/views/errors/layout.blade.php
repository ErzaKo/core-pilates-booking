@extends('layouts.public')

@section('noindex', true)
@section('title', View::getSection('heading').' · Core Pilates Studio')

{{-- Friendly error pages in Albanian, in the studio's design. --}}
@section('body')
<div class="relative grid min-h-screen place-items-center overflow-hidden px-5 py-10">
    <svg class="pointer-events-none absolute -right-24 -top-24 h-96 w-96 text-ring/40" viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="5" aria-hidden="true"><ellipse cx="50" cy="50" rx="34" ry="42"/></svg>

    <main class="relative max-w-md text-center">
        <a href="{{ url('/') }}" class="focus-ring mx-auto block w-fit rounded-xl">
            <img src="{{ asset('images/logo.png') }}" alt="Core Pilates Studio" class="h-14 w-auto" width="1000" height="412">
        </a>

        <p class="mt-10 font-display text-6xl text-ring">@yield('code')</p>
        <h1 class="mt-2 font-display text-3xl text-espresso">@yield('heading')</h1>
        <p class="mt-3 leading-relaxed text-taupe-dark">@yield('message')</p>

        <div class="mt-8 flex flex-wrap justify-center gap-3">
            @hasSection('action')
                @yield('action')
            @else
                <a href="{{ url('/') }}" class="focus-ring rounded-full bg-taupe px-6 py-3 font-semibold text-cream shadow-lg shadow-taupe/25 transition hover:bg-taupe-dark">
                    Kthehu te rezervimet
                </a>
            @endif
        </div>

        @if (config('studio.phone'))
            <p class="mt-8 text-sm text-taupe">
                Keni nevojë për ndihmë? Na telefononi:
                <a href="tel:{{ \App\Support\PhoneNumber::normalize(config('studio.phone')) }}" class="font-semibold underline">{{ config('studio.phone') }}</a>
            </p>
        @endif
    </main>
</div>
@endsection
