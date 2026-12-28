<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-extrabold tracking-tight text-white">Kelola Fakultas</h2>
                <p class="mt-1 text-xs text-zinc-400">Kelompokkan program studi per fakultas dan universitas.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="gpa-pill-nav">
                    @if (auth()->user()->isSuperAdmin())
                        <a href="{{ route('admin.universities.index') }}" class="rounded-full px-3.5 py-1.5 text-xs font-bold text-zinc-300 hover:text-white">Universitas</a>
                    @endif
                    <a href="{{ route('admin.faculties.index') }}" class="rounded-full bg-[#9EFF4D] px-3.5 py-1.5 text-xs font-bold text-[#060606] shadow-lime-sm">Fakultas</a>
                    <a href="{{ route('admin.prodis.index') }}" class="rounded-full px-3.5 py-1.5 text-xs font-bold text-zinc-300 hover:text-white">Prodi</a>
                </div>
                <a href="{{ route('admin.faculties.create') }}"
                   class="gpa-magnetic inline-flex items-center justify-center rounded-full bg-[#9EFF4D] px-5 py-2.5 text-xs font-extrabold uppercase tracking-wider text-[#060606] shadow-lime-sm transition hover:bg-[#B8FF78]">
                    + Tambah Fakultas
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-6xl space-y-5 px-4 sm:px-6 lg:px-8">
            <form action="{{ route('admin.faculties.index') }}" method="GET"
                  class="gpa-card grid grid-cols-1 items-end gap-3 p-4 sm:grid-cols-12">
                <div class="sm:col-span-5">
                    <label for="fac-q" class="block text-[11px] font-bold uppercase tracking-wider text-zinc-400">Cari Fakultas</label>
                    <input id="fac-q" type="text" name="q" value="{{ $search }}"
                           placeholder="Nama fakultas..."
                           class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] px-4 py-2 text-sm text-white placeholder-zinc-500 focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                </div>
                <div class="sm:col-span-5">
                    <label for="fac-uni" class="block text-[11px] font-bold uppercase tracking-wider text-zinc-400">Universitas</label>
                    <select id="fac-uni" name="university_id"
                            class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] px-3 py-2 text-sm text-white focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                        @if (auth()->user()->isSuperAdmin())
                            <option value="">Semua Universitas</option>
                        @endif
                        @foreach ($universities as $uni)
                            <option value="{{ $uni->id }}" @selected((int) $universityFilter === (int) $uni->id)>
                                {{ $uni->label }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2 sm:col-span-2">
                    <button type="submit"
                            class="flex-1 rounded-full bg-[#9EFF4D] px-4 py-2 text-xs font-extrabold uppercase tracking-wider text-[#060606] transition hover:bg-[#B8FF78]">
                        Filter
                    </button>
                </div>
            </form>

            @if ($faculties->isEmpty())
                <x-empty-state
                    title="Belum ada data fakultas"
                    description="Tambahkan fakultas pada universitas terkait agar program studi dapat terstruktur."
                />
            @else
                <div class="gpa-card overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-white/10 text-sm">
                            <thead class="bg-white/[0.03]">
                                <tr>
                                    <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-400">#</th>
                                    <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-400">Fakultas</th>
                                    <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-400">Universitas</th>
                                    <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-zinc-400">Prodi</th>
                                    <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-zinc-400">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-white/[0.06]">
                                @foreach ($faculties as $index => $faculty)
                                    <tr class="transition hover:bg-white/[0.03]">
                                        <td class="whitespace-nowrap px-6 py-4 font-bold tabular-nums text-zinc-400">{{ $index + 1 }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 font-bold text-white">{{ $faculty->nama }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-zinc-300">{{ $faculty->university?->label ?? '-' }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right font-bold tabular-nums text-[#9EFF4D]">{{ $faculty->prodis_count }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right text-xs font-semibold space-x-3">
                                            <a href="{{ route('admin.prodis.index', ['faculty_id' => $faculty->id]) }}" class="text-[#9EFF4D] hover:text-[#B8FF78]">
                                                Lihat Prodi
                                            </a>
                                            <a href="{{ route('admin.faculties.edit', $faculty) }}" class="text-zinc-300 hover:text-white">Edit</a>
                                            <form action="{{ route('admin.faculties.destroy', $faculty) }}" method="POST" class="inline"
                                                  onsubmit="return confirm('Hapus fakultas {{ addslashes($faculty->nama) }}?');">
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
