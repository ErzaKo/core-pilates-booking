@extends('layouts.public')

@section('title', 'Rezervimi u konfirmua')

@section('content')
    @php($slot = $booking->timeSlot)

    <h1 class="text-xl font-semibold">Rezervimi u konfirmua ✓</h1>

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

    <p class="mt-4">Ruajeni këtë faqe. Nëse nuk mund të vini, ju lutem na njoftoni.</p>
@endsection
