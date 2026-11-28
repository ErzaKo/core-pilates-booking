@extends('layouts.confirmation')

@php
    $slot = $membership->timeSlot;
    $cancelled = $membership->status === \App\Enums\MembershipStatus::Cancelled;
    $days = collect($slot->package->weekdays)->map(fn ($day) => now()->isoWeekday($day)->translatedFormat('l'))->implode(', ');
@endphp

@section('title', ($cancelled ? 'Pako mujore e anuluar' : 'Pako mujore e rezervuar').' · Core Pilates Studio')

@section('status-icon')
    @include('partials.status-icon', ['ok' => ! $cancelled])
@endsection

@section('heading')
    {{ $cancelled ? 'Kjo pako mujore është anuluar' : 'Vendi juaj u rezervua' }}
@endsection

@section('subheading')
    @unless ($cancelled)
        Mirë se vini, {{ $membership->client->first_name }}!
    @endunless
@endsection

@section('details')
    @include('partials.confirmation-row', ['label' => 'Emri', 'value' => $membership->client->fullName()])
    @include('partials.confirmation-row', ['label' => 'Pako', 'value' => $slot->package->name])
    @include('partials.confirmation-row', ['label' => 'Ditët', 'value' => $days])
    @include('partials.confirmation-row', ['label' => 'Ora', 'value' => $slot->startTime()])
    @if ($slot->instructor)
        @include('partials.confirmation-row', ['label' => 'Instruktorja', 'value' => $slot->instructor->name])
    @endif
    @include('partials.confirmation-row', ['label' => 'Periudha', 'value' => $membership->starts_on->translatedFormat('j F').' – '.$membership->ends_on->translatedFormat('j F Y')])
    @include('partials.confirmation-row', ['label' => 'Çmimi', 'value' => number_format($membership->price_cents / 100, 0).'€ / muaj, paguhet në studio'])
    @include('partials.confirmation-row', ['label' => 'Statusi', 'value' => $membership->status->label()])
@endsection

@section('notes')
    @if ($membership->status === \App\Enums\MembershipStatus::Pending)
        <p class="rounded-2xl bg-sand px-4 py-3 font-medium text-espresso">Vendi juaj konfirmohet pasi të bëni pagesën në studio.</p>
    @endif

    @if ($membership->holdsSpot())
        @include('partials.cancellation-note')
    @endif
@endsection
