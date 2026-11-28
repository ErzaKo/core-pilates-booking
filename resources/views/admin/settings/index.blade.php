@extends('layouts.admin')

@section('title', 'Cilësimet')

@php
    $weekdayNames = fn ($days) => collect($days)->map(fn ($d) => now()->isoWeekday($d)->translatedFormat('l'))->implode(', ');
    $newSlotErrors = $errors->getBag('slot');
    $newInstructorErrors = $errors->getBag('instructor');
@endphp

@section('content')
    <div>
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-taupe">Menaxhimi i studios</p>
        <h1 class="mt-1 font-display text-3xl text-espresso sm:text-4xl">Cilësimet</h1>
    </div>

    <nav class="mt-5 flex flex-wrap gap-2 text-sm" aria-label="Seksionet">
        @foreach (['orari' => 'Orari', 'instruktoret' => 'Instruktoret', 'cmimet' => 'Çmimet'] as $anchor => $label)
            <a href="#{{ $anchor }}" class="focus-ring rounded-full border border-linen bg-white px-4 py-2 font-semibold text-taupe-dark transition hover:border-taupe">{{ $label }}</a>
        @endforeach
    </nav>

    {{-- ============ Schedule ============ --}}
    <section id="orari" class="mt-10 scroll-mt-28" aria-labelledby="orari-title">
        <h2 id="orari-title" class="font-display text-2xl">Orari i klasave</h2>
        <p class="mt-1 max-w-2xl text-sm text-taupe-dark">
            Ndryshoni instruktoren ose numrin e vendeve. Ora e një klase nuk ndryshohet, sepse klientet me pako mujore janë regjistruar për atë orë:
            shtoni një orë të re dhe çaktivizoni të vjetrën.
        </p>

        <div class="mt-5 space-y-5">
            @foreach ($monthlyPackages as $package)
                <div class="rounded-3xl border border-linen bg-white p-4 shadow-sm sm:p-5">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h3 class="font-display text-xl">{{ $package->name }}</h3>
                        <p class="text-sm text-taupe">{{ ucfirst($weekdayNames($package->weekdays)) }}</p>
                    </div>

                    <ul class="mt-3 divide-y divide-linen/70">
                        @forelse ($package->timeSlots as $slot)
                            @php
                                $bag = $errors->getBag('slot-'.$slot->id);
                            @endphp
                            <li class="py-3">
                                <div class="flex flex-wrap items-center gap-3">
                                    <span @class(['w-16 font-display text-2xl', 'text-espresso' => $slot->is_active, 'text-taupe/50 line-through' => ! $slot->is_active])>{{ $slot->startTime() }}</span>

                                    <form method="POST" action="{{ route('admin.settings.slots.update', $slot) }}" class="flex flex-1 flex-wrap items-center gap-2">
                                        @csrf
                                        @method('PUT')
                                        <label class="sr-only" for="instructor-{{ $slot->id }}">Instruktorja për {{ $slot->startTime() }}</label>
                                        <select id="instructor-{{ $slot->id }}" name="instructor_id" class="field w-auto min-w-44 flex-1 py-2 text-sm">
                                            <option value="">Pa instruktore</option>
                                            @foreach ($activeInstructors as $instructor)
                                                <option value="{{ $instructor->id }}" @selected(($bag->any() ? old('instructor_id') : $slot->instructor_id) == $instructor->id)>{{ $instructor->name }}</option>
                                            @endforeach
                                            @if ($slot->instructor && ! $slot->instructor->is_active)
                                                <option value="{{ $slot->instructor_id }}" selected disabled>{{ $slot->instructor->name }} (joaktive)</option>
                                            @endif
                                        </select>
                                        <label class="flex items-center gap-2 text-sm text-taupe-dark">
                                            <input type="number" name="capacity" min="1" max="30" required
                                                   value="{{ $bag->any() ? old('capacity', $slot->capacity) : $slot->capacity }}"
                                                   @class(['field w-20 py-2 text-center text-sm', 'field-error' => $bag->has('capacity')])
                                                   aria-label="Vende për {{ $slot->startTime() }}">
                                            vende
                                        </label>
                                        <button type="submit" class="focus-ring rounded-full bg-sand px-4 py-2 text-sm font-semibold text-taupe-dark transition hover:bg-linen">Ruaj</button>
                                    </form>

                                    <div class="flex items-center gap-2">
                                        <x-admin.badge :tone="$slot->is_active ? 'success' : 'neutral'">{{ $slot->is_active ? 'Aktive' : 'Joaktive' }}</x-admin.badge>
                                        <form method="POST" action="{{ route('admin.settings.slots.toggle', $slot) }}"
                                              data-confirm="{{ $slot->is_active ? 'Të çaktivizohet klasa e '.$slot->startTime().'? Nuk do të shfaqet më për rezervim.' : 'Të aktivizohet klasa e '.$slot->startTime().'?' }}"
                                              onsubmit="return confirm(this.dataset.confirm)">
                                            @csrf
                                            <button type="submit" @class(['focus-ring rounded px-1 text-sm font-semibold hover:underline', 'text-red-700' => $slot->is_active, 'text-taupe-dark' => ! $slot->is_active])>
                                                {{ $slot->is_active ? 'Çaktivizo' : 'Aktivizo' }}
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                @foreach ($bag->all() as $message)
                                    <p role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>
                                @endforeach
                            </li>
                        @empty
                            <li class="py-3 text-sm text-taupe">Nuk ka klasa për këtë pako.</li>
                        @endforelse
                    </ul>
                </div>
            @endforeach

            {{-- Add a class time --}}
            <form method="POST" action="{{ route('admin.settings.slots.store') }}" class="rounded-3xl border border-dashed border-taupe/30 bg-cream p-4 sm:p-5">
                @csrf
                <h3 class="font-display text-xl">Shto një klasë të re</h3>
                <div class="mt-3 grid gap-3 sm:grid-cols-4">
                    <label class="text-sm font-semibold">Pako
                        <select name="package_id" required @class(['field mt-1 py-2.5', 'field-error' => $newSlotErrors->has('package_id')])>
                            @foreach ($monthlyPackages as $package)
                                <option value="{{ $package->id }}" @selected(old('package_id') == $package->id)>{{ $package->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-sm font-semibold">Ora
                        <input type="time" name="starts_at" required step="300" value="{{ $newSlotErrors->any() ? old('starts_at') : '' }}"
                               @class(['field mt-1 py-2.5', 'field-error' => $newSlotErrors->has('starts_at')])>
                    </label>
                    <label class="text-sm font-semibold">Instruktorja
                        <select name="instructor_id" @class(['field mt-1 py-2.5', 'field-error' => $newSlotErrors->has('instructor_id')])>
                            <option value="">Pa instruktore</option>
                            @foreach ($activeInstructors as $instructor)
                                <option value="{{ $instructor->id }}" @selected($newSlotErrors->any() && old('instructor_id') == $instructor->id)>{{ $instructor->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-sm font-semibold">Vende
                        <input type="number" name="capacity" min="1" max="30" required value="{{ $newSlotErrors->any() ? old('capacity', 8) : 8 }}"
                               @class(['field mt-1 py-2.5', 'field-error' => $newSlotErrors->has('capacity')])>
                    </label>
                </div>
                @foreach ($newSlotErrors->all() as $message)
                    <p role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>
                @endforeach
                <button type="submit" class="focus-ring mt-4 rounded-full bg-taupe px-5 py-2.5 text-sm font-semibold text-cream transition hover:bg-taupe-dark">Shto klasën</button>
            </form>
        </div>
    </section>

    {{-- ============ Instructors ============ --}}
    <section id="instruktoret" class="mt-12 scroll-mt-28" aria-labelledby="instruktoret-title">
        <h2 id="instruktoret-title" class="font-display text-2xl">Instruktoret</h2>

        <ul class="mt-4 grid gap-3 md:grid-cols-2">
            @foreach ($instructors as $instructor)
                @php
                    $bag = $errors->getBag('instructor-'.$instructor->id);
                @endphp
                <li class="rounded-3xl border border-linen bg-white p-4 shadow-sm">
                    <div class="flex items-center gap-3">
                        <x-admin.avatar :name="$instructor->name" />
                        <form method="POST" action="{{ route('admin.settings.instructors.update', $instructor) }}" class="flex flex-1 items-center gap-2">
                            @csrf
                            @method('PUT')
                            <input name="name" required maxlength="100" aria-label="Emri i instruktores"
                                   value="{{ $bag->any() ? old('name', $instructor->name) : $instructor->name }}"
                                   @class(['field py-2 text-sm', 'field-error' => $bag->has('name')])>
                            <button type="submit" class="focus-ring shrink-0 rounded-full bg-sand px-4 py-2 text-sm font-semibold text-taupe-dark transition hover:bg-linen">Ruaj</button>
                        </form>
                    </div>
                    @foreach ($bag->all() as $message)
                        <p role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>
                    @endforeach
                    <div class="mt-3 flex items-center justify-between gap-2 text-sm">
                        <span class="flex items-center gap-2">
                            <x-admin.badge :tone="$instructor->is_active ? 'success' : 'neutral'">{{ $instructor->is_active ? 'Aktive' : 'Joaktive' }}</x-admin.badge>
                            <span class="text-taupe">{{ $instructor->active_slots_count }} {{ $instructor->active_slots_count === 1 ? 'klasë aktive' : 'klasa aktive' }}</span>
                        </span>
                        <form method="POST" action="{{ route('admin.settings.instructors.toggle', $instructor) }}">
                            @csrf
                            <button type="submit" @class(['focus-ring rounded px-1 font-semibold hover:underline', 'text-red-700' => $instructor->is_active, 'text-taupe-dark' => ! $instructor->is_active])>
                                {{ $instructor->is_active ? 'Çaktivizo' : 'Aktivizo' }}
                            </button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>

        <form method="POST" action="{{ route('admin.settings.instructors.store') }}" class="mt-3 flex flex-wrap items-start gap-2 rounded-3xl border border-dashed border-taupe/30 bg-cream p-4">
            @csrf
            <div class="min-w-56 flex-1">
                <label for="new-instructor" class="sr-only">Emri i instruktores së re</label>
                <input id="new-instructor" name="name" required maxlength="100" placeholder="Emri dhe mbiemri i instruktores së re"
                       value="{{ $newInstructorErrors->any() ? old('name') : '' }}"
                       @class(['field py-2.5', 'field-error' => $newInstructorErrors->has('name')])>
                @foreach ($newInstructorErrors->all() as $message)
                    <p role="alert" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                @endforeach
            </div>
            <button type="submit" class="focus-ring rounded-full bg-taupe px-5 py-2.5 text-sm font-semibold text-cream transition hover:bg-taupe-dark">Shto instruktoren</button>
        </form>
    </section>

    {{-- ============ Prices ============ --}}
    <section id="cmimet" class="mt-12 scroll-mt-28" aria-labelledby="cmimet-title">
        <h2 id="cmimet-title" class="font-display text-2xl">Çmimet</h2>
        <p class="mt-1 max-w-2xl text-sm text-taupe-dark">
            Çmimi i ri vlen vetëm për rezervimet e reja. Rezervimet ekzistuese mbeten me çmimin me të cilin janë bërë.
        </p>

        <ul class="mt-4 grid gap-3 md:grid-cols-3">
            @foreach ($packages as $package)
                @php
                    $bag = $errors->getBag('price-'.$package->id);
                @endphp
                <li class="rounded-3xl border border-linen bg-white p-5 shadow-sm">
                    <p class="font-display text-xl">{{ $package->name }}</p>
                    <p class="text-sm text-taupe">{{ $package->is_monthly ? ucfirst($weekdayNames($package->weekdays)) : 'Në çdo klasë' }}</p>
                    <form method="POST" action="{{ route('admin.settings.prices.update', $package) }}" class="mt-4 flex items-center gap-2">
                        @csrf
                        @method('PUT')
                        <div class="relative flex-1">
                            <input type="number" name="price" min="1" max="1000" step="0.5" required
                                   value="{{ $bag->any() ? old('price') : rtrim(rtrim(number_format($package->price_cents / 100, 2, '.', ''), '0'), '.') }}"
                                   aria-label="Çmimi për {{ $package->name }}"
                                   @class(['field py-2 pr-16 text-lg font-semibold', 'field-error' => $bag->has('price')])>
                            <span class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-sm text-taupe">€ / {{ $package->is_monthly ? 'muaj' : 'seancë' }}</span>
                        </div>
                        <button type="submit" class="focus-ring rounded-full bg-sand px-4 py-2.5 text-sm font-semibold text-taupe-dark transition hover:bg-linen">Ruaj</button>
                    </form>
                    @foreach ($bag->all() as $message)
                        <p role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>
                    @endforeach
                </li>
            @endforeach
        </ul>
    </section>
@endsection
