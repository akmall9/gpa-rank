<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-extrabold tracking-tight text-white">Panel Verifikasi Admin</h2>
                <p class="mt-1 text-xs text-zinc-400">
                    Periksa pengajuan semester (KHS + IPS otomatis) dan kontribusi mahasiswa dengan bantuan penanda validasi otomatis.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <div class="gpa-pill-nav">
                    @foreach (['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'] as $key => $label)
                        <a href="{{ route('admin.verifikasi.index', array_filter(['status' => $key, 'q' => $filters['q'], 'prodi_id' => $filters['prodi_id'], 'flagged' => $filters['flagged'] ? 1 : null])) }}"
                           class="rounded-full px-4 py-1.5 text-xs font-bold transition {{ $statusFilter === $key ? 'bg-[#9EFF4D] text-[#060606] shadow-lime-sm' : 'text-zinc-300 hover:text-white' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                <a href="{{ route('admin.verifikasi.export', array_filter(['prodi_id' => $filters['prodi_id']])) }}"
                   class="inline-flex items-center rounded-full border border-[#9EFF4D]/35 bg-[#9EFF4D]/10 px-4 py-2 text-xs font-extrabold uppercase tracking-wider text-[#9EFF4D] transition hover:bg-[#9EFF4D] hover:text-[#060606]">
                    Export CSV Rekap
                </a>

                @if ($statusFilter === 'pending' && $cleanPendingCount > 0)
                    <form action="{{ route('admin.verifikasi.bulk-approve') }}" method="POST"
                          onsubmit="return confirm('Setujui massal {{ $cleanPendingCount }} pengajuan pending yang bersih (tanpa flag anomali)? Pengajuan yang memiliki flag tetap menunggu tinjauan manual.');">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center rounded-full bg-[#9EFF4D] px-4 py-2 text-xs font-extrabold uppercase tracking-wider text-[#060606] shadow-lime-sm transition hover:bg-[#B8FF78]">
                            ✓ Approve Bersih ({{ $cleanPendingCount }})
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-8 px-4 sm:px-6 lg:px-8">
            @if ($errors->any())
                <div class="rounded-2xl border border-rose-500/35 bg-rose-500/10 p-4 text-sm text-rose-200">
                    <p class="font-bold text-rose-300">Validasi gagal:</p>
                    <ul class="mt-1 list-disc space-y-0.5 ps-5 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Ringkasan Antrean Pending -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="gpa-card gpa-spotlight-card flex items-center justify-between p-5">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-widest text-zinc-400">Antrean Semester Pending</p>
                        <p class="mt-1 text-3xl font-extrabold tabular-nums text-[#9EFF4D]">{{ $pendingSemestersCount }}</p>
                    </div>
                    <x-status-badge status="pending" />
                </div>
                <div class="gpa-card gpa-spotlight-card flex items-center justify-between p-5">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-widest text-zinc-400">Antrean Kontribusi Pending</p>
                        <p class="mt-1 text-3xl font-extrabold tabular-nums text-[#9EFF4D]">{{ $pendingContributionsCount }}</p>
                    </div>
                    <x-status-badge status="pending" />
                </div>
            </div>

            <!-- Filter Pencarian, Universitas, Fakultas, Prodi & Anomali -->
            <form action="{{ route('admin.verifikasi.index') }}" method="GET"
                  class="gpa-card grid grid-cols-1 items-end gap-3 p-4 sm:grid-cols-12">
                <input type="hidden" name="status" value="{{ $statusFilter }}">

                <div class="sm:col-span-3">
                    <label for="admin-q" class="block text-[11px] font-bold uppercase tracking-wider text-zinc-400">Cari Mahasiswa / Judul</label>
                    <input id="admin-q" type="text" name="q" value="{{ $filters['q'] }}"
                           placeholder="Nama, email, judul..."
                           class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] px-3.5 py-2 text-sm text-white placeholder-zinc-500 focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                </div>

                <div class="sm:col-span-2">
                    <label for="admin-uni" class="block text-[11px] font-bold uppercase tracking-wider text-zinc-400">Universitas</label>
                    <select id="admin-uni" name="university_id"
                            class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] px-3 py-2 text-sm text-white focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                        @if (auth()->user()->isSuperAdmin())
                            <option value="">Semua Kampus</option>
                        @endif
                        @foreach ($universities as $uni)
                            <option value="{{ $uni->id }}" @selected((int) $filters['university_id'] === (int) $uni->id)>
                                {{ $uni->singkatan ?? $uni->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label for="admin-fac" class="block text-[11px] font-bold uppercase tracking-wider text-zinc-400">Fakultas</label>
                    <select id="admin-fac" name="faculty_id"
                            class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] px-3 py-2 text-sm text-white focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                        <option value="">Semua Fakultas</option>
                        @foreach ($faculties as $fac)
                            <option value="{{ $fac->id }}" @selected((int) $filters['faculty_id'] === (int) $fac->id)>
                                {{ $fac->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label for="admin-prodi" class="block text-[11px] font-bold uppercase tracking-wider text-zinc-400">Program Studi</label>
                    <select id="admin-prodi" name="prodi_id"
                            class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] px-3 py-2 text-sm text-white focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                        <option value="">Semua Prodi</option>
                        @foreach ($prodis as $prodi)
                            <option value="{{ $prodi->id }}" @selected((int) $filters['prodi_id'] === (int) $prodi->id)>
                                {{ $prodi->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-1">
                    <label class="flex items-center justify-center gap-1.5 rounded-2xl border border-white/15 bg-[#0B0C0B] px-2 py-2.5 text-xs font-bold text-amber-300" title="Tampilkan yang memiliki flag anomali saja">
                        <input type="checkbox" name="flagged" value="1" @checked($filters['flagged'])
                               class="rounded border-white/20 bg-black/40 text-[#9EFF4D] focus:ring-[#9EFF4D]">
                        <span>Flag</span>
                    </label>
                </div>

                <div class="flex items-center gap-2 sm:col-span-2">
                    <button type="submit"
                            class="flex-1 rounded-full bg-[#9EFF4D] px-4 py-2 text-xs font-extrabold uppercase tracking-wider text-[#060606] transition hover:bg-[#B8FF78]">
                        Filter
                    </button>
                    @if ($filters['q'] !== '' || $filters['university_id'] !== null || $filters['faculty_id'] !== null || $filters['prodi_id'] !== null || $filters['flagged'])
                        <a href="{{ route('admin.verifikasi.index', ['status' => $statusFilter]) }}"
                           class="rounded-full border border-white/15 px-3 py-2 text-xs font-bold text-zinc-300 transition hover:text-white">
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            <!-- Bagian 1: Verifikasi Semester -->
            <section class="space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-extrabold tracking-tight text-white">
                        Verifikasi Semester <span class="text-sm font-semibold text-zinc-400">({{ $semesters->count() }})</span>
                    </h3>
                </div>

                @if ($semesters->isEmpty())
                    <x-empty-state
                        title="Tidak ada semester berstatus {{ $statusFilter }}"
                        description="Antrean verifikasi semester untuk filter ini sedang kosong."
                    />
                @else
                    <div class="space-y-4">
                        @foreach ($semesters as $semester)
                            <div class="gpa-card gpa-spotlight-card p-6">
                                <div class="flex flex-wrap items-start justify-between gap-4">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2.5">
                                            <h4 class="text-base font-extrabold text-white">
                                                {{ $semester->user->name }} — Semester {{ $semester->semester_ke }}
                                            </h4>
                                            <x-status-badge :status="$semester->status" />
                                        </div>
                                        <p class="mt-1 text-xs text-zinc-400">
                                            {{ $semester->user->prodi?->nama ?? 'Prodi belum diatur' }}
                                            · Angkatan {{ $semester->user->angkatan ?? '-' }}
                                            · {{ $semester->courseGrades->count() }} MK
                                            · <strong class="text-white">{{ $semester->total_sks }} SKS</strong>
                                            · IPS Otomatis: <strong class="text-[#9EFF4D]">{{ number_format($semester->ips, 2) }}</strong>
                                        </p>

                                        @if (! empty($semester->flags))
                                            <div class="mt-3 flex flex-wrap gap-2">
                                                @foreach ($semester->flags as $flag)
                                                    <x-flag-badge :label="$flag['label']" :severity="$flag['severity']" />
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>

                                    <div class="flex items-center gap-2">
                                        @if ($semester->khs_path)
                                            <a href="{{ route('semesters.khs.download', $semester) }}"
                                               class="inline-flex items-center rounded-full border border-[#9EFF4D]/35 bg-[#9EFF4D]/10 px-4 py-2 text-xs font-bold text-[#9EFF4D] transition hover:bg-[#9EFF4D] hover:text-[#060606]">
                                                Unduh KHS
                                            </a>
                                        @else
                                            <span class="rounded-full border border-rose-500/30 bg-rose-500/10 px-3 py-1.5 text-xs font-semibold text-rose-300">
                                                KHS Kosong
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                @if ($semester->courseGrades->isNotEmpty())
                                    <div class="mt-4 overflow-x-auto rounded-2xl border border-white/10 bg-[#0B0C0B]">
                                        <table class="min-w-full divide-y divide-white/[0.06] text-xs">
                                            <thead>
                                                <tr class="text-zinc-400">
                                                    <th class="px-4 py-2.5 text-left font-bold uppercase tracking-wider">Mata Kuliah</th>
                                                    <th class="px-4 py-2.5 text-right font-bold uppercase tracking-wider">SKS</th>
                                                    <th class="px-4 py-2.5 text-right font-bold uppercase tracking-wider">Nilai</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-white/[0.05]">
                                                @foreach ($semester->courseGrades as $grade)
                                                    <tr>
                                                        <td class="px-4 py-2 font-medium text-zinc-200">{{ $grade->nama_mk }}</td>
                                                        <td class="px-4 py-2 text-right tabular-nums text-zinc-400">{{ $grade->sks }}</td>
                                                        <td class="px-4 py-2 text-right font-bold text-[#9EFF4D]">{{ $grade->nilai }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif

                                <!-- Form Keputusan Verifikasi Semester -->
                                <form action="{{ route('admin.verifikasi.semester', $semester) }}" method="POST"
                                      x-data="{ note: @js(old('catatan_verifikator', $semester->catatan_verifikator ?? '')) }"
                                      class="mt-4 space-y-3 border-t border-white/10 pt-4">
                                    @csrf
                                    @method('PATCH')

                                    <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                        <span class="font-semibold text-zinc-500">Template catatan cepat:</span>
                                        @foreach (['Sesuai KHS asli.', 'KHS buram atau tidak terbaca, mohon unggah ulang.', 'Nilai mata kuliah tidak sesuai dengan KHS.', 'Total SKS tidak sesuai KHS.'] as $preset)
                                            <button type="button" @click="note = @js($preset)"
                                                    class="rounded-full border border-white/10 bg-white/5 px-2.5 py-0.5 font-semibold text-zinc-300 transition hover:border-[#9EFF4D]/40 hover:text-[#9EFF4D]">
                                                {{ $preset }}
                                            </button>
                                        @endforeach
                                    </div>

                                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                                        <div class="flex-1">
                                            <x-input-label :for="'catatan-sem-'.$semester->id" value="Catatan Verifikator (Wajib jika ditolak)" />
                                            <x-text-input
                                                :id="'catatan-sem-'.$semester->id"
                                                name="catatan_verifikator"
                                                type="text"
                                                x-model="note"
                                                class="mt-1.5 block w-full text-sm"
                                                placeholder="mis. Nilai sesuai KHS / KHS buram, unggah ulang"
                                            />
                                        </div>

                                        <div class="flex items-center gap-2.5">
                                            <button type="submit" name="status" value="approved"
                                                    class="inline-flex items-center justify-center rounded-full bg-[#9EFF4D] px-4 py-2.5 text-xs font-extrabold uppercase tracking-wider text-[#060606] shadow-lime-sm transition hover:bg-[#B8FF78]">
                                                Approve
                                            </button>
                                            <button type="submit" name="status" value="rejected"
                                                    class="inline-flex items-center justify-center rounded-full border border-rose-500/40 bg-rose-600/90 px-4 py-2.5 text-xs font-extrabold uppercase tracking-wider text-white transition hover:bg-rose-500">
                                                Reject
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <!-- Bagian 2: Verifikasi Kontribusi -->
            <section class="space-y-4">
                <h3 class="text-lg font-extrabold tracking-tight text-white">
                    Verifikasi Kontribusi <span class="text-sm font-semibold text-zinc-400">({{ $contributions->count() }})</span>
                </h3>

                @if ($contributions->isEmpty())
                    <x-empty-state
                        title="Tidak ada kontribusi berstatus {{ $statusFilter }}"
                        description="Antrean verifikasi kontribusi untuk filter ini sedang kosong."
                    />
                @else
                    <div class="space-y-4">
                        @foreach ($contributions as $contribution)
                            <div class="gpa-card gpa-spotlight-card p-6">
                                <div class="flex flex-wrap items-start justify-between gap-4">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2.5">
                                            <h4 class="text-base font-extrabold text-white">{{ $contribution->judul }}</h4>
                                            <x-status-badge :status="$contribution->status" />
                                        </div>
                                        <p class="mt-1 text-xs text-zinc-400">
                                            {{ $contribution->user->name }}
                                            ({{ $contribution->user->prodi?->nama ?? 'Prodi belum diatur' }})
                                            · Kategori: <strong class="capitalize text-zinc-200">{{ $contribution->kategori }}</strong>
                                            · Tingkat: <strong class="capitalize text-zinc-200">{{ $contribution->tingkat }}</strong>
                                            (<strong class="text-[#9EFF4D]">+{{ $contribution->poin }} poin</strong>)
                                        </p>

                                        @if (! empty($contribution->flags))
                                            <div class="mt-3 flex flex-wrap gap-2">
                                                @foreach ($contribution->flags as $flag)
                                                    <x-flag-badge :label="$flag['label']" :severity="$flag['severity']" />
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('contributions.bukti.download', [$contribution, 'inline' => 1]) }}"
                                           target="_blank" rel="noopener"
                                           class="inline-flex items-center rounded-full border border-white/15 bg-white/5 px-3.5 py-2 text-xs font-bold text-zinc-200 transition hover:border-[#9EFF4D]/40 hover:text-[#9EFF4D]">
                                            Lihat Bukti
                                        </a>
                                        <a href="{{ route('contributions.bukti.download', $contribution) }}"
                                           class="inline-flex items-center rounded-full border border-[#9EFF4D]/35 bg-[#9EFF4D]/10 px-4 py-2 text-xs font-bold text-[#9EFF4D] transition hover:bg-[#9EFF4D] hover:text-[#060606]">
                                            Unduh Bukti
                                        </a>
                                    </div>
                                </div>

                                <form action="{{ route('admin.verifikasi.contribution', $contribution) }}" method="POST"
                                      x-data="{ note: @js(old('catatan_verifikator', $contribution->catatan_verifikator ?? '')) }"
                                      class="mt-4 space-y-3 border-t border-white/10 pt-4">
                                    @csrf
                                    @method('PATCH')

                                    <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                        <span class="font-semibold text-zinc-500">Template catatan cepat:</span>
                                        @foreach (['Sertifikat/bukti valid.', 'Nama mahasiswa tidak tercantum pada bukti.', 'Tingkat prestasi tidak sesuai dokumen bukti.', 'Bukti buram atau terpotong, mohon unggah ulang.'] as $preset)
                                            <button type="button" @click="note = @js($preset)"
                                                    class="rounded-full border border-white/10 bg-white/5 px-2.5 py-0.5 font-semibold text-zinc-300 transition hover:border-[#9EFF4D]/40 hover:text-[#9EFF4D]">
                                                {{ $preset }}
                                            </button>
                                        @endforeach
                                    </div>

                                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                                        <div class="flex-1">
                                            <x-input-label :for="'catatan-ktr-'.$contribution->id" value="Catatan Verifikator (Wajib jika ditolak)" />
                                            <x-text-input
                                                :id="'catatan-ktr-'.$contribution->id"
                                                name="catatan_verifikator"
                                                type="text"
                                                x-model="note"
                                                class="mt-1.5 block w-full text-sm"
                                                placeholder="mis. Sertifikat valid / Nama tidak sesuai bukti"
                                            />
                                        </div>

                                        <div class="flex items-center gap-2.5">
                                            <button type="submit" name="status" value="approved"
                                                    class="inline-flex items-center justify-center rounded-full bg-[#9EFF4D] px-4 py-2.5 text-xs font-extrabold uppercase tracking-wider text-[#060606] shadow-lime-sm transition hover:bg-[#B8FF78]">
                                                Approve
                                            </button>
                                            <button type="submit" name="status" value="rejected"
                                                    class="inline-flex items-center justify-center rounded-full border border-rose-500/40 bg-rose-600/90 px-4 py-2.5 text-xs font-extrabold uppercase tracking-wider text-white transition hover:bg-rose-500">
                                                Reject
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
