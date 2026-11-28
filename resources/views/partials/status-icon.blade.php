@if ($ok)
    <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-sand text-taupe">
        <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>
    </span>
@else
    <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-red-50 text-red-700">
        <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
    </span>
@endif
