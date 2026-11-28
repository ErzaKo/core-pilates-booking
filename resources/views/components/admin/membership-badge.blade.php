@props(['membership'])

@php($status = $membership->displayStatus())

<x-admin.badge :tone="match ($status) {
    \App\Enums\MembershipStatus::Active => 'success',
    \App\Enums\MembershipStatus::Pending => 'warning',
    \App\Enums\MembershipStatus::Cancelled => 'danger',
    default => 'neutral',
}">{{ $status->label() }}</x-admin.badge>
