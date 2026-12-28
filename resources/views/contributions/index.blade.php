<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-extrabold tracking-tight text-white">Kontribusi & Prestasi</h2>
                <p class="mt-1 text-xs text-zinc-400">
                    Catat lomba, sertifikasi, organisasi, dan publikasi beserta bukti dokumen private untuk diverifikasi admin.
                </p>
            </div>
            <a href="{{ route('contributions.create') }}"
               class="gpa-magnetic inline-flex items-center justify-center rounded-full bg-[#9EFF4D] px-5 py-2.5 text-xs font-extrabold uppercase tracking-wider text-[#060606] shadow-lime-sm transition hover:bg-[#B8FF78]">
                + Tambah Kontribusi
            </a>
        </div>
    </x-slot>

    @php
        $pointsMap = \App\Services\ScoreService::CONTRIBUTION_POINTS;
    @endphp

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <!-- Ringkasan Poin Kontribusi -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="gpa-card gpa-spotlight-card p-5">
                    <p class="text-[11px] font-bold uppercase tracking-widest text-zinc-400">Poin Disetujui</p>
                    <p class="mt-2 text-3xl font-extrabold tabular-nums text-[#9EFF4D]">
                        {{ $approvedPoints }}<span class="text-base font-semibold text-zinc-500"> / 100</span>
                    </p>
                    <div class="gpa-bar-track mt-3">
                        <div class="gpa-bar-fill" style="width: {{ $approvedPoints }}%;"></div>
                    </div>
                    @if ($potentialPoints > $approvedPoints)
                        <p class="mt-2 text-xs text-zinc-400">
                            Potensi menjadi <strong class="text-amber-300">{{ $potentialPoints }} / 100</strong> jika pengajuan pending disetujui.
                        </p>
                    @endif
                </div>
                <div class="gpa-card gpa-spotlight-card p-5">
                    <p class="text-[11px] font-bold uppercase tracking-widest text-zinc-400">Total Pengajuan</p>
                    <p class="mt-2 text-3xl font-extrabold tabular-nums text-white">{{ $totalCount }}</p>
                    <p class="mt-1 text-xs text-zinc-400">
                        {{ $approvedCount }} disetujui · {{ $pendingCount }} menunggu
                        @if ($rejectedCount > 0)
                            · <span class="text-rose-300">{{ $rejectedCount }} ditolak</span>
                        @endif
                    </p>
                </div>
                <div class="gpa-card gpa-spotlight-card p-5">
                    <p class="text-[11px] font-bold uppercase tracking-widest text-zinc-400">Ringkasan per Kategori</p>
                    <div class="mt-2.5 grid grid-cols-2 gap-2 text-xs">
                        @foreach ($categoryBreakdown as $kat => $stat)
                            <a href="{{ route('contributions.index', ['kategori' => $kat]) }}"
                               class="flex items-center justify-between rounded-xl border border-white/10 bg-white/[0.03] px-2.5 py-1.5 transition hover:border-[#9EFF4D]/40">
                                <span class="capitalize text-zinc-300">{{ $kat }} ({{ $stat['count'] }})</span>
                                <span class="font-bold tabular-nums text-[#9EFF4D]">+{{ $stat['approved_points'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>

            @if ($totalCount > 0)
                <!-- Filter & Pencarian Kontribusi -->
                <form action="{{ route('contributions.index') }}" method="GET"
                      class="gpa-card grid grid-cols-1 items-end gap-3 p-4 sm:grid-cols-12">
                    <div class="sm:col-span-4">
                        <label for="filter-q" class="block text-[11px] font-bold uppercase tracking-wider text-zinc-400">Cari Judul</label>
                        <input id="filter-q" type="text" name="q" value="{{ $filters['q'] }}"
                               placeholder="mis. Gemastik, AWS, BEM..."
                               class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] px-3.5 py-2 text-sm text-white placeholder-zinc-500 focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="filter-status" class="block text-[11px] font-bold uppercase tracking-wider text-zinc-400">Status</label>
                        <select id="filter-status" name="status"
                                class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] px-3 py-2 text-sm text-white focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                            <option value="">Semua</option>
                            <option value="pending" @selected($filters['status'] === 'pending')>Pending</option>
                            <option value="approved" @selected($filters['status'] === 'approved')>Approved</option>
                            <option value="rejected" @selected($filters['status'] === 'rejected')>Rejected</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="filter-kategori" class="block text-[11px] font-bold uppercase tracking-wider text-zinc-400">Kategori</label>
                        <select id="filter-kategori" name="kategori"
                                class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] px-3 py-2 text-sm text-white focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                            <option value="">Semua</option>
                            <option value="lomba" @selected($filters['kategori'] === 'lomba')>Lomba</option>
                            <option value="sertifikasi" @selected($filters['kategori'] === 'sertifikasi')>Sertifikasi</option>
                            <option value="organisasi" @selected($filters['kategori'] === 'organisasi')>Organisasi</option>
                            <option value="publikasi" @selected($filters['kategori'] === 'publikasi')>Publikasi</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="filter-tingkat" class="block text-[11px] font-bold uppercase tracking-wider text-zinc-400">Tingkat</label>
                        <select id="filter-tingkat" name="tingkat"
                                class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] px-3 py-2 text-sm text-white focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                            <option value="">Semua</option>
                            <option value="kampus" @selected($filters['tingkat'] === 'kampus')>Kampus</option>
                            <option value="nasional" @selected($filters['tingkat'] === 'nasional')>Nasional</option>
                            <option value="internasional" @selected($filters['tingkat'] === 'internasional')>Internasional</option>
                        </select>
                    </div>
                    <div class="flex items-center gap-2 sm:col-span-2">
                        <button type="submit"
                                class="flex-1 rounded-full bg-[#9EFF4D] px-4 py-2 text-xs font-extrabold uppercase tracking-wider text-[#060606] transition hover:bg-[#B8FF78]">
                            Filter
                        </button>
                        @if ($hasActiveFilter)
                            <a href="{{ route('contributions.index') }}"
                               class="rounded-full border border-white/15 px-3 py-2 text-xs font-bold text-zinc-300 transition hover:text-white">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            @endif

            @if ($contributions->isEmpty())
                @if ($hasActiveFilter)
                    <x-empty-state
                        title="Tidak ada kontribusi yang cocok dengan filter"
                        description="Coba ubah kata kunci pencarian atau reset filter untuk melihat semua kontribusi Anda."
                    >
                        <a href="{{ route('contributions.index') }}"
                           class="inline-flex items-center rounded-full border border-white/15 bg-white/5 px-5 py-2.5 text-xs font-extrabold uppercase tracking-wider text-white transition hover:border-[#9EFF4D] hover:text-[#9EFF4D]">
                            Reset Filter
                        </a>
                    </x-empty-state>
                @else
                    <x-empty-state
                        title="Belum ada data kontribusi"
                        description="Tambahkan prestasi lomba, sertifikasi, kepengurusan organisasi, atau publikasi Anda untuk meningkatkan komponen Kontribusi (20%)."
                    >
                        <a href="{{ route('contributions.create') }}"
                           class="inline-flex items-center rounded-full bg-[#9EFF4D] px-5 py-2.5 text-xs font-extrabold uppercase tracking-wider text-[#060606] shadow-lime-sm transition hover:bg-[#B8FF78]">
                            Tambah Kontribusi Pertama
                        </a>
                    </x-empty-state>
                @endif
            @else
                <div class="gpa-card overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-white/10 text-sm">
                            <thead class="bg-white/[0.03]">
                                <tr>
                                    <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-400">Judul</th>
                                    <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-400">Kategori</th>
                                    <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-400">Tingkat & Poin</th>
                                    <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-400">Status</th>
                                    <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-400">Bukti</th>
                                    <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-zinc-400">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-white/[0.06]">
                                @foreach ($contributions as $contribution)
                                    <tr class="transition hover:bg-white/[0.03]">
                                        <td class="px-6 py-4">
                                            <div class="font-bold text-white">{{ $contribution->judul }}</div>
                                            @if ($contribution->status === \App\Models\Contribution::STATUS_REJECTED && $contribution->catatan_verifikator)
                                                <p class="mt-1 max-w-xs truncate text-xs text-rose-300" title="{{ $contribution->catatan_verifikator }}">
                                                    Catatan: {{ $contribution->catatan_verifikator }}
                                                </p>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 capitalize text-zinc-300">
                                            {{ $contribution->kategori }}
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4">
                                            <span class="capitalize text-zinc-200">{{ $contribution->tingkat }}</span>
                                            <span class="ms-1.5 rounded-full border border-[#9EFF4D]/25 bg-[#9EFF4D]/10 px-2 py-0.5 text-[11px] font-bold tabular-nums text-[#9EFF4D]">
                                                +{{ $pointsMap[$contribution->tingkat] ?? 0 }}
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4">
                                            <x-status-badge :status="$contribution->status" />
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4">
                                            <a href="{{ route('contributions.bukti.download', $contribution) }}"
                                               class="text-xs font-semibold text-[#9EFF4D] underline hover:text-[#B8FF78]">
                                                Unduh Bukti
                                            </a>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right text-xs font-semibold space-x-3">
                                            <a href="{{ route('contributions.show', $contribution) }}" class="text-zinc-200 hover:text-[#9EFF4D]">
                                                Detail
                                            </a>
                                            @can('update', $contribution)
                                                <a href="{{ route('contributions.edit', $contribution) }}" class="text-zinc-400 hover:text-white">
                                                    Edit
                                                </a>
                                            @endcan
                                            @can('delete', $contribution)
                                                <form action="{{ route('contributions.destroy', $contribution) }}" method="POST" class="inline"
                                                      onsubmit="return confirm('Hapus kontribusi ini beserta file buktinya?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-rose-400 hover:text-rose-300">
                                                        Hapus
                                                    </button>
                                                </form>
                                            @endcan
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
