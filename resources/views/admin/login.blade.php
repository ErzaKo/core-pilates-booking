@extends('layouts.admin')

@section('title', 'Hyrja')

@section('content')
    <div class="relative mx-auto mt-6 max-w-sm sm:mt-16">
        <svg class="pointer-events-none absolute -right-28 -top-24 h-72 w-72 rotate-12 text-ring/40" viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="4" aria-hidden="true"><ellipse cx="50" cy="50" rx="32" ry="42"/></svg>

        <img src="{{ asset('images/logo.png') }}" alt="Core Pilates Studio" class="relative mx-auto h-16 w-auto" width="1000" height="412">

        <div class="relative mt-8 rounded-[2rem] bg-white p-6 shadow-xl shadow-taupe/10 sm:p-8">
            <h1 class="text-center font-display text-3xl text-espresso">Hyrja për stafin</h1>
            <p class="mt-2 text-center text-sm text-taupe">Paneli i rezervimeve</p>

            <form method="POST" action="{{ route('admin.login.store') }}" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="email" class="mb-1.5 block text-sm font-semibold">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                           @class(['field', 'field-error' => $errors->has('email')])
                           @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email') <p id="email-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-sm font-semibold">Fjalëkalimi</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password"
                           @class(['field', 'field-error' => $errors->has('password')])
                           @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    @error('password') <p id="password-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>

                <label class="flex items-center gap-2.5 text-sm text-taupe-dark">
                    <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-linen accent-taupe"> Më mbaj të kyçur
                </label>

                <button type="submit" class="focus-ring w-full rounded-full bg-taupe px-6 py-3.5 font-semibold text-cream shadow-lg shadow-taupe/25 transition hover:bg-taupe-dark">
                    Hyr
                </button>
            </form>
        </div>
    </div>
@endsection
