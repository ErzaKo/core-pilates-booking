<footer class="mt-16 border-t border-linen pt-6 text-center text-sm text-taupe-dark">
    <div class="flex flex-wrap items-center justify-center gap-x-6 gap-y-3">
        @if (config('studio.address'))
            <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode(config('studio.address').', Kosovo') }}"
               target="_blank" rel="noopener" class="focus-ring inline-flex items-center gap-2 rounded hover:text-espresso">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                {{ config('studio.address') }}
            </a>
        @endif

        @if (config('studio.phone'))
            <a href="tel:{{ \App\Support\PhoneNumber::normalize(config('studio.phone')) }}" class="focus-ring inline-flex items-center gap-2 rounded hover:text-espresso">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/></svg>
                {{ config('studio.phone') }}
            </a>
        @endif

        @if (config('studio.instagram'))
            <a href="https://instagram.com/{{ config('studio.instagram') }}" target="_blank" rel="noopener"
               class="focus-ring inline-flex items-center gap-2 rounded hover:text-espresso">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/></svg>
                {{ '@'.config('studio.instagram') }}
            </a>
        @endif
    </div>
    <p class="mt-4 text-xs text-taupe">© {{ now()->year }} Core Pilates Studio</p>
</footer>
