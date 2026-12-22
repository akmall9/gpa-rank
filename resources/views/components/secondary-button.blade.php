<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center rounded-full border border-white/15 bg-white/5 px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-white transition duration-150 hover:border-[#9EFF4D]/40 hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-[#9EFF4D]/60 focus:ring-offset-2 focus:ring-offset-[#060606] disabled:opacity-40']) }}>
    {{ $slot }}
</button>
