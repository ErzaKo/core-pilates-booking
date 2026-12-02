{{-- The coming week at a glance: how full each day is + every single-session booking. --}}
<section aria-labelledby="week-title">
    <div class="flex items-baseline justify-between gap-3">
        <h2 id="week-title" class="text-xs font-semibold uppercase tracking-[0.2em] text-taupe">Java në vazhdim</h2>
        <p class="text-xs text-taupe">Shtypni një ditë për ta hapur</p>
    </div>

    {{-- Day strip --}}
    <div class="-mx-4 mt-3 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0">
        <ol class="grid min-w-[42rem] grid-cols-7 gap-2 sm:min-w-0">
            @foreach ($week as $day)
                @php
                    $selected = $day['date']->isSameDay($date);
                    $percent = $day['capacity'] > 0 ? (int) round($day['taken'] / $day['capacity'] * 100) : 0;
                    $label = match (true) {
                        $day['date']->isToday() => 'Sot',
                        $day['date']->isTomorrow() => 'Nesër',
                        default => ucfirst($day['date']->translatedFormat('D')),
                    };
                @endphp
                <li>
                    <a href="{{ route('admin.dashboard', ['data' => $day['date']->toDateString()]) }}"
                       @if ($selected) aria-current="date" @endif
                       aria-label="{{ ucfirst($day['date']->translatedFormat('l, j F')) }}: {{ $day['classes'] ? $day['taken'].' nga '.$day['capacity'].' vende të zëna' : 'pa klasa' }}"
                       @class([
                           'focus-ring flex h-full flex-col rounded-2xl border px-3 py-2.5 transition',
                           'border-taupe bg-taupe text-cream shadow-md shadow-taupe/20' => $selected,
                           'border-linen bg-white hover:border-taupe' => ! $selected && $day['classes'],
                           'border-linen/60 bg-white/40 text-taupe/60' => ! $selected && ! $day['classes'],
                       ])>
                        <span class="text-xs font-semibold uppercase tracking-wide">{{ $label }}</span>
                        <span class="font-display text-2xl leading-tight">{{ $day['date']->format('j') }}</span>
                        @if ($day['classes'])
                            <span @class(['mt-1 text-xs font-semibold', 'text-cream/90' => $selected, 'text-espresso' => ! $selected])>
                                {{ $day['taken'] }}/{{ $day['capacity'] }}
                            </span>
                            <span @class(['mt-1 h-1.5 overflow-hidden rounded-full', 'bg-cream/25' => $selected, 'bg-linen' => ! $selected])>
                                <span @class(['block h-full rounded-full', 'bg-ring' => $selected, 'bg-taupe' => ! $selected]) style="width: {{ $percent }}%"></span>
                            </span>
                        @else
                            <span class="mt-1 text-xs">Pa klasa</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ol>
    </div>

    {{-- Every single-session booking this week --}}
    @php
        $newCount = $upcomingSingles->filter(fn ($b) => $b->created_at->gte($newSince))->count();
    @endphp
    <details class="group mt-4 rounded-3xl border border-linen bg-white shadow-sm" @if ($upcomingSingles->isNotEmpty() && $upcomingSingles->count() <= 12) open @endif>
        <summary class="focus-ring flex cursor-pointer list-none items-center justify-between gap-3 rounded-3xl px-4 py-3.5 sm:px-5">
            <span class="flex items-center gap-2">
                <span class="font-display text-lg text-espresso">Seancat e rezervuara këtë javë</span>
                <x-admin.badge>{{ $upcomingSingles->count() }}</x-admin.badge>
                @if ($newCount)
                    <x-admin.badge tone="warning">{{ $newCount }} {{ $newCount === 1 ? 'e re' : 'të reja' }}</x-admin.badge>
                @endif
            </span>
            <svg class="h-4 w-4 shrink-0 text-taupe transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </summary>

        @if ($upcomingSingles->isEmpty())
            <p class="border-t border-linen/70 px-5 py-4 text-sm text-taupe">Asnjë seancë e vetme e rezervuar për javën në vazhdim.</p>
        @else
            <ul class="divide-y divide-linen/70 border-t border-linen/70">
                @foreach ($upcomingSingles->groupBy(fn ($b) => $b->date->toDateString()) as $day => $dayBookings)
                    <li class="px-4 py-3 sm:px-5">
                        <a href="{{ route('admin.dashboard', ['data' => $day]) }}" class="focus-ring rounded text-xs font-semibold uppercase tracking-wide text-taupe hover:text-espresso">
                            {{ ucfirst(\Illuminate\Support\Carbon::parse($day)->translatedFormat('l, j F')) }}
                        </a>
                        <ul class="mt-2 space-y-2">
                            @foreach ($dayBookings as $booking)
                                <li class="flex items-start gap-3">
                                    <span class="w-12 shrink-0 font-display text-lg leading-6 text-espresso">{{ $booking->timeSlot->startTime() }}</span>
                                    <div class="min-w-0 flex-1 sm:flex sm:items-center sm:justify-between sm:gap-3">
                                        <p class="flex flex-wrap items-center gap-x-2 gap-y-1 leading-6">
                                            <span class="font-semibold">{{ $booking->client->fullName() }}</span>
                                            @if ($booking->created_at->gte($newSince))
                                                <x-admin.badge tone="warning">E re</x-admin.badge>
                                            @endif
                                        </p>
                                        <p class="text-xs text-taupe sm:text-right">
                                            <a href="tel:{{ $booking->client->phone }}" class="focus-ring rounded text-sm underline-offset-2 hover:underline">{{ $booking->client->phone }}</a>
                                            · {{ $booking->timeSlot->instructor?->name }}
                                            · {{ $booking->createdBy ? 'nga '.$booking->createdBy->name : 'online' }}
                                        </p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ul>
        @endif
    </details>
</section>
