@extends('layouts.admin')

@section('title', 'Orari ditor')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-semibold">{{ ucfirst($date->translatedFormat('l, j F Y')) }}</h1>

        <nav class="flex items-center gap-3 text-sm">
            <a href="{{ route('admin.dashboard', ['data' => $date->copy()->subDay()->toDateString()]) }}" class="underline">← Dita para</a>
            <a href="{{ route('admin.dashboard') }}" class="underline">Sot</a>
            <a href="{{ route('admin.dashboard', ['data' => $date->copy()->addDay()->toDateString()]) }}" class="underline">Dita pas →</a>
            <form method="GET" action="{{ route('admin.dashboard') }}">
                <input type="date" name="data" value="{{ $date->toDateString() }}" onchange="this.form.submit()" class="rounded border px-2 py-1" aria-label="Zgjidh datën">
            </form>
        </nav>
    </div>

    @forelse ($sessions as $session)
        @php
            $slot = $session->timeSlot;
            $slotMembers = $members->get($slot->id, collect());
            $slotBookings = $bookings->get($slot->id, collect());
            $slotCancelled = $cancelled->get($slot->id, collect());
        @endphp

        <section class="mt-6 rounded border bg-white p-4" aria-labelledby="class-{{ $slot->id }}">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 id="class-{{ $slot->id }}" class="text-lg font-semibold">
                    {{ $slot->startTime() }} · {{ $slot->instructor?->name ?? 'Pa instruktore' }}
                </h2>
                <p class="text-sm">
                    {{ $session->takenSpots }}/{{ $slot->capacity }} të zëna ·
                    <strong>{{ $session->freeSpots }} të lira</strong>
                    · {{ $slot->package->name }}
                </p>
            </div>

            @if ($slotMembers->isEmpty() && $slotBookings->isEmpty())
                <p class="mt-3 text-sm text-gray-600">Askush nuk ka rezervuar ende.</p>
            @else
                <ul class="mt-3 divide-y">
                    @foreach ($slotMembers as $membership)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                            <span>
                                {{ $membership->client->fullName() }}
                                <a href="tel:{{ $membership->client->phone }}" class="text-sm underline">{{ $membership->client->phone }}</a>
                                <span class="text-sm">· Mujore ({{ $membership->status->label() }})</span>
                            </span>
                            <a href="{{ route('admin.memberships.index', ['filter' => $membership->status->value]) }}" class="text-sm underline">Shiko pakon</a>
                        </li>
                    @endforeach

                    @foreach ($slotBookings as $booking)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                            <span>
                                {{ $booking->client->fullName() }}
                                <a href="tel:{{ $booking->client->phone }}" class="text-sm underline">{{ $booking->client->phone }}</a>
                                <span class="text-sm">· Seancë ({{ $booking->createdBy ? 'shtuar nga '.$booking->createdBy->name : 'online' }})</span>
                            </span>
                            @unless ($session->hasStarted())
                                <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}"
                                      data-confirm="Të anulohet rezervimi i {{ $booking->client->fullName() }}?" onsubmit="return confirm(this.dataset.confirm)">
                                    @csrf
                                    <button type="submit" class="text-sm text-red-700 underline">Anulo</button>
                                </form>
                            @endunless
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($slotCancelled->isNotEmpty())
                <details class="mt-2 text-sm">
                    <summary>Të anuluara ({{ $slotCancelled->count() }})</summary>
                    <ul class="mt-1">
                        @foreach ($slotCancelled as $booking)
                            <li>
                                {{ $booking->client->fullName() }} ·
                                {{ $booking->cancelled_at->format('d.m H:i') }}
                                @if ($booking->cancelled_late) <strong>· vonë</strong> @endif
                                @if ($booking->cancelledBy) · nga {{ $booking->cancelledBy->name }} @endif
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endif

            @if (! $session->hasStarted() && ! $session->isFull())
                <details class="mt-3">
                    <summary class="cursor-pointer text-sm font-medium">+ Shto rezervim (seancë)</summary>
                    <form method="POST" action="{{ route('admin.bookings.store') }}" class="mt-2 flex flex-wrap items-end gap-2">
                        @csrf
                        <input type="hidden" name="time_slot_id" value="{{ $slot->id }}">
                        <input type="hidden" name="date" value="{{ $date->toDateString() }}">
                        <label class="text-sm">Emri <input name="first_name" required class="block rounded border px-2 py-1"></label>
                        <label class="text-sm">Mbiemri <input name="last_name" required class="block rounded border px-2 py-1"></label>
                        <label class="text-sm">Telefoni <input name="phone" type="tel" required class="block rounded border px-2 py-1"></label>
                        <button type="submit" class="rounded bg-gray-900 px-3 py-1.5 text-sm text-white">Rezervo</button>
                    </form>
                </details>
            @endif
        </section>
    @empty
        <p class="mt-6">Nuk ka klasa në këtë ditë.</p>
    @endforelse

    @if ($errors->hasAny(['first_name', 'last_name', 'phone']))
        <ul role="alert" class="mt-4 rounded border border-red-300 bg-red-50 p-3 text-sm">
            @foreach (['first_name', 'last_name', 'phone'] as $field)
                @error($field) <li>{{ $message }}</li> @enderror
            @endforeach
        </ul>
    @endif
@endsection
