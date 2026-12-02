@extends('layouts.admin')

@section('title', 'Orari ditor')

@section('content')
    @php
        $isToday = $date->isToday();
        $booked = $sessions->sum('takenSpots');
        $free = $sessions->sum('freeSpots');
    @endphp

    @include('admin.partials.week-overview')

    {{-- Date header + navigation --}}
    <div class="mt-10 flex flex-wrap items-end justify-between gap-4 border-t border-linen pt-8">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-taupe">{{ $isToday ? 'Sot' : 'Orari ditor' }}</p>
            <h1 class="mt-1 font-display text-3xl text-espresso sm:text-4xl">{{ ucfirst($date->translatedFormat('l, j F Y')) }}</h1>
        </div>

        <nav class="flex items-center gap-2" aria-label="Zgjidh ditën">
            <a href="{{ route('admin.dashboard', ['data' => $date->copy()->subDay()->toDateString()]) }}"
               class="focus-ring grid h-10 w-10 place-items-center rounded-full border border-linen bg-white text-taupe-dark transition hover:border-taupe" aria-label="Dita para">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg>
            </a>
            <a href="{{ route('admin.dashboard') }}"
               @class(['focus-ring rounded-full border px-4 py-2 text-sm font-semibold transition', 'border-taupe bg-taupe text-cream' => $isToday, 'border-linen bg-white text-taupe-dark hover:border-taupe' => ! $isToday])>Sot</a>
            <a href="{{ route('admin.dashboard', ['data' => $date->copy()->addDay()->toDateString()]) }}"
               class="focus-ring grid h-10 w-10 place-items-center rounded-full border border-linen bg-white text-taupe-dark transition hover:border-taupe" aria-label="Dita pas">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
            </a>
            <form method="GET" action="{{ route('admin.dashboard') }}">
                <input type="date" name="data" value="{{ $date->toDateString() }}" onchange="this.form.submit()" aria-label="Zgjidh datën"
                       class="focus-ring h-10 rounded-full border border-linen bg-white px-3 text-sm text-taupe-dark">
            </form>
        </nav>
    </div>

    @if ($sessions->isNotEmpty())
        {{-- Day summary --}}
        <dl class="mt-6 grid grid-cols-3 gap-3">
            @foreach ([['Klasa', $sessions->count()], ['Të rezervuara', $booked], ['Vende të lira', $free]] as [$label, $value])
                <div class="rounded-2xl border border-linen bg-white/70 px-4 py-3">
                    <dt class="text-xs font-medium text-taupe">{{ $label }}</dt>
                    <dd class="mt-0.5 font-display text-2xl text-espresso">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    @endif

    <div class="mt-6 space-y-4">
        @forelse ($sessions as $session)
            @php
                $slot = $session->timeSlot;
                $slotMembers = $members->get($slot->id, collect());
                $slotBookings = $bookings->get($slot->id, collect());
                $slotCancelled = $cancelled->get($slot->id, collect());
                $started = $session->hasStarted();
                $formOpen = (int) old('time_slot_id') === $slot->id && $errors->hasAny(['first_name', 'last_name', 'phone']);
            @endphp

            <section x-data="{ adding: @js($formOpen) }" aria-labelledby="class-{{ $slot->id }}"
                     @class(['rounded-3xl border bg-white p-4 shadow-sm sm:p-5', 'border-linen' => ! $started, 'border-linen/60 opacity-80' => $started])>

                {{-- Class header --}}
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-4">
                        <div class="text-center">
                            <h2 id="class-{{ $slot->id }}" class="font-display text-3xl leading-none text-espresso">{{ $slot->startTime() }}</h2>
                            <p class="mt-1 text-xs text-taupe">deri {{ $session->endsAt->format('H:i') }}</p>
                        </div>
                        <div class="border-l border-linen pl-4">
                            <p class="font-semibold">{{ $slot->instructor?->name ?? 'Pa instruktore' }}</p>
                            <div class="mt-1 flex flex-wrap gap-1.5">
                                <x-admin.badge>{{ $slot->package->name }}</x-admin.badge>
                                @if ($started) <x-admin.badge>Ka filluar</x-admin.badge> @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex w-full items-center justify-between gap-3 rounded-2xl bg-cream px-3 py-2 sm:block sm:w-auto sm:bg-transparent sm:p-0 sm:text-right">
                        <p class="text-sm"><span class="font-semibold">{{ $session->takenSpots }}/{{ $slot->capacity }}</span> <span class="text-taupe">të zëna</span></p>
                        <div class="flex items-center gap-3 sm:block">
                            <div class="flex gap-1 sm:mt-1.5 sm:justify-end" aria-hidden="true">
                                @for ($i = 1; $i <= $slot->capacity; $i++)
                                    <span @class(['h-2 w-3 rounded-full sm:w-4', 'bg-taupe' => $i <= $session->takenSpots, 'bg-linen' => $i > $session->takenSpots])></span>
                                @endfor
                            </div>
                            <p @class(['text-xs font-semibold sm:mt-1', 'text-wood' => $session->freeSpots <= 2, 'text-taupe' => $session->freeSpots > 2])>
                                {{ $session->isFull() ? 'Plot' : $session->freeSpots.' të lira' }}
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Who is in the class --}}
                @if ($slotMembers->isEmpty() && $slotBookings->isEmpty())
                    <p class="mt-4 rounded-2xl bg-cream px-4 py-3 text-sm text-taupe">Askush nuk ka rezervuar ende.</p>
                @else
                    <ul class="mt-4 divide-y divide-linen/70 border-t border-linen/70">
                        @foreach ($slotMembers as $membership)
                            <li class="flex items-center gap-3 py-3">
                                <x-admin.avatar :name="$membership->client->fullName()" />
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-semibold">{{ $membership->client->fullName() }}</p>
                                    <a href="tel:{{ $membership->client->phone }}" class="focus-ring rounded text-sm text-taupe underline-offset-2 hover:underline">{{ $membership->client->phone }}</a>
                                </div>
                                <div class="flex flex-col items-end gap-1">
                                    <x-admin.badge tone="strong">Mujore</x-admin.badge>
                                    <x-admin.membership-badge :membership="$membership" />
                                </div>
                            </li>
                        @endforeach

                        @foreach ($slotBookings as $booking)
                            <li class="flex items-center gap-3 py-3">
                                <x-admin.avatar :name="$booking->client->fullName()" />
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-semibold">{{ $booking->client->fullName() }}</p>
                                    <p class="text-sm text-taupe">
                                        <a href="tel:{{ $booking->client->phone }}" class="focus-ring rounded underline-offset-2 hover:underline">{{ $booking->client->phone }}</a>
                                        · {{ $booking->createdBy ? 'shtuar nga '.$booking->createdBy->name : 'online' }}
                                    </p>
                                </div>
                                <div class="flex flex-col items-end gap-1">
                                    <x-admin.badge>Seancë</x-admin.badge>
                                    @unless ($started)
                                        <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}"
                                              data-confirm="Të anulohet rezervimi i {{ $booking->client->fullName() }}?" onsubmit="return confirm(this.dataset.confirm)">
                                            @csrf
                                            <button type="submit" class="focus-ring rounded px-1 text-xs font-semibold text-red-700 hover:underline">Anulo</button>
                                        </form>
                                    @endunless
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif

                {{-- Cancelled --}}
                @if ($slotCancelled->isNotEmpty())
                    <details class="group mt-2 text-sm">
                        <summary class="focus-ring inline-flex cursor-pointer list-none items-center gap-1 rounded text-taupe hover:text-espresso">
                            <svg class="h-3.5 w-3.5 transition group-open:rotate-90" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                            Të anuluara ({{ $slotCancelled->count() }})
                        </summary>
                        <ul class="mt-2 space-y-1.5 rounded-2xl bg-cream p-3">
                            @foreach ($slotCancelled as $booking)
                                <li class="flex flex-wrap items-center gap-x-2 text-taupe-dark">
                                    <span class="font-medium text-espresso line-through decoration-taupe/40">{{ $booking->client->fullName() }}</span>
                                    <span>{{ $booking->cancelled_at->format('d.m H:i') }}</span>
                                    @if ($booking->cancelled_late) <x-admin.badge tone="warning">vonë</x-admin.badge> @endif
                                    @if ($booking->cancelledBy) <span class="text-xs">nga {{ $booking->cancelledBy->name }}</span> @endif
                                    <form method="POST" action="{{ route('admin.bookings.destroy', $booking) }}" class="ml-auto"
                                          data-confirm="Të fshihet përgjithmonë rezervimi i anuluar i {{ $booking->client->fullName() }}?" onsubmit="return confirm(this.dataset.confirm)">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="focus-ring inline-flex items-center gap-1 rounded px-1 text-xs font-semibold text-red-700 hover:underline"
                                                aria-label="Fshi rezervimin e anuluar të {{ $booking->client->fullName() }}">
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3"/></svg>
                                            Fshi
                                        </button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endif

                {{-- Add a booking (e.g. someone called) --}}
                @if (! $started && ! $session->isFull())
                    <div class="mt-3">
                        <button type="button" x-show="!adding" @click="adding = true; $nextTick(() => $refs.first.focus())"
                                class="focus-ring inline-flex items-center gap-1.5 rounded-full border border-dashed border-taupe/40 px-4 py-2 text-sm font-semibold text-taupe transition hover:border-taupe hover:text-espresso">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                            Shto rezervim
                        </button>

                        <form x-show="adding" x-cloak method="POST" action="{{ route('admin.bookings.store') }}"
                              class="rounded-2xl bg-cream p-4">
                            @csrf
                            <input type="hidden" name="time_slot_id" value="{{ $slot->id }}">
                            <input type="hidden" name="date" value="{{ $date->toDateString() }}">
                            <p class="mb-3 text-sm font-semibold">Rezervim i ri për {{ $slot->startTime() }}</p>
                            <div class="grid gap-3 sm:grid-cols-3">
                                <input x-ref="first" name="first_name" placeholder="Emri" aria-label="Emri" required autocomplete="off"
                                       value="{{ $formOpen ? old('first_name') : '' }}" @class(['field py-2.5', 'field-error' => $formOpen && $errors->has('first_name')])>
                                <input name="last_name" placeholder="Mbiemri" aria-label="Mbiemri" required autocomplete="off"
                                       value="{{ $formOpen ? old('last_name') : '' }}" @class(['field py-2.5', 'field-error' => $formOpen && $errors->has('last_name')])>
                                <input name="phone" type="tel" inputmode="tel" placeholder="044 123 456" aria-label="Telefoni" required autocomplete="off"
                                       value="{{ $formOpen ? old('phone') : '' }}" @class(['field py-2.5', 'field-error' => $formOpen && $errors->has('phone')])>
                            </div>
                            @if ($formOpen)
                                <ul role="alert" class="mt-2 space-y-0.5 text-sm text-red-700">
                                    @foreach (['first_name', 'last_name', 'phone'] as $field)
                                        @error($field) <li>{{ $message }}</li> @enderror
                                    @endforeach
                                </ul>
                            @endif
                            <div class="mt-3 flex gap-2">
                                <button type="submit" class="focus-ring rounded-full bg-taupe px-5 py-2 text-sm font-semibold text-cream transition hover:bg-taupe-dark">Rezervo</button>
                                <button type="button" @click="adding = false" class="focus-ring rounded-full px-4 py-2 text-sm font-semibold text-taupe hover:text-espresso">Anulo</button>
                            </div>
                        </form>
                    </div>
                @endif
            </section>
        @empty
            <div class="rounded-3xl border border-dashed border-linen p-10 text-center">
                <p class="font-display text-2xl text-espresso">Nuk ka klasa në këtë ditë.</p>
                <p class="mt-1 text-sm text-taupe">Zgjidhni një ditë tjetër me shigjetat lart.</p>
            </div>
        @endforelse
    </div>

    {{-- The public booking link, ready to share (WhatsApp, Instagram bio) --}}
    <section class="mt-10 rounded-3xl border border-linen bg-sand/60 p-5" aria-labelledby="share-title"
             x-data="{ copied: false, copy() { navigator.clipboard?.writeText($refs.link.value).then(() => { this.copied = true; setTimeout(() => this.copied = false, 2500) }) ?? $refs.link.select() } }">
        <h2 id="share-title" class="font-display text-xl">Linku për klientet</h2>
        <p class="mt-1 text-sm text-taupe-dark">Dërgojeni në WhatsApp ose vendoseni në bio të Instagramit.</p>
        <div class="mt-3 flex flex-wrap gap-2">
            <label for="booking-link" class="sr-only">Linku i rezervimeve</label>
            <input id="booking-link" x-ref="link" readonly value="{{ route('home') }}" @focus="$el.select()"
                   class="field min-w-0 flex-1 py-2.5 text-sm">
            <button type="button" @click="copy()"
                    class="focus-ring inline-flex items-center gap-1.5 rounded-full bg-taupe px-4 py-2.5 text-sm font-semibold text-cream transition hover:bg-taupe-dark">
                <svg x-show="!copied" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a1 1 0 0 1 1-1h10"/></svg>
                <svg x-show="copied" x-cloak class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>
                <span x-text="copied ? 'U kopjua!' : 'Kopjo linkun'">Kopjo linkun</span>
            </button>
            <a href="{{ route('home') }}" target="_blank" rel="noopener"
               class="focus-ring rounded-full border border-linen bg-white px-4 py-2.5 text-sm font-semibold text-taupe-dark transition hover:border-taupe">Hap faqen</a>
        </div>
    </section>
@endsection
