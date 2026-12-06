@extends('layouts.public')

@section('body')
<div class="relative min-h-screen overflow-hidden">
    {{-- Soft rings echoing the pilates ring in the logo --}}
    <svg class="pointer-events-none absolute -right-64 -top-52 h-[30rem] sm:-right-36 sm:-top-44 w-[30rem] rotate-12 text-ring/40" viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="4" aria-hidden="true"><ellipse cx="50" cy="50" rx="32" ry="42"/></svg>
    <svg class="pointer-events-none absolute -left-44 top-[34rem] hidden h-[26rem] w-[26rem] -rotate-12 text-ring/25 md:block" viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><ellipse cx="50" cy="50" rx="32" ry="42"/></svg>

    <main class="relative mx-auto max-w-2xl px-5 pb-12 pt-10 sm:px-8 sm:pt-14" x-data="booking(@js($booking))">

        <header class="text-center">
            <a href="{{ route('home') }}" class="focus-ring mx-auto block w-fit rounded-xl">
                <img src="{{ asset('images/logo.png') }}" alt="Core Pilates Studio" class="h-20 w-auto sm:h-24" width="1000" height="412">
            </a>
            <p class="mt-5 font-display text-lg italic text-taupe">Qetësi në hapësirë, fuqi në çdo lëvizje.</p>

            <h1 class="mt-10 font-display text-4xl leading-[1.1] text-espresso sm:text-5xl">
                Rezervoni vendin tuaj <span class="italic text-taupe">në reformer</span>
            </h1>
            <p class="mx-auto mt-4 max-w-md text-base leading-relaxed text-taupe-dark">
                Në tre hapa të shpejtë. Pa llogari dhe pa pagesë online, paguani në studio.
            </p>
            <ul class="mt-6 flex flex-wrap justify-center gap-2 text-sm text-taupe-dark">
                <li class="rounded-full border border-linen bg-white/60 px-3.5 py-1.5">Reformer Pilates</li>
                <li class="rounded-full border border-linen bg-white/60 px-3.5 py-1.5">8 vende për klasë</li>
                <li class="rounded-full border border-linen bg-white/60 px-3.5 py-1.5">50 minuta</li>
            </ul>
        </header>

        @error('booking')
            <div role="alert" x-init="$el.scrollIntoView({ block: 'center' })"
                 class="mt-10 flex gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-red-800">
                <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/></svg>
                <p>{{ $message }}</p>
            </div>
        @enderror

        <form method="POST" :action="action" action="{{ route('bookings.store') }}" class="mt-12 space-y-12" novalidate
              @if ($errors->hasAny(['first_name', 'last_name', 'phone']))
                  x-init="$nextTick(() => document.querySelector('[aria-invalid=true]')?.focus())"
              @endif>
            @csrf
            <x-spam-protection />
            <input type="hidden" name="package_id" :value="packageId">
            <input type="hidden" name="time_slot_id" :value="slot">
            <input type="hidden" name="date" :value="date" :disabled="isMonthly">

            {{-- Step 1: package --}}
            <fieldset class="min-w-0">
                <legend class="flex items-center gap-3 font-display text-2xl text-espresso">
                    <span class="grid h-8 w-8 place-items-center rounded-full bg-taupe font-sans text-sm font-semibold text-cream">1</span>
                    Zgjidhni paketën
                </legend>

                <div class="mt-5 grid gap-3 sm:grid-cols-3">
                    <template x-for="p in packages" :key="p.id">
                        <label class="group relative flex cursor-pointer flex-col rounded-3xl border bg-white/60 p-5 transition hover:-translate-y-0.5 hover:border-taupe/60 hover:shadow-lg hover:shadow-taupe/10 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-taupe has-[:focus-visible]:ring-offset-2 has-[:focus-visible]:ring-offset-cream"
                               :class="packageId === p.id ? 'border-taupe bg-white shadow-lg shadow-taupe/15' : 'border-linen'">
                            <input type="radio" name="ui_package" class="sr-only" :value="p.id"
                                   :checked="packageId === p.id" @change="choosePackage(p.id)">

                            <span class="flex items-start justify-between gap-2">
                                <span class="text-xs font-semibold uppercase tracking-wider"
                                      :class="p.monthly ? 'text-wood' : 'text-taupe'"
                                      x-text="p.monthly ? 'Pako mujore' : 'Pa angazhim'"></span>
                                <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full border transition"
                                      :class="packageId === p.id ? 'border-taupe bg-taupe' : 'border-linen'">
                                    <svg x-show="packageId === p.id" class="h-3 w-3 text-cream" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>
                                </span>
                            </span>

                            <span class="mt-4 font-display text-xl text-espresso" x-text="p.title"></span>
                            <span class="mt-1 text-sm text-taupe-dark" x-text="p.days"></span>

                            <span class="mt-auto pt-5">
                                <span class="font-display text-4xl text-espresso" x-text="p.price + '€'"></span>
                                <span class="text-sm text-taupe" x-text="'/ ' + p.unit"></span>
                                <span class="mt-1 block text-xs text-taupe" x-text="p.note"></span>
                            </span>
                        </label>
                    </template>
                </div>
            </fieldset>

            {{-- Step 2: class --}}
            <fieldset id="step-time" x-show="pkg" x-cloak class="min-w-0 scroll-mt-6"
                      x-transition:enter="transition duration-300" x-transition:enter-start="opacity-0 translate-y-2">
                <legend class="flex items-center gap-3 font-display text-2xl text-espresso">
                    <span class="grid h-8 w-8 place-items-center rounded-full bg-taupe font-sans text-sm font-semibold text-cream">2</span>
                    <span x-text="isMonthly ? 'Zgjidhni orarin tuaj' : 'Zgjidhni ditën dhe orën'"></span>
                </legend>

                {{-- Monthly: explain what is being reserved --}}
                <template x-if="isMonthly">
                    <p class="mt-5 rounded-2xl bg-sand p-4 text-sm leading-relaxed text-taupe-dark">
                        Klasa juaj: <strong class="text-espresso" x-text="pkg.days.toLowerCase()"></strong>,
                        në të njëjtën orë, për një muaj
                        <span x-show="monthly[packageId]?.period">(<span x-text="monthly[packageId]?.period"></span>)</span>.
                    </p>
                </template>

                {{-- Single: pick a day --}}
                <div x-show="!isMonthly" class="-mx-5 mt-5 overflow-x-auto px-5 pb-2 sm:mx-0 sm:px-0" role="group" aria-label="Dita">
                    <div class="flex gap-2">
                        <template x-for="d in days" :key="d.date">
                            <button type="button" @click="chooseDay(d.date)" :disabled="d.classes.length === 0"
                                    :aria-pressed="date === d.date"
                                    class="focus-ring flex min-w-[4.25rem] flex-col items-center rounded-2xl border px-3 py-3 transition disabled:cursor-not-allowed disabled:opacity-35"
                                    :class="date === d.date ? 'border-taupe bg-taupe text-cream shadow-md shadow-taupe/20' : 'border-linen bg-white/60 text-espresso hover:border-taupe/60'">
                                <span class="text-xs font-semibold uppercase tracking-wide" x-text="d.short"></span>
                                <span class="mt-1 font-display text-2xl leading-none" x-text="d.number"></span>
                                <span class="mt-1.5 h-1.5 w-1.5 rounded-full"
                                      :class="d.classes.length ? (date === d.date ? 'bg-ring' : 'bg-taupe') : 'bg-transparent'"></span>
                            </button>
                        </template>
                    </div>
                </div>
                <p x-show="!isMonthly && day" class="mt-4 text-sm font-medium text-taupe-dark" x-text="day?.long"></p>

                {{-- Classes --}}
                <div class="mt-4 grid gap-3" role="radiogroup" aria-label="Klasat e lira">
                    <template x-for="c in classes" :key="c.slot + (date ?? '')">
                        <label class="relative flex cursor-pointer items-center gap-4 rounded-3xl border bg-white/60 p-4 transition hover:border-taupe/60 hover:shadow-md hover:shadow-taupe/10 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-taupe has-[:focus-visible]:ring-offset-2 has-[:focus-visible]:ring-offset-cream"
                               :class="slot === c.slot ? 'border-taupe bg-white shadow-md shadow-taupe/15' : 'border-linen'">
                            <input type="radio" name="ui_class" class="sr-only" :value="c.slot"
                                   :checked="slot === c.slot" @change="chooseClass(c.slot)">

                            <span class="w-16 shrink-0 text-center">
                                <span class="block font-display text-2xl leading-none text-espresso" x-text="c.time"></span>
                                <span class="mt-1 block text-xs text-taupe" x-text="'deri ' + c.end"></span>
                            </span>

                            <span class="min-w-0 flex-1 border-l border-linen pl-4">
                                <span class="flex items-center gap-2">
                                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-ring text-[0.65rem] font-bold text-taupe-dark"
                                          x-text="initials(c.instructor)" aria-hidden="true"></span>
                                    <span class="truncate text-sm font-semibold text-espresso" x-text="c.instructor ?? 'Instruktore'"></span>
                                </span>

                                {{-- One dot per reformer: filled = free --}}
                                <span class="mt-2.5 flex items-center gap-1" aria-hidden="true">
                                    <template x-for="n in c.capacity" :key="n">
                                        <span class="h-1.5 w-1.5 rounded-full"
                                              :class="n <= c.free ? (c.free <= 2 ? 'bg-wood' : 'bg-taupe') : 'bg-linen'"></span>
                                    </template>
                                </span>
                                <span class="mt-1 block text-xs"
                                      :class="c.free <= 2 ? 'font-semibold text-wood' : 'text-taupe'"
                                      x-text="spotsLabel(c.free) + (isMonthly ? ' gjatë muajit' : '')"></span>
                            </span>

                            <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full border transition"
                                  :class="slot === c.slot ? 'border-taupe bg-taupe' : 'border-linen'">
                                <svg x-show="slot === c.slot" class="h-3 w-3 text-cream" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>
                            </span>
                        </label>
                    </template>
                </div>

                <div x-show="pkg && classes.length === 0" class="mt-4 rounded-3xl border border-dashed border-linen p-6 text-center text-sm text-taupe-dark">
                    <p class="font-display text-lg text-espresso">Nuk ka vende të lira</p>
                    <p class="mt-1" x-text="isMonthly ? 'Të gjitha oraret e kësaj pakoje janë plot për momentin.' : 'Provoni një ditë tjetër.'"></p>
                    @if (config('studio.phone'))
                        <p class="mt-2">Ose na telefononi: <a href="tel:{{ \App\Support\PhoneNumber::normalize(config('studio.phone')) }}" class="font-semibold underline">{{ config('studio.phone') }}</a></p>
                    @endif
                </div>
            </fieldset>

            {{-- Step 3: details --}}
            <fieldset id="step-details" x-show="chosen" x-cloak class="min-w-0 scroll-mt-6"
                      x-transition:enter="transition duration-300" x-transition:enter-start="opacity-0 translate-y-2">
                <legend class="flex items-center gap-3 font-display text-2xl text-espresso">
                    <span class="grid h-8 w-8 place-items-center rounded-full bg-taupe font-sans text-sm font-semibold text-cream">3</span>
                    Të dhënat tuaja
                </legend>

                {{-- Summary of the choice --}}
                <div class="relative mt-5 overflow-hidden rounded-3xl bg-espresso p-5 text-cream sm:p-6">
                    <svg class="pointer-events-none absolute -right-8 -top-10 h-44 w-44 text-ring/10" viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="7" aria-hidden="true"><ellipse cx="50" cy="50" rx="34" ry="42"/></svg>
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-ring" x-text="pkg?.title"></p>
                    <p class="mt-2 font-display text-2xl sm:text-3xl">
                        <span x-text="isMonthly ? pkg?.days : day?.long"></span>
                    </p>
                    <p class="mt-1 text-cream/80">
                        <span x-text="chosen?.time + ' – ' + chosen?.end"></span> ·
                        <span x-text="chosen?.instructor"></span>
                    </p>
                    <div class="mt-5 flex items-end justify-between border-t border-cream/15 pt-4">
                        <span class="text-sm text-cream/70">Paguani në studio</span>
                        <span><span class="font-display text-3xl" x-text="pkg?.price + '€'"></span><span class="text-sm text-cream/70" x-text="' / ' + pkg?.unit"></span></span>
                    </div>
                </div>

                <div class="mt-6 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="first_name" class="mb-1.5 block text-sm font-semibold text-espresso">Emri</label>
                        <input id="first_name" name="first_name" type="text" value="{{ old('first_name') }}" required autocomplete="given-name"
                               @class(['field', 'field-error' => $errors->has('first_name')])
                               @error('first_name') aria-invalid="true" aria-describedby="first_name-error" @enderror>
                        @error('first_name') <p id="first_name-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="last_name" class="mb-1.5 block text-sm font-semibold text-espresso">Mbiemri</label>
                        <input id="last_name" name="last_name" type="text" value="{{ old('last_name') }}" required autocomplete="family-name"
                               @class(['field', 'field-error' => $errors->has('last_name')])
                               @error('last_name') aria-invalid="true" aria-describedby="last_name-error" @enderror>
                        @error('last_name') <p id="last_name-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="phone" class="mb-1.5 block text-sm font-semibold text-espresso">Numri i telefonit</label>
                        <input id="phone" name="phone" type="tel" inputmode="tel" value="{{ old('phone') }}" required autocomplete="tel" placeholder="044 123 456"
                               @class(['field', 'field-error' => $errors->has('phone')])
                               aria-describedby="phone-hint @error('phone') phone-error @enderror"
                               @error('phone') aria-invalid="true" @enderror>
                        <p id="phone-hint" class="mt-1.5 text-xs text-taupe">Do t'ju kontaktojmë vetëm nëse ka ndryshime në klasë.</p>
                        @error('phone') <p id="phone-error" class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>
                </div>

                <button type="submit"
                        class="focus-ring group mt-6 flex w-full items-center justify-center gap-3 rounded-full bg-taupe px-6 py-4 text-base font-semibold text-cream shadow-lg shadow-taupe/25 transition hover:bg-taupe-dark active:scale-[0.99]">
                    <span x-text="isMonthly ? 'Rezervo pakon mujore' : 'Konfirmo rezervimin'">Konfirmo rezervimin</span>
                    <svg class="h-5 w-5 transition group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                </button>
                <p class="mt-3 text-center text-xs text-taupe">
                    Nëse nuk mund të vini, na njoftoni të paktën {{ config('booking.cancel_hours_before') }} orë para klasës.
                </p>
                <p class="mt-2 flex items-start justify-center gap-1.5 text-center text-xs text-taupe/80">
                    <svg class="mt-px h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                    Emri dhe numri juaj përdoren vetëm nga studio për këtë rezervim dhe nuk ndahen me askënd.
                </p>
            </fieldset>
        </form>

        @include('partials.studio-gallery')

        @include('partials.public-footer')
    </main>
</div>
@endsection
