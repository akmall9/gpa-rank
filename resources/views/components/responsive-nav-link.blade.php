@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full rounded-2xl bg-[#9EFF4D] px-4 py-2.5 text-start text-sm font-bold text-[#060606] transition duration-150 focus:outline-none'
            : 'block w-full rounded-2xl px-4 py-2.5 text-start text-sm font-semibold text-zinc-300 transition duration-150 hover:bg-white/5 hover:text-white focus:outline-none';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
