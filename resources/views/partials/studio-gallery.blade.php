@php
    // Photos live in public/images/studio as {name}-{small}.webp and {name}-{large}.webp.
    // The first one is shown large on top, the rest in a row underneath.
    $photos = [
        ['name' => 'mbremje', 'sizes' => [900, 1800], 'alt' => 'Reformer-at e studios me dritë të ngrohtë mbrëmjeje'],
        ['name' => 'salla', 'sizes' => [600, 1200], 'alt' => 'Salla e Reformer-ave në Core Pilates Studio'],
        ['name' => 'recepsioni', 'sizes' => [600, 1200], 'alt' => 'Recepsioni i Core Pilates Studio'],
        ['name' => 'cadillac', 'sizes' => [600, 1200], 'alt' => 'Cadillac dhe Reformer pranë pasqyrës së studios'],
        ['name' => 'muri', 'sizes' => [600, 1200], 'alt' => 'Muri me mbishkrimin “Your body loves you. Love it back”'],
    ];

    $src = fn (array $p, int $size) => asset("images/studio/{$p['name']}-{$size}.webp");
    $srcset = fn (array $p) => collect($p['sizes'])->map(fn ($s) => $src($p, $s)." {$s}w")->implode(', ');
    $lightbox = array_map(fn ($p) => ['src' => $src($p, $p['sizes'][1]), 'alt' => $p['alt']], $photos);
@endphp

<section class="mt-20" aria-labelledby="studio-title" x-data="gallery(@js($lightbox))"
         @keydown.window.escape="close()" @keydown.window.arrow-right="open !== null && next()" @keydown.window.arrow-left="open !== null && prev()">
    <div class="text-center">
        <p class="text-xs font-semibold uppercase tracking-[0.25em] text-taupe">Studio</p>
        <h2 id="studio-title" class="mt-3 font-display text-3xl text-espresso sm:text-4xl">
            Hapësira <span class="italic text-taupe">jonë</span>
        </h2>
        <p class="mx-auto mt-3 max-w-sm text-sm leading-relaxed text-taupe-dark">
            Një hapësirë e krijuar për lëvizje, qetësi dhe mirëqenie.
        </p>
    </div>

    {{-- A little wider than the booking column, so the photos can breathe. --}}
    <div class="relative left-1/2 mt-8 w-screen max-w-4xl -translate-x-1/2 px-5 sm:px-8">
        <ul class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ($photos as $i => $photo)
                <li @class([
                    'col-span-2 aspect-[4/3] sm:col-span-4 sm:aspect-[16/9]' => $loop->first,
                    'aspect-[2/3]' => ! $loop->first,
                ])>
                    <button type="button" @click="show({{ $i }})"
                            class="focus-ring group block h-full w-full overflow-hidden rounded-3xl bg-sand shadow-sm shadow-taupe/10"
                            aria-label="Hap foton: {{ $photo['alt'] }}">
                        <img src="{{ $src($photo, $photo['sizes'][0]) }}" srcset="{{ $srcset($photo) }}"
                             sizes="{{ $loop->first ? '(min-width: 896px) 832px, 100vw' : '(min-width: 640px) 25vw, 50vw' }}"
                             alt="{{ $photo['alt'] }}" loading="lazy" decoding="async"
                             class="h-full w-full object-cover transition duration-700 ease-out group-hover:scale-[1.03]">
                    </button>
                </li>
            @endforeach
        </ul>
    </div>

    {{-- Full-screen viewer --}}
    <template x-teleport="body">
        <div x-show="open !== null" x-transition.opacity x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center bg-espresso/95 p-4 sm:p-10"
             role="dialog" aria-modal="true" aria-label="Fotot e studios" @click.self="close()">
            <img :src="photos[open ?? 0].src" :alt="photos[open ?? 0].alt"
                 class="max-h-full max-w-full rounded-2xl object-contain shadow-2xl"
                 @touchstart="touchStart($event)" @touchend="touchEnd($event)">

            <button type="button" x-ref="close" @click="close()" aria-label="Mbyll"
                    class="focus-ring absolute right-4 top-4 rounded-full bg-cream/10 p-2.5 text-cream transition hover:bg-cream/20">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
            <button type="button" @click="prev()" aria-label="Fotoja e mëparshme"
                    class="focus-ring absolute left-3 top-1/2 hidden -translate-y-1/2 rounded-full bg-cream/10 p-3 text-cream transition hover:bg-cream/20 sm:block">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg>
            </button>
            <button type="button" @click="next()" aria-label="Fotoja tjetër"
                    class="focus-ring absolute right-3 top-1/2 hidden -translate-y-1/2 rounded-full bg-cream/10 p-3 text-cream transition hover:bg-cream/20 sm:block">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
            </button>
            <p class="absolute bottom-4 left-1/2 -translate-x-1/2 text-sm tabular-nums text-cream/70"
               x-text="`${(open ?? 0) + 1} / ${photos.length}`"></p>
        </div>
    </template>
</section>
