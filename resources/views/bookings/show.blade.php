@extends('layouts.public')

@section('title', $booking->isCancelled() ? 'Rezervimi u anulua' : 'Rezervimi u konfirmua')

@section('content')
    @php($slot = $booking->timeSlot)

    @if ($booking->isCancelled())
        <h1 class="text-xl font-semibold">Ky rezervim është anuluar</h1>
    @else
        <h1 class="text-xl font-semibold">Rezervimi u konfirmua ✓</h1>
    @endif

    <dl class="mt-4 space-y-2">
        <div><dt class="inline font-medium">Emri:</dt> <dd class="inline">{{ $booking->client->fullName() }}</dd></div>
        <div><dt class="inline font-medium">Klasa:</dt> <dd class="inline">Reformer Pilates</dd></div>
        <div><dt class="inline font-medium">Data:</dt> <dd class="inline">{{ $booking->date->translatedFormat('l, j F Y') }}</dd></div>
        <div><dt class="inline font-medium">Ora:</dt> <dd class="inline">{{ $slot->startTime() }}</dd></div>
        @if ($slot->instructor)
            <div><dt class="inline font-medium">Instruktorja:</dt> <dd class="inline">{{ $slot->instructor->name }}</dd></div>
        @endif
        <div><dt class="inline font-medium">Çmimi:</dt> <dd class="inline">{{ number_format($booking->price_cents / 100, 0) }}€, paguhet në studio</dd></div>
    </dl>

    @unless ($booking->isCancelled())
        <p class="mt-4">Ruajeni këtë faqe.</p>
        @include('partials.cancellation-note', ['deadline' => $booking->cancellationDeadline()])
    @endunless
@endsection
