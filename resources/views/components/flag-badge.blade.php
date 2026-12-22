{{--
    Penanda validasi otomatis di panel verifikasi admin.
    Pemakaian:
        <x-flag-badge label="Total SKS > 24" />
        <x-flag-badge label="KHS belum diunggah" severity="danger" />
--}}
@props([
    'label',
    'severity' => 'warning',
])

@php
    $styles = match ($severity) {
        'danger' => 'border-rose-500/35 bg-rose-500/15 text-rose-300',
        'info' => 'border-teal-400/35 bg-teal-400/15 text-teal-200',
        default => 'border-amber-400/35 bg-amber-400/15 text-amber-300',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-bold {$styles}"]) }}>
    <span aria-hidden="true">⚠</span>
    <span>{{ $label }}</span>
</span>
