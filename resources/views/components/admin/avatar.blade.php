@props(['name'])

<span {{ $attributes->class('grid h-9 w-9 shrink-0 place-items-center rounded-full bg-ring text-xs font-bold text-taupe-dark') }} aria-hidden="true">
    {{ \App\Support\Initials::from($name) }}
</span>
