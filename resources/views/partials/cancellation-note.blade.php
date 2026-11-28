{{-- How to cancel: clients call the studio (no online cancellation). --}}
<p class="leading-relaxed">
    Nëse nuk mund të vini, ju lutem na njoftoni të paktën
    <strong>{{ config('booking.cancel_hours_before') }} orë para klasës</strong>@isset($deadline)
        (deri në {{ $deadline->translatedFormat('l, j F \n\ë H:i') }})@endisset
    @if (config('studio.phone'))
        duke telefonuar në
        <a href="tel:{{ \App\Support\PhoneNumber::normalize(config('studio.phone')) ?? preg_replace('/[^\d+]/', '', config('studio.phone')) }}" class="font-medium underline">{{ config('studio.phone') }}</a>.
    @else
        duke na telefonuar.
    @endif
</p>
