@extends('layouts.admin')

@section('title', 'Pako mujore')

@section('content')
    <h1 class="text-xl font-semibold">Pako mujore</h1>

    <nav class="mt-4 flex flex-wrap gap-3 text-sm" aria-label="Filtro">
        @foreach ($filters as $key => $label)
            <a href="{{ route('admin.memberships.index', ['filter' => $key]) }}"
               @class(['underline', 'font-semibold' => $filter === $key])
               @if ($filter === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($memberships->isEmpty())
        <p class="mt-6">Nuk ka pako në këtë listë.</p>
    @else
        <table class="mt-6 w-full border-collapse bg-white text-sm">
            <thead>
                <tr class="border-b text-left">
                    <th class="p-2">Klientja</th>
                    <th class="p-2">Pako / ora</th>
                    <th class="p-2">Periudha</th>
                    <th class="p-2">Statusi</th>
                    <th class="p-2">Veprime</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($memberships as $membership)
                    @php($slot = $membership->timeSlot)
                    <tr class="border-b align-top">
                        <td class="p-2">
                            {{ $membership->client->fullName() }}<br>
                            <a href="tel:{{ $membership->client->phone }}" class="underline">{{ $membership->client->phone }}</a>
                        </td>
                        <td class="p-2">
                            {{ $slot->package->name }} · {{ $slot->startTime() }}<br>
                            {{ $slot->instructor?->name }}
                        </td>
                        <td class="p-2">
                            {{ $membership->starts_on->format('d.m.Y') }} – {{ $membership->ends_on->format('d.m.Y') }}<br>
                            {{ number_format($membership->price_cents / 100, 0) }}€
                        </td>
                        <td class="p-2">
                            {{ $membership->displayStatus()->label() }}
                            @if ($membership->paidBy)
                                <br><span class="text-gray-600">paguar {{ $membership->paid_at->format('d.m') }}, {{ $membership->paidBy->name }}</span>
                            @endif
                        </td>
                        <td class="space-y-1 p-2">
                            @if ($membership->status === \App\Enums\MembershipStatus::Pending && ! $membership->hasEnded())
                                <form method="POST" action="{{ route('admin.memberships.paid', $membership) }}">
                                    @csrf
                                    <button type="submit" class="underline">Shëno si e paguar</button>
                                </form>
                            @endif

                            @if ($membership->holdsSpot())
                                <form method="POST" action="{{ route('admin.memberships.renew', $membership) }}" class="flex items-center gap-2">
                                    @csrf
                                    <button type="submit" class="underline">Vazhdo 1 muaj</button>
                                    <label class="flex items-center gap-1"><input type="checkbox" name="paid" value="1"> e paguar</label>
                                </form>
                            @endif

                            @if ($membership->holdsSpot() && ! $membership->hasEnded())
                                <form method="POST" action="{{ route('admin.memberships.cancel', $membership) }}"
                                      data-confirm="Të anulohet pako e {{ $membership->client->fullName() }}?" onsubmit="return confirm(this.dataset.confirm)">
                                    @csrf
                                    <button type="submit" class="text-red-700 underline">Anulo</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <section class="mt-10 rounded border bg-white p-4" aria-labelledby="new-membership">
        <h2 id="new-membership" class="text-lg font-semibold">Shto pako mujore</h2>

        <form method="POST" action="{{ route('admin.memberships.store') }}" class="mt-3 grid gap-3 sm:grid-cols-2">
            @csrf
            <label class="text-sm">Orari
                <select name="time_slot_id" required class="block w-full rounded border px-2 py-1">
                    @foreach ($slots as $slot)
                        <option value="{{ $slot->id }}" @selected(old('time_slot_id') == $slot->id)>
                            {{ $slot->package->name }} · {{ $slot->startTime() }} · {{ $slot->instructor?->name }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm">Fillon më
                <input type="date" name="starts_on" value="{{ old('starts_on', today()->toDateString()) }}" required class="block w-full rounded border px-2 py-1">
            </label>
            <label class="text-sm">Emri <input name="first_name" value="{{ old('first_name') }}" required class="block w-full rounded border px-2 py-1"></label>
            <label class="text-sm">Mbiemri <input name="last_name" value="{{ old('last_name') }}" required class="block w-full rounded border px-2 py-1"></label>
            <label class="text-sm">Telefoni <input name="phone" type="tel" value="{{ old('phone') }}" required class="block w-full rounded border px-2 py-1"></label>
            <label class="flex items-center gap-2 self-end text-sm"><input type="checkbox" name="paid" value="1" @checked(old('paid'))> E paguar tashmë</label>

            @if ($errors->hasAny(['first_name', 'last_name', 'phone', 'starts_on', 'time_slot_id']))
                <ul role="alert" class="rounded border border-red-300 bg-red-50 p-3 text-sm sm:col-span-2">
                    @foreach (['time_slot_id', 'starts_on', 'first_name', 'last_name', 'phone'] as $field)
                        @error($field) <li>{{ $message }}</li> @enderror
                    @endforeach
                </ul>
            @endif

            <button type="submit" class="rounded bg-gray-900 px-4 py-2 text-white sm:col-span-2">Shto</button>
        </form>
    </section>
@endsection
