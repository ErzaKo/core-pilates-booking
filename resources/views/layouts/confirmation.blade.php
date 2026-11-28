@extends('layouts.public')

@section('noindex', true)

{{-- Shared frame for the booking / monthly confirmation pages. --}}
@section('body')
<div class="relative min-h-screen overflow-hidden px-5 py-8 sm:py-14">
    <svg class="pointer-events-none absolute -right-24 -top-24 h-96 w-96 text-ring/40" viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="5" aria-hidden="true"><ellipse cx="50" cy="50" rx="34" ry="42"/></svg>

    <div class="relative mx-auto max-w-md">
        <a href="{{ route('home') }}" class="focus-ring mx-auto block w-fit rounded-xl">
            <img src="{{ asset('images/logo.png') }}" alt="Core Pilates Studio" class="h-12 w-auto" width="1000" height="412">
        </a>

        <div class="mt-8 overflow-hidden rounded-[2rem] bg-white shadow-xl shadow-taupe/10">
            <div class="px-6 pb-6 pt-8 text-center sm:px-8">
                @yield('status-icon')
                <h1 class="mt-4 font-display text-3xl leading-tight text-espresso">@yield('heading')</h1>
                @hasSection('subheading')
                    <p class="mt-2 text-taupe-dark">@yield('subheading')</p>
                @endif
            </div>

            {{-- Ticket-style perforation --}}
            <div class="relative flex items-center" aria-hidden="true">
                <span class="absolute -left-3 h-6 w-6 rounded-full bg-cream"></span>
                <span class="mx-6 w-full border-t-2 border-dashed border-linen"></span>
                <span class="absolute -right-3 h-6 w-6 rounded-full bg-cream"></span>
            </div>

            <dl class="space-y-3 px-6 py-6 text-sm sm:px-8">
                @yield('details')
            </dl>
        </div>

        <div class="mt-6 space-y-4 text-center text-sm text-taupe-dark">
            @yield('notes')
        </div>

        <p class="mt-8 text-center">
            <a href="{{ route('home') }}" class="focus-ring inline-flex items-center gap-2 rounded-full border border-linen bg-white/70 px-5 py-2.5 text-sm font-semibold text-taupe-dark transition hover:border-taupe">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 12H5m6 6-6-6 6-6"/></svg>
                Kthehu te rezervimet
            </a>
        </p>
    </div>
</div>
@endsection
