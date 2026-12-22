<x-app-layout>
    <x-slot name="header">
        @if ($isAdmin)
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-2xl font-extrabold tracking-tight text-white">Dashboard Admin</h2>
                    <p class="mt-0.5 text-xs text-zinc-400">Ringkasan antrean verifikasi dan data master program studi.</p>
                </div>
                <a href="{{ route('admin.verifikasi.index') }}"
                   class="gpa-magnetic inline-flex items-center justify-center rounded-full bg-[#9EFF4D] px-5 py-2.5 text-xs font-extrabold uppercase tracking-wider text-[#060606] shadow-lime-sm transition hover:bg-[#B8FF78]">
                    Buka Panel Verifikasi →
                </a>
            </div>
        @else
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-2xl font-extrabold tracking-tight text-white">Halo, {{ $user->name }} 👋</h2>
                    <p class="mt-0.5 text-xs text-zinc-400">
                        {{ $user->prodi?->nama ?? 'Program studi belum diatur' }}
                        @if ($user->angkatan)
                            · Angkatan {{ $user->angkatan }}
                        @endif
                        · {{ $user->tampil_publik ? 'Tampil di Leaderboard Publik' : 'Mode Privat (Tersembunyi)' }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-tier-badge :tier="$score['tier']" size="lg" />
                </div>
            </div>
        @endif
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if ($isAdmin)
                <!-- Admin KPI Cards -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="gpa-card gpa-spotlight-card border-[#9EFF4D]/35 p-5">
                        <p class="text-[11px] font-bold uppercase tracking-widest text-zinc-400">Semester Pending</p>
                        <p class="mt-2 text-4xl font-extrabold tabular-nums text-[#9EFF4D]">{{ $adminStats['pending_semesters'] }}</p>
                        <p class="mt-1 text-xs text-zinc-500">Menunggu verifikasi KHS</p>
                    </div>
                    <div class="gpa-card gpa-spotlight-card border-[#9EFF4D]/35 p-5">
                        <p class="text-[11px] font-bold uppercase tracking-widest text-zinc-400">Kontribusi Pending</p>
                        <p class="mt-2 text-4xl font-extrabold tabular-nums text-[#9EFF4D]">{{ $adminStats['pending_contributions'] }}</p>
                        <p class="mt-1 text-xs text-zinc-500">Menunggu verifikasi bukti</p>
                    </div>
                    <div class="gpa-card gpa-spotlight-card p-5">
                        <p class="text-[11px] font-bold uppercase tracking-widest text-zinc-400">Total Mahasiswa</p>
                        <p class="mt-2 text-4xl font-extrabold tabular-nums text-white">{{ $adminStats['total_mahasiswa'] }}</p>
                        <p class="mt-1 text-xs text-zinc-500">Akun mahasiswa terdaftar</p>
                    </div>
                    <div class="gpa-card gpa-spotlight-card p-5">
                        <p class="text-[11px] font-bold uppercase tracking-widest text-zinc-400">Program Studi</p>
                        <p class="mt-2 text-4xl font-extrabold tabular-nums text-white">{{ $adminStats['total_prodis'] }}</p>
                        <p class="mt-1 text-xs text-zinc-500">Prodi aktif di leaderboard</p>
                    </div>
                </div>

                <!-- Admin Quick Actions & Recent Queues -->
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <div class="gpa-card gpa-spotlight-card p-6 lg:col-span-7">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-sm font-extrabold uppercase tracking-wider text-zinc-300">Antrean Terbaru</h3>
                            <a href="{{ route('admin.verifikasi.index') }}" class="text-xs font-bold text-[#9EFF4D] hover:underline">
                                Lihat Semua →
                            </a>
                        </div>

                        @if ($recentPendingSemesters->isEmpty() && $recentPendingContributions->isEmpty())
                            <p class="mt-6 text-center text-sm text-zinc-500">Semua pengajuan sudah diverifikasi. Tidak ada antrean pending.</p>
                        @else
                            <div class="mt-4 divide-y divide-white/[0.06] text-sm">
                                @foreach ($recentPendingSemesters as $sem)
                                    <div class="flex items-center justify-between gap-3 py-3">
                                        <div>
                                            <div class="font-bold text-white">{{ $sem->user->name }} · Semester {{ $sem->semester_ke }}</div>
                                            <div class="text-xs text-zinc-400">
                                                {{ $sem->user->prodi?->nama ?? '-' }} · {{ $sem->total_sks }} SKS · IPS {{ number_format($sem->ips, 2) }}
                                            </div>
                                        </div>
                                        <x-status-badge status="pending" />
                                    </div>
                                @endforeach

                                @foreach ($recentPendingContributions as $ktr)
                                    <div class="flex items-center justify-between gap-3 py-3">
                                        <div>
                                            <div class="font-bold text-white">{{ $ktr->judul }}</div>
                                            <div class="text-xs text-zinc-400">
                                                {{ $ktr->user->name }} · {{ ucfirst($ktr->kategori) }} ({{ ucfirst($ktr->tingkat) }})
                                            </div>
                                        </div>
                                        <x-status-badge status="pending" />
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="gpa-card gpa-spotlight-card p-6 lg:col-span-5">
                        <h3 class="text-sm font-extrabold uppercase tracking-wider text-zinc-300">Aksi Cepat Admin</h3>
                        <div class="mt-4 flex flex-col gap-2.5">
                            <a href="{{ route('admin.verifikasi.index') }}"
                               class="gpa-spotlight-card flex items-center justify-between rounded-2xl border border-white/10 bg-white/[0.04] px-4 py-3.5 text-sm font-semibold text-white transition hover:border-[#9EFF4D]/40">
                                <span>Panel Verifikasi Semester & Kontribusi</span>
                                <span class="font-bold text-[#9EFF4D]">→</span>
                            </a>
                            <a href="{{ route('admin.prodis.index') }}"
                               class="gpa-spotlight-card flex items-center justify-between rounded-2xl border border-white/10 bg-white/[0.04] px-4 py-3.5 text-sm font-semibold text-white transition hover:border-[#9EFF4D]/40">
                                <span>Kelola Master Program Studi</span>
                                <span class="font-bold text-[#9EFF4D]">→</span>
                            </a>
                            @if (Route::has('leaderboard.index'))
                                <a href="{{ route('leaderboard.index') }}"
                                   class="gpa-spotlight-card flex items-center justify-between rounded-2xl border border-white/10 bg-white/[0.04] px-4 py-3.5 text-sm font-semibold text-white transition hover:border-[#9EFF4D]/40">
                                    <span>Pantau Leaderboard Publik</span>
                                    <span class="font-bold text-[#9EFF4D]">→</span>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @else
                <!-- Mahasiswa: Hero Score Card + 4 Components -->
                <x-score-card :score="$score" :approved-semesters="$semesterCounts['approved']" />

                <!-- Mahasiswa: Interactive Smooth Curve Chart (Tren IPS & Skor Komposit) -->
                <x-trend-chart :series="$chartSeries" />

                <!-- Mahasiswa: Verification Status + Quick Actions -->
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <div class="gpa-card gpa-spotlight-card p-6 lg:col-span-7">
                        <span class="text-xs font-bold uppercase tracking-widest text-zinc-400">Status Verifikasi</span>

                        <div class="mt-4 divide-y divide-white/[0.07]">
                            <div class="flex flex-wrap items-center justify-between gap-3 py-3.5 text-sm">
                                <span class="font-bold text-white">Semester</span>
                                <div class="flex flex-wrap gap-2 text-xs font-bold">
                                    <span class="rounded-full border border-[#9EFF4D]/25 bg-[#9EFF4D]/15 px-2.5 py-1 text-[#9EFF4D]">{{ $semesterCounts['approved'] }} Approved</span>
                                    <span class="rounded-full border border-yellow-400/25 bg-yellow-400/15 px-2.5 py-1 text-yellow-300">{{ $semesterCounts['pending'] }} Pending</span>
                                    <span class="rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-zinc-300">{{ $semesterCounts['draft'] }} Draft</span>
                                    @if ($semesterCounts['rejected'] > 0)
                                        <span class="rounded-full border border-rose-400/25 bg-rose-400/15 px-2.5 py-1 text-rose-300">{{ $semesterCounts['rejected'] }} Rejected</span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 py-3.5 text-sm">
                                <span class="font-bold text-white">Kontribusi</span>
                                <div class="flex flex-wrap gap-2 text-xs font-bold">
                                    <span class="rounded-full border border-[#9EFF4D]/25 bg-[#9EFF4D]/15 px-2.5 py-1 text-[#9EFF4D]">{{ $contributionCounts['approved'] }} Approved</span>
                                    <span class="rounded-full border border-yellow-400/25 bg-yellow-400/15 px-2.5 py-1 text-yellow-300">{{ $contributionCounts['pending'] }} Pending</span>
                                    @if ($contributionCounts['rejected'] > 0)
                                        <span class="rounded-full border border-rose-400/25 bg-rose-400/15 px-2.5 py-1 text-rose-300">{{ $contributionCounts['rejected'] }} Rejected</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        @if ($rejectedSemesters->isNotEmpty() || $rejectedContributions->isNotEmpty())
                            <div class="mt-4 space-y-2.5">
                                @foreach ($rejectedSemesters as $rejSem)
                                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-400/30 bg-amber-400/10 px-4 py-3 text-xs text-amber-200">
                                        <span>
                                            <strong>⚠ Semester {{ $rejSem->semester_ke }} ditolak:</strong>
                                            {{ $rejSem->catatan_verifikator ?? 'Silakan periksa kembali data nilai dan KHS Anda.' }}
                                        </span>
                                        <a href="{{ route('semesters.show', $rejSem) }}" class="font-bold text-[#9EFF4D] hover:underline">
                                            Perbaiki →
                                        </a>
                                    </div>
                                @endforeach

                                @foreach ($rejectedContributions as $rejKtr)
                                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-rose-400/30 bg-rose-400/10 px-4 py-3 text-xs text-rose-200">
                                        <span>
                                            <strong>⚠ Kontribusi "{{ $rejKtr->judul }}" ditolak:</strong>
                                            {{ $rejKtr->catatan_verifikator ?? 'Silakan perbaiki data atau bukti kontribusi Anda.' }}
                                        </span>
                                        <a href="{{ route('contributions.edit', $rejKtr) }}" class="font-bold text-[#9EFF4D] hover:underline">
                                            Perbaiki →
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="gpa-card gpa-spotlight-card p-6 lg:col-span-5">
                        <span class="text-xs font-bold uppercase tracking-widest text-zinc-400">Aksi Cepat</span>
                        <div class="mt-4 flex flex-col gap-2.5">
                            @if (Route::has('semesters.index'))
                                <a href="{{ route('semesters.index') }}"
                                   class="gpa-spotlight-card flex items-center justify-between rounded-2xl border border-white/10 bg-white/[0.04] px-4 py-3.5 text-sm font-semibold text-white transition hover:border-[#9EFF4D]/40">
                                    <span>Kelola Semester & Nilai</span>
                                    <span class="font-bold text-[#9EFF4D]">→</span>
                                </a>
                            @endif

                            <a href="{{ route('contributions.index') }}"
                               class="gpa-spotlight-card flex items-center justify-between rounded-2xl border border-white/10 bg-white/[0.04] px-4 py-3.5 text-sm font-semibold text-white transition hover:border-[#9EFF4D]/40">
                                <span>Kelola Kontribusi & Prestasi</span>
                                <span class="font-bold text-[#9EFF4D]">→</span>
                            </a>

                            @if (Route::has('leaderboard.index'))
                                <a href="{{ route('leaderboard.index') }}"
                                   class="gpa-spotlight-card flex items-center justify-between rounded-2xl border border-white/10 bg-white/[0.04] px-4 py-3.5 text-sm font-semibold text-white transition hover:border-[#9EFF4D]/40">
                                    <span>Lihat Leaderboard Prodi</span>
                                    <span class="font-bold text-[#9EFF4D]">→</span>
                                </a>
                            @endif

                            <a href="{{ route('profile.edit') }}"
                               class="gpa-spotlight-card flex items-center justify-between rounded-2xl border border-white/10 bg-white/[0.04] px-4 py-3.5 text-sm font-semibold text-white transition hover:border-[#9EFF4D]/40">
                                <span>Atur Prodi & Privasi Profil</span>
                                <span class="font-bold text-[#9EFF4D]">→</span>
                            </a>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
