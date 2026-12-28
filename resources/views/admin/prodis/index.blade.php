<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-extrabold tracking-tight text-white">Kelola Program Studi</h2>
                <p class="mt-1 text-xs text-zinc-400">Master data program studi untuk pengelompokan leaderboard yang adil.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="gpa-pill-nav">
                    @if (auth()->user()->isSuperAdmin())
                        <a href="{{ route('admin.universities.index') }}" class="rounded-full px-3.5 py-1.5 text-xs font-bold text-zinc-300 hover:text-white">Universitas</a>
                    @endif
                    <a href="{{ route('admin.faculties.index') }}" class="rounded-full px-3.5 py-1.5 text-xs font-bold text-zinc-300 hover:text-white">Fakultas</a>
                    <a href="{{ route('admin.prodis.index') }}" class="rounded-full bg-[#9EFF4D] px-3.5 py-1.5 text-xs font-bold text-[#060606] shadow-lime-sm">Prodi</a>
                </div>
                <a href="{{ route('admin.prodis.create') }}"
                   class="gpa-magnetic inline-flex items-center justify-center rounded-full bg-[#9EFF4D] px-5 py-2.5 text-xs font-extrabold uppercase tracking-wider text-[#060606] shadow-lime-sm transition hover:bg-[#B8FF78]">
                    + Tambah Prodi
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-6xl space-y-5 px-4 sm:px-6 lg:px-8">
            <form action="{{ route('admin.prodis.index') }}" method="GET"
                  class="gpa-card grid grid-cols-1 items-end gap-3 p-4 sm:grid-cols-12">
                <div class="sm:col-span-4">
                    <label for="prodi-q" class="block text-[11px] font-bold uppercase tracking-wider text-zinc-400">Cari Prodi</label>
                    <input id="prodi-q" type="text" name="q" value="{{ $search }}"
                           placeholder="Nama program studi..."
                           class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] px-4 py-2 text-sm text-white placeholder-zinc-500 focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                </div>
                <div class="sm:col-span-3">
                    <label for="prodi-uni" class="block text-[11px] font-bold uppercase tracking-wider text-zinc-400">Universitas</label>
                    <select id="prodi-uni" name="university_id"
                            class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] px-3 py-2 text-sm text-white focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                        @if (auth()->user()->isSuperAdmin())
                            <option value="">Semua Universitas</option>
                        @endif
                        @foreach ($universities as $uni)
                            <option value="{{ $uni->id }}" @selected((int) $universityFilter === (int) $uni->id)>{{ $uni->label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-3">
                    <label for="prodi-fac" class="block text-[11px] font-bold uppercase tracking-wider text-zinc-400">Fakultas</label>
                    <select id="prodi-fac" name="faculty_id"
                            class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] px-3 py-2 text-sm text-white focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                        <option value="">Semua Fakultas</option>
                        @foreach ($faculties as $fac)
                            <option value="{{ $fac->id }}" @selected((int) $facultyFilter === (int) $fac->id)>
                                {{ $fac->nama }} ({{ $fac->university?->singkatan ?? $fac->university?->nama }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2 sm:col-span-2">
                    <button type="submit"
                            class="flex-1 rounded-full bg-[#9EFF4D] px-4 py-2 text-xs font-extrabold uppercase tracking-wider text-[#060606] transition hover:bg-[#B8FF78]">
                        Filter
                    </button>
                    @if ($search !== '' || $universityFilter !== null || $facultyFilter !== null)
                        <a href="{{ route('admin.prodis.index') }}"
                           class="rounded-full border border-white/15 px-3 py-2 text-xs font-bold text-zinc-300 transition hover:text-white">
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            @if ($prodis->isEmpty())
                <x-empty-state
                    :title="$search !== '' ? 'Program studi tidak ditemukan' : 'Belum ada program studi'"
                    :description="$search !== '' ? 'Tidak ada program studi yang cocok dengan kata kunci pencarian.' : 'Tambahkan program studi agar mahasiswa dapat memilih prodi dan tampil di leaderboard.'"
                >
                    @if ($search !== '')
                        <a href="{{ route('admin.prodis.index') }}"
                           class="inline-flex items-center rounded-full border border-white/15 bg-white/5 px-5 py-2.5 text-xs font-extrabold uppercase tracking-wider text-white transition hover:border-[#9EFF4D] hover:text-[#9EFF4D]">
                            Reset Pencarian
                        </a>
                    @else
                        <a href="{{ route('admin.prodis.create') }}"
                           class="inline-flex items-center rounded-full bg-[#9EFF4D] px-5 py-2.5 text-xs font-extrabold uppercase tracking-wider text-[#060606] shadow-lime-sm transition hover:bg-[#B8FF78]">
                            Tambah Prodi Pertama
                        </a>
                    @endif
                </x-empty-state>
            @else
                <div class="gpa-card overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-white/10 text-sm">
                            <thead class="bg-white/[0.03]">
                                <tr>
                                    <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-400">#</th>
                                    <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-400">Nama Program Studi</th>
                                    <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-zinc-400">Mahasiswa</th>
                                    <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-zinc-400">Publik</th>
                                    <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-zinc-400">Rata-Rata Skor</th>
                                    <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-zinc-400">Gold / Diamond</th>
                                    <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-zinc-400">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-white/[0.06]">
                                @foreach ($prodis as $index => $prodi)
                                    <tr class="transition hover:bg-white/[0.03]">
                                        <td class="whitespace-nowrap px-6 py-4 font-bold tabular-nums text-zinc-400">{{ $index + 1 }}</td>
                                        <td class="whitespace-nowrap px-6 py-4">
                                            <div class="font-bold text-white">{{ $prodi->nama }}</div>
                                            @if ($prodi->faculty)
                                                <div class="text-xs text-zinc-400">
                                                    {{ $prodi->faculty->nama }} · {{ $prodi->faculty->university?->singkatan ?? $prodi->faculty->university?->nama }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right font-bold tabular-nums text-white">
                                            {{ $prodi->users_count }}
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right tabular-nums text-zinc-300">
                                            {{ $prodi->public_count }}
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right font-extrabold tabular-nums text-[#9EFF4D]">
                                            {{ number_format($prodi->avg_score, 2) }}
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right tabular-nums text-amber-300">
                                            {{ $prodi->high_tier_count }}
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right text-xs font-semibold space-x-3">
                                            @if (Route::has('leaderboard.index'))
                                                <a href="{{ route('leaderboard.index', ['prodi_id' => $prodi->id]) }}" class="text-[#9EFF4D] hover:text-[#B8FF78]">
                                                    Leaderboard
                                                </a>
                                            @endif
                                            <a href="{{ route('admin.prodis.edit', $prodi) }}" class="text-zinc-300 hover:text-white">
                                                Edit
                                            </a>
                                            <form action="{{ route('admin.prodis.destroy', $prodi) }}" method="POST" class="inline"
                                                  onsubmit="return confirm('Hapus program studi {{ addslashes($prodi->nama) }}? Prodi mahasiswa terkait akan dikosongkan.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-rose-400 hover:text-rose-300">
                                                    Hapus
                                                </button>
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
