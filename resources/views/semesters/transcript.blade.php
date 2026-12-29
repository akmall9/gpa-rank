<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-extrabold tracking-tight text-white">Transkrip Akademik Terverifikasi</h2>
                <p class="mt-1 text-xs text-zinc-400">
                    Ringkasan resmi seluruh semester berstatus approved untuk dicetak atau disimpan sebagai PDF.
                </p>
            </div>
            <div class="flex items-center gap-3 print:hidden">
                <a href="{{ route('semesters.index') }}" class="text-xs font-semibold text-zinc-400 transition hover:text-[#9EFF4D]">
                    ← Kembali
                </a>
                <button type="button" onclick="window.print()"
                        class="gpa-magnetic inline-flex items-center rounded-full bg-[#9EFF4D] px-5 py-2.5 text-xs font-extrabold uppercase tracking-wider text-[#060606] shadow-lime-sm transition hover:bg-[#B8FF78]">
                    Cetak / Simpan PDF
                </button>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
            <!-- Header Identitas Mahasiswa -->
            <div class="gpa-card p-6">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-white/10 pb-5">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-widest text-[#9EFF4D]">GPA Rank — Transkrip Ringkas</p>
                        <h3 class="mt-1 text-2xl font-extrabold text-white">{{ $user->name }}</h3>
                        <p class="mt-1 text-xs text-zinc-400">
                            {{ $user->email }} · {{ $user->prodi?->full_label ?? 'Prodi belum diatur' }}
                            @if ($user->angkatan)
                                · Angkatan {{ $user->angkatan }}
                            @endif
                        </p>
                    </div>
                    <x-tier-badge :tier="$score['tier']" size="lg" />
                </div>

                <div class="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-4">
                    <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-4">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">IPK Kumulatif</div>
                        <div class="mt-1 text-2xl font-extrabold tabular-nums text-[#9EFF4D]">{{ number_format($ipk, 2) }}</div>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-4">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Total SKS</div>
                        <div class="mt-1 text-2xl font-extrabold tabular-nums text-white">{{ $totalSks }}</div>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-4">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Semester Approved</div>
                        <div class="mt-1 text-2xl font-extrabold tabular-nums text-white">{{ $approvedSemesters->count() }}</div>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-4">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Skor Komposit</div>
                        <div class="mt-1 text-2xl font-extrabold tabular-nums text-[#9EFF4D]">{{ number_format($score['total'], 2) }}</div>
                    </div>
                </div>
            </div>

            @if ($approvedSemesters->isEmpty())
                <x-empty-state
                    title="Belum ada semester terverifikasi"
                    description="Transkrip hanya menampilkan semester yang telah disetujui (approved) oleh admin."
                />
            @else
                <div class="space-y-4">
                    @foreach ($approvedSemesters as $semester)
                        <div class="gpa-card overflow-hidden">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-white/10 bg-white/[0.03] px-6 py-3.5">
                                <h4 class="text-sm font-extrabold text-white">Semester {{ $semester->semester_ke }}</h4>
                                <div class="text-xs font-bold text-zinc-300">
                                    {{ $semester->total_sks }} SKS · IPS:
                                    <span class="tabular-nums text-[#9EFF4D]">{{ number_format($semester->ips, 2) }}</span>
                                </div>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-white/[0.06] text-sm">
                                    <thead>
                                        <tr class="text-[11px] uppercase tracking-wider text-zinc-400">
                                            <th class="px-6 py-2.5 text-left font-bold">Mata Kuliah</th>
                                            <th class="px-6 py-2.5 text-right font-bold">SKS</th>
                                            <th class="px-6 py-2.5 text-right font-bold">Nilai</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-white/[0.05]">
                                        @foreach ($semester->courseGrades as $grade)
                                            <tr>
                                                <td class="px-6 py-2.5 text-zinc-200">{{ $grade->nama_mk }}</td>
                                                <td class="px-6 py-2.5 text-right tabular-nums text-zinc-400">{{ $grade->sks }}</td>
                                                <td class="px-6 py-2.5 text-right font-extrabold text-[#9EFF4D]">{{ $grade->nilai }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
