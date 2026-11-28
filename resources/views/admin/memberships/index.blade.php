@extends('layouts.admin')

@section('title', 'Pako mujore')

@php
    $formHasErrors = $errors->hasAny(['time_slot_id', 'starts_on', 'first_name', 'last_name', 'phone']);
@endphp

@section('content')
<div x-data="{ adding: @js($formHasErrors) }">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-taupe">3x & 2x në javë</p>
            <h1 class="mt-1 font-display text-3xl text-espresso sm:text-4xl">Pako mujore</h1>
        </div>
        <button type="button" @click="adding = !adding; if (adding) $nextTick(() => $refs.form.scrollIntoView({ block: 'start' }))"
                class="focus-ring inline-flex items-center gap-2 rounded-full bg-taupe px-5 py-2.5 text-sm font-semibold text-cream shadow-md shadow-taupe/20 transition hover:bg-taupe-dark">
            <svg class="h-4 w-4 transition" :class="adding && 'rotate-45'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Shto pako mujore
        </button>
    </div>

    {{-- New monthly package --}}
    <section x-ref="form" x-show="adding" x-cloak x-transition.opacity class="mt-6 scroll-mt-24 rounded-3xl border border-linen bg-white p-5 shadow-sm sm:p-6" aria-labelledby="new-membership">
        <h2 id="new-membership" class="font-display text-2xl">Pako e re</h2>

        <form method="POST" action="{{ route('admin.memberships.store') }}" class="mt-4 grid gap-4 sm:grid-cols-2">
            @csrf
            <div class="sm:col-span-2">
                <label for="time_slot_id" class="mb-1.5 block text-sm font-semibold">Orari</label>
                <select id="time_slot_id" name="time_slot_id" required @class(['field', 'field-error' => $errors->has('time_slot_id')])>
                    @foreach ($slots->groupBy(fn ($slot) => $slot->package->name) as $packageName => $packageSlots)
                        <optgroup label="{{ $packageName }}">
                            @foreach ($packageSlots as $slot)
                                <option value="{{ $slot->id }}" @selected(old('time_slot_id') == $slot->id)>
                                    {{ $slot->package->name }} · {{ $slot->startTime() }} · {{ $slot->instructor?->name }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="first_name" class="mb-1.5 block text-sm font-semibold">Emri</label>
                <input id="first_name" name="first_name" value="{{ old('first_name') }}" required @class(['field', 'field-error' => $errors->has('first_name')])>
            </div>
            <div>
                <label for="last_name" class="mb-1.5 block text-sm font-semibold">Mbiemri</label>
                <input id="last_name" name="last_name" value="{{ old('last_name') }}" required @class(['field', 'field-error' => $errors->has('last_name')])>
            </div>
            <div>
                <label for="phone" class="mb-1.5 block text-sm font-semibold">Telefoni</label>
                <input id="phone" name="phone" type="tel" inputmode="tel" placeholder="044 123 456" value="{{ old('phone') }}" required @class(['field', 'field-error' => $errors->has('phone')])>
            </div>
            <div>
                <label for="starts_on" class="mb-1.5 block text-sm font-semibold">Fillon më</label>
                <input id="starts_on" type="date" name="starts_on" value="{{ old('starts_on', today()->toDateString()) }}" required @class(['field', 'field-error' => $errors->has('starts_on')])>
            </div>

            <label class="flex items-center gap-2.5 rounded-2xl bg-cream px-4 py-3 text-sm font-medium sm:col-span-2">
                <input type="checkbox" name="paid" value="1" @checked(old('paid')) class="h-4 w-4 accent-taupe">
                E paguar tashmë (paguan tani në studio)
            </label>

            @if ($formHasErrors)
                <ul role="alert" class="space-y-0.5 text-sm text-red-700 sm:col-span-2">
                    @foreach (['time_slot_id', 'starts_on', 'first_name', 'last_name', 'phone'] as $field)
                        @error($field) <li>{{ $message }}</li> @enderror
                    @endforeach
                </ul>
            @endif

            <div class="flex gap-2 sm:col-span-2">
                <button type="submit" class="focus-ring rounded-full bg-taupe px-6 py-3 font-semibold text-cream transition hover:bg-taupe-dark">Shto pakon</button>
                <button type="button" @click="adding = false" class="focus-ring rounded-full px-4 py-3 font-semibold text-taupe hover:text-espresso">Anulo</button>
            </div>
        </form>
    </section>

    {{-- Filters --}}
    <nav class="-mx-4 mt-6 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0" aria-label="Filtro">
        <div class="flex gap-2">
            @foreach ($filters as $key => $label)
                @php
                    $active = $filter === $key;
                @endphp
                <a href="{{ route('admin.memberships.index', ['filter' => $key]) }}" @if ($active) aria-current="page" @endif
                   @class([
                       'focus-ring inline-flex shrink-0 items-center gap-2 rounded-full border px-4 py-2 text-sm font-semibold transition',
                       'border-taupe bg-taupe text-cream' => $active,
                       'border-linen bg-white text-taupe-dark hover:border-taupe' => ! $active,
                   ])>
                    {{ $label }}
                    <span @class(['rounded-full px-1.5 text-xs', 'bg-cream/20' => $active, 'bg-sand' => ! $active])>{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </div>
    </nav>

    {{-- List --}}
    @if ($memberships->isEmpty())
        <div class="mt-6 rounded-3xl border border-dashed border-linen p-10 text-center">
            <p class="font-display text-2xl text-espresso">Asnjë pako këtu</p>
            <p class="mt-1 text-sm text-taupe">Nuk ka pako në listën "{{ $filters[$filter] }}".</p>
        </div>
    @else
        <ul class="mt-6 grid gap-4 md:grid-cols-2">
            @foreach ($memberships as $membership)
                @php
                    $slot = $membership->timeSlot;
                    $pending = $membership->status === \App\Enums\MembershipStatus::Pending && ! $membership->hasEnded();
                @endphp
                <li class="flex flex-col rounded-3xl border border-linen bg-white p-5 shadow-sm">
                    <div class="flex items-start gap-3">
                        <x-admin.avatar :name="$membership->client->fullName()" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold">{{ $membership->client->fullName() }}</p>
                            <a href="tel:{{ $membership->client->phone }}" class="focus-ring rounded text-sm text-taupe underline-offset-2 hover:underline">{{ $membership->client->phone }}</a>
                        </div>
                        <x-admin.membership-badge :membership="$membership" />
                    </div>

                    <dl class="mt-4 grid grid-cols-2 gap-3 rounded-2xl bg-cream p-3 text-sm">
                        <div>
                            <dt class="text-xs text-taupe">Orari</dt>
                            <dd class="font-semibold">{{ $slot->package->name }} · {{ $slot->startTime() }}</dd>
                            <dd class="text-xs text-taupe-dark">{{ $slot->instructor?->name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-taupe">Periudha</dt>
                            <dd class="font-semibold">{{ $membership->starts_on->format('d.m') }} – {{ $membership->ends_on->format('d.m.Y') }}</dd>
                            <dd class="text-xs text-taupe-dark">{{ number_format($membership->price_cents / 100, 0) }}€</dd>
                        </div>
                    </dl>

                    @if ($membership->paidBy)
                        <p class="mt-2 text-xs text-taupe">Paguar {{ $membership->paid_at->format('d.m.Y') }}, konfirmuar nga {{ $membership->paidBy->name }}</p>
                    @endif

                    @if ($membership->status === \App\Enums\MembershipStatus::Cancelled)
                        <div class="mt-4 flex items-center justify-between gap-2 border-t border-linen/70 pt-4 text-sm">
                            <span class="text-taupe">
                                Anuluar {{ $membership->cancelled_at?->format('d.m.Y') }}@if ($membership->cancelledBy), nga {{ $membership->cancelledBy->name }}@endif
                            </span>
                            <form method="POST" action="{{ route('admin.memberships.destroy', $membership) }}"
                                  data-confirm="Të fshihet përgjithmonë pako e anuluar e {{ $membership->client->fullName() }}?" onsubmit="return confirm(this.dataset.confirm)">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="focus-ring inline-flex items-center gap-1 rounded px-1 font-semibold text-red-700 hover:underline">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3"/></svg>
                                    Fshi
                                </button>
                            </form>
                        </div>
                    @endif

                    @if ($membership->holdsSpot())
                        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-linen/70 pt-4">
                            @if ($pending)
                                <form method="POST" action="{{ route('admin.memberships.paid', $membership) }}">
                                    @csrf
                                    <button type="submit" class="focus-ring inline-flex items-center gap-1.5 rounded-full bg-taupe px-4 py-2 text-sm font-semibold text-cream transition hover:bg-taupe-dark">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>
                                        Shëno si e paguar
                                    </button>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('admin.memberships.renew', $membership) }}" x-data="{ paid: false }"
                                  class="inline-flex items-center gap-1 rounded-full border border-linen p-1">
                                @csrf
                                <button type="submit" class="focus-ring rounded-full px-3 py-1 text-sm font-semibold text-taupe-dark transition hover:bg-sand">Vazhdo 1 muaj</button>
                                <label class="flex cursor-pointer items-center gap-1.5 pr-3 text-xs text-taupe">
                                    <input type="checkbox" name="paid" value="1" class="h-3.5 w-3.5 accent-taupe"> e paguar
                                </label>
                            </form>

                            @unless ($membership->hasEnded())
                                <form method="POST" action="{{ route('admin.memberships.cancel', $membership) }}" class="ml-auto"
                                      data-confirm="Të anulohet pako e {{ $membership->client->fullName() }}?" onsubmit="return confirm(this.dataset.confirm)">
                                    @csrf
                                    <button type="submit" class="focus-ring rounded px-1 text-sm font-semibold text-red-700 hover:underline">Anulo</button>
                                </form>
                            @endunless
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</div>
@endsection
