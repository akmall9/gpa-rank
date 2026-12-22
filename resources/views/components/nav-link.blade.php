@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center rounded-full bg-[#9EFF4D] px-4 py-1.5 text-xs font-bold leading-5 text-[#060606] shadow-lime-sm transition duration-150 focus:outline-none sm:text-sm'
            : 'inline-flex items-center rounded-full px-4 py-1.5 text-xs font-semibold leading-5 text-white/75 transition duration-150 hover:bg-white/5 hover:text-white focus:outline-none sm:text-sm';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
