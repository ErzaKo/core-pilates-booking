@extends('layouts.admin')

@section('title', 'Hyrja')

@section('content')
    <div class="mx-auto mt-16 max-w-sm">
        <h1 class="text-xl font-semibold">Hyrja për stafin</h1>

        <form method="POST" action="{{ route('admin.login.store') }}" class="mt-6 space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                       autocomplete="username" class="mt-1 w-full rounded border px-3 py-2">
                @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium">Fjalëkalimi</label>
                <input id="password" name="password" type="password" required
                       autocomplete="current-password" class="mt-1 w-full rounded border px-3 py-2">
                @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="remember" value="1"> Më mbaj të kyçur
            </label>

            <button type="submit" class="w-full rounded bg-gray-900 px-4 py-2 text-white">Hyr</button>
        </form>
    </div>
@endsection
