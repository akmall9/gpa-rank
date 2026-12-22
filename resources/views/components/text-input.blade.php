@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-2xl border border-white/15 bg-[#0B0C0B] text-white placeholder-zinc-500 shadow-sm focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40']) }}>
