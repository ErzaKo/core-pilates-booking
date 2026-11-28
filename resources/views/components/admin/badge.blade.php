@props(['tone' => 'neutral'])

<span {{ $attributes->class([
    'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold',
    'bg-sand text-taupe-dark' => $tone === 'neutral',
    'bg-taupe text-cream' => $tone === 'strong',
    'bg-amber-100 text-amber-800' => $tone === 'warning',
    'bg-emerald-50 text-emerald-800' => $tone === 'success',
    'bg-red-50 text-red-700' => $tone === 'danger',
]) }}>{{ $slot }}</span>
