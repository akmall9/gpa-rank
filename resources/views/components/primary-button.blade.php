<button {{ $attributes->merge(['type' => 'submit', 'class' => 'gpa-magnetic inline-flex items-center justify-center rounded-full bg-[#9EFF4D] px-5 py-2.5 text-xs font-extrabold uppercase tracking-wider text-[#060606] shadow-lime-sm transition duration-150 hover:bg-[#B8FF78] hover:shadow-lime-md focus:outline-none focus:ring-2 focus:ring-[#9EFF4D] focus:ring-offset-2 focus:ring-offset-[#060606] disabled:opacity-40']) }}>
    {{ $slot }}
</button>
