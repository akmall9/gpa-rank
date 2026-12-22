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
                </div>
                <div class="gpa-card gpa-spotlight-card p-5">
                    <p class="text-[11px] font-bold uppercase tracking-widest text-zinc-400">Total Pengajuan</p>
                    <p class="mt-2 text-3xl font-extrabold tabular-nums text-white">{{ $contributions->count() }}</p>
                    <p class="mt-1 text-xs text-zinc-400">
                        {{ $contributions->where('status', \App\Models\Contribution::STATUS_APPROVED)->count() }} disetujui ·
                        {{ $contributions->where('status', \App\Models\Contribution::STATUS_PENDING)->count() }} menunggu
                    </p>
                </div>
                <div class="gpa-card gpa-spotlight-card p-5">
                    <p class="text-[11px] font-bold uppercase tracking-widest text-zinc-400">Bobot Poin Tingkat</p>
                    <div class="mt-2.5 flex flex-wrap gap-2 text-xs font-bold">
                        <span class="rounded-full border border-white/10 bg-white/5 px-2.5 py-1 text-zinc-300">Kampus +10</span>
                        <span class="rounded-full border border-teal-300/30 bg-teal-300/10 px-2.5 py-1 text-teal-200">Nasional +25</span>
                        <span class="rounded-full border border-[#9EFF4D]/30 bg-[#9EFF4D]/10 px-2.5 py-1 text-[#9EFF4D]">Internasional +50</span>
                    </div>
                </div>
            </div>

            @if ($contributions->isEmpty())
                <x-empty-state
                    title="Belum ada data kontribusi"
                    description="Tambahkan prestasi lomba, sertifikasi, kepengurusan organisasi, atau publikasi Anda untuk meningkatkan komponen Kontribusi (20%)."
                >
                    <a href="{{ route('contributions.create') }}"
                       class="inline-flex items-center rounded-full bg-[#9EFF4D] px-5 py-2.5 text-xs font-extrabold uppercase tracking-wider text-[#060606] shadow-lime-sm transition hover:bg-[#B8FF78]">
                        Tambah Kontribusi Pertama
                    </a>
                </x-empty-state>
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
