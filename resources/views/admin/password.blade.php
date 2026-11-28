@extends('layouts.admin')

@section('title', 'Fjalëkalimi')

@section('content')
    <div class="mx-auto max-w-md">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-taupe">Llogaria juaj</p>
        <h1 class="mt-1 font-display text-3xl text-espresso sm:text-4xl">Ndrysho fjalëkalimin</h1>
        <p class="mt-2 text-sm text-taupe-dark">
            Zgjidhni një fjalëkalim që e dini vetëm ju, me të paktën 10 karaktere.
        </p>

        <form method="POST" action="{{ route('admin.password.update') }}" class="mt-6 space-y-4 rounded-3xl border border-linen bg-white p-6 shadow-sm">
            @csrf
            @method('PUT')

            @foreach ([
                ['current_password', 'Fjalëkalimi aktual', 'current-password'],
                ['password', 'Fjalëkalimi i ri', 'new-password'],
                ['password_confirmation', 'Përsërit fjalëkalimin e ri', 'new-password'],
            ] as [$name, $label, $autocomplete])
                <div>
                    <label for="{{ $name }}" class="mb-1.5 block text-sm font-semibold">{{ $label }}</label>
                    <input id="{{ $name }}" name="{{ $name }}" type="password" required autocomplete="{{ $autocomplete }}"
                           @class(['field', 'field-error' => $errors->has($name)])
                           @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
                    @error($name) <p id="{{ $name }}-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
            @endforeach

            <button type="submit" class="focus-ring w-full rounded-full bg-taupe px-6 py-3.5 font-semibold text-cream shadow-lg shadow-taupe/25 transition hover:bg-taupe-dark">
                Ruaj fjalëkalimin
            </button>
        </form>
    </div>
@endsection
