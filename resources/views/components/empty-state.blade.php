{{--
    Pemakaian:
        <x-empty-state title="Belum ada semester" description="Mulai dengan menambahkan semester pertama Anda.">
            <a href="..." class="...">Tambah Semester</a>
        </x-empty-state>
--}}
@props([
    'title' => 'Belum ada data',
    'description' => 'Data akan muncul di sini setelah tersedia.',
])

<div {{ $attributes->merge(['class' => 'gpa-card gpa-spotlight-card flex flex-col items-center justify-center px-6 py-12 text-center']) }}>
    <div class="flex h-12 w-12 items-center justify-center rounded-2xl border border-[#9EFF4D]/25 bg-[#9EFF4D]/10 text-[#9EFF4D]">
        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect width="18" height="18" x="3" y="3" rx="4" />
            <path d="M8 12h8" />
            <path d="M12 8v8" />
        </svg>
    </div>
    <h3 class="mt-4 text-base font-bold text-white">{{ $title }}</h3>
    <p class="mt-1.5 max-w-md text-sm text-zinc-400">{{ $description }}</p>

    @if (! $slot->isEmpty())
        <div class="mt-5">
            {{ $slot }}
        </div>
    @endif
</div>
