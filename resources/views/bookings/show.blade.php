@extends('layouts.confirmation')

@php($slot = $booking->timeSlot)

@section('title', ($booking->isCancelled() ? 'Rezervimi u anulua' : 'Rezervimi u konfirmua').' · Core Pilates Studio')

@section('status-icon')
    @include('partials.status-icon', ['ok' => ! $booking->isCancelled()])
@endsection

@section('heading')
    {{ $booking->isCancelled() ? 'Ky rezervim është anuluar' : 'Rezervimi u konfirmua' }}
@endsection

@section('subheading')
    @unless ($booking->isCancelled())
        Shihemi në studio, {{ $booking->client->first_name }}!
    @endunless
@endsection

@section('details')
    @include('partials.confirmation-row', ['label' => 'Emri', 'value' => $booking->client->fullName()])
    @include('partials.confirmation-row', ['label' => 'Klasa', 'value' => 'Reformer Pilates'])
    @include('partials.confirmation-row', ['label' => 'Data', 'value' => ucfirst($booking->date->translatedFormat('l, j F Y'))])
    @include('partials.confirmation-row', ['label' => 'Ora', 'value' => $slot->startTime().' – '.$booking->startsAt()->addMinutes($slot->duration_minutes)->format('H:i')])
    @if ($slot->instructor)
        @include('partials.confirmation-row', ['label' => 'Instruktorja', 'value' => $slot->instructor->name])
    @endif
    @include('partials.confirmation-row', ['label' => 'Çmimi', 'value' => number_format($booking->price_cents / 100, 0).'€, paguhet në studio'])
@endsection

@section('notes')
    @unless ($booking->isCancelled())
        <p class="rounded-2xl bg-sand px-4 py-3 font-medium text-espresso">Ruajeni këtë faqe (p.sh. me një screenshot).</p>
        @include('partials.cancellation-note', ['deadline' => $booking->cancellationDeadline()])
    @endunless
@endsection
