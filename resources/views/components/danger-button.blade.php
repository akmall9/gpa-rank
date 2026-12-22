<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center rounded-full border border-rose-500/40 bg-rose-600/90 px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-white transition duration-150 hover:bg-rose-500 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:ring-offset-2 focus:ring-offset-[#060606] disabled:opacity-40']) }}>
    {{ $slot }}
</button>
