{{--
    Pemakaian:
        <x-tier-badge :tier="$score['tier']" />
        <x-tier-badge tier="Diamond" size="lg" />
--}}
@props([
    'tier' => 'Bronze',
    'size' => 'md',
])

@php
    $normalized = strtolower(trim((string) $tier));

    $styles = match ($normalized) {
        'diamond' => 'border-teal-300/35 bg-teal-300/15 text-teal-200',
        'gold' => 'border-yellow-400/35 bg-yellow-400/15 text-yellow-300',
        'silver' => 'border-slate-300/30 bg-slate-300/15 text-slate-200',
        default => 'border-amber-500/35 bg-amber-500/15 text-amber-400',
    };

    $icon = match ($normalized) {
        'diamond' => '◆',
        'gold' => '★',
        'silver' => '●',
        default => '▲',
    };

    $label = ucfirst($normalized ?: 'bronze');

    $sizeClasses = match ($size) {
        'sm' => 'px-2.5 py-0.5 text-[11px]',
        'lg' => 'px-4 py-1.5 text-sm',
        default => 'px-3 py-1 text-xs',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full border font-extrabold tracking-wide {$styles} {$sizeClasses}"]) }}>
    <span aria-hidden="true">{{ $icon }}</span>
    <span>{{ $label }}</span>
</span>
