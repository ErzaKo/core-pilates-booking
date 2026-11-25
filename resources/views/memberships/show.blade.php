@extends('layouts.public')

@section('title', 'Pako mujore e rezervuar')

@section('content')
    @php($slot = $membership->timeSlot)

    @if ($membership->status === \App\Enums\MembershipStatus::Cancelled)
        <h1 class="text-xl font-semibold">Kjo pako mujore është anuluar</h1>
    @else
        <h1 class="text-xl font-semibold">Vendi juaj u rezervua ✓</h1>
    @endif

    <dl class="mt-4 space-y-2">
        <div><dt class="inline font-medium">Emri:</dt> <dd class="inline">{{ $membership->client->fullName() }}</dd></div>
        <div><dt class="inline font-medium">Pako:</dt> <dd class="inline">{{ $slot->package->name }}</dd></div>
        <div>
            <dt class="inline font-medium">Ditët:</dt>
            <dd class="inline">
                {{ collect($slot->package->weekdays)->map(fn ($day) => now()->isoWeekday($day)->translatedFormat('l'))->implode(', ') }}
            </dd>
        </div>
        <div><dt class="inline font-medium">Ora:</dt> <dd class="inline">{{ $slot->startTime() }}</dd></div>
        @if ($slot->instructor)
            <div><dt class="inline font-medium">Instruktorja:</dt> <dd class="inline">{{ $slot->instructor->name }}</dd></div>
        @endif
        <div>
            <dt class="inline font-medium">Periudha:</dt>
            <dd class="inline">{{ $membership->starts_on->translatedFormat('j F') }} – {{ $membership->ends_on->translatedFormat('j F Y') }}</dd>
        </div>
        <div><dt class="inline font-medium">Çmimi:</dt> <dd class="inline">{{ number_format($membership->price_cents / 100, 0) }}€ / muaj, paguhet në studio</dd></div>
        <div><dt class="inline font-medium">Statusi:</dt> <dd class="inline">{{ $membership->status->label() }}</dd></div>
    </dl>

    @if ($membership->status === \App\Enums\MembershipStatus::Pending)
        <p class="mt-4">Vendi juaj konfirmohet pasi të bëni pagesën në studio.</p>
    @endif

    @if (in_array($membership->status, \App\Enums\MembershipStatus::holdingSpot(), true))
        @include('partials.cancellation-note')
    @endif
@endsection
