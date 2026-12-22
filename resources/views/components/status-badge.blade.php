{{--
    Pemakaian:
        <x-status-badge :status="$semester->status" />
        <x-status-badge :status="$contribution->status" />
--}}
@props([
    'status' => 'draft',
])

@php
    $normalized = strtolower(trim((string) $status));

    [$styles, $label] = match ($normalized) {
        'approved' => ['border-[#9EFF4D]/30 bg-[#9EFF4D]/15 text-[#9EFF4D]', 'Approved'],
        'pending' => ['border-yellow-400/30 bg-yellow-400/15 text-yellow-300', 'Pending'],
        'rejected' => ['border-rose-400/30 bg-rose-400/15 text-rose-300', 'Rejected'],
        default => ['border-white/15 bg-white/10 text-zinc-300', 'Draft'],
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-bold tracking-wide {$styles}"]) }}>
    <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>
    <span>{{ $label }}</span>
</span>
