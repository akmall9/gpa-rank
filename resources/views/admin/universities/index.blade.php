<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-extrabold tracking-tight text-white">Kelola Universitas</h2>
                <p class="mt-1 text-xs text-zinc-400">Master data universitas untuk mendukung peringkat multi-kampus.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="gpa-pill-nav">
                    <a href="{{ route('admin.universities.index') }}" class="rounded-full bg-[#9EFF4D] px-3.5 py-1.5 text-xs font-bold text-[#060606] shadow-lime-sm">Universitas</a>
                    <a href="{{ route('admin.faculties.index') }}" class="rounded-full px-3.5 py-1.5 text-xs font-bold text-zinc-300 hover:text-white">Fakultas</a>
                    <a href="{{ route('admin.prodis.index') }}" class="rounded-full px-3.5 py-1.5 text-xs font-bold text-zinc-300 hover:text-white">Prodi</a>
                </div>
                <a href="{{ route('admin.universities.create') }}"
                   class="gpa-magnetic inline-flex items-center justify-center rounded-full bg-[#9EFF4D] px-5 py-2.5 text-xs font-extrabold uppercase tracking-wider text-[#060606] shadow-lime-sm transition hover:bg-[#B8FF78]">
                    + Tambah Universitas
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-6xl space-y-5 px-4 sm:px-6 lg:px-8">
            <form action="{{ route('admin.universities.index') }}" method="GET"
                  class="gpa-card flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
                <input type="text" name="q" value="{{ $search }}"
                       placeholder="Cari nama atau singkatan universitas..."
                       class="flex-1 rounded-2xl border border-white/15 bg-[#0B0C0B] px-4 py-2 text-sm text-white placeholder-zinc-500 focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                <div class="flex items-center gap-2">
                    <button type="submit"
                            class="rounded-full bg-[#9EFF4D] px-5 py-2 text-xs font-extrabold uppercase tracking-wider text-[#060606] transition hover:bg-[#B8FF78]">
                        Cari
                    </button>
                    @if ($search !== '')
                        <a href="{{ route('admin.universities.index') }}"
                           class="rounded-full border border-white/15 px-4 py-2 text-xs font-bold text-zinc-300 hover:text-white">
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            @if ($universities->isEmpty())
                <x-empty-state
                    title="Belum ada data universitas"
                    description="Tambahkan universitas agar fakultas dan program studi dapat dikelompokkan per kampus."
                />
            @else
                <div class="gpa-card overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-white/10 text-sm">
                            <thead class="bg-white/[0.03]">
                                <tr>
                                    <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-400">#</th>
                                    <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-400">Universitas</th>
                                    <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-400">Singkatan</th>
                                    <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-zinc-400">Fakultas</th>
                                    <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-zinc-400">Prodi</th>
                                    <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-zinc-400">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-white/[0.06]">
                                @foreach ($universities as $index => $university)
                                    <tr class="transition hover:bg-white/[0.03]">
                                        <td class="whitespace-nowrap px-6 py-4 font-bold tabular-nums text-zinc-400">{{ $index + 1 }}</td>
                                        <td class="whitespace-nowrap px-6 py-4">
                                            <div class="flex items-center gap-3">
                                                <img src="{{ $university->logo_url }}"
                                                     alt="Logo {{ $university->nama }}"
                                                     class="h-9 w-9 shrink-0 rounded-full border border-white/15 bg-[#0B0C0B] object-contain p-0.5">
                                                <div>
                                                    <div class="font-bold text-white">{{ $university->nama }}</div>
                                                    <div class="text-[11px] text-zinc-500">
                                                        {{ $university->logo_path ? 'Logo resmi kustom' : 'Logo emblem bawaan' }}
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4">
                                            <span class="rounded-full border border-[#9EFF4D]/30 bg-[#9EFF4D]/10 px-2.5 py-0.5 text-xs font-extrabold text-[#9EFF4D]">
                                                {{ $university->singkatan ?? '-' }}
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right font-bold tabular-nums text-white">{{ $university->faculties_count }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right font-bold tabular-nums text-[#9EFF4D]">{{ $university->prodis_count }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right text-xs font-semibold space-x-3">
                                            <a href="{{ route('admin.faculties.index', ['university_id' => $university->id]) }}" class="text-[#9EFF4D] hover:text-[#B8FF78]">
                                                Lihat Fakultas
                                            </a>
                                            <a href="{{ route('admin.universities.edit', $university) }}" class="text-zinc-300 hover:text-white">
                                                Edit
                                            </a>
                                            <form action="{{ route('admin.universities.destroy', $university) }}" method="POST" class="inline"
                                                  onsubmit="return confirm('Hapus universitas {{ addslashes($university->nama) }} beserta seluruh fakultasnya?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-rose-400 hover:text-rose-300">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
