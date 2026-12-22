@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-2xl border border-[#9EFF4D]/30 bg-[#9EFF4D]/10 px-4 py-3 text-sm font-medium text-[#9EFF4D]']) }}>
        {{ $status }}
    </div>
@endif
