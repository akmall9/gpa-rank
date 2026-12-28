<x-app-layout>
    @php
        $gradeOptions = \App\Http\Requests\CourseGradeRequest::VALID_GRADES;
        $gradeWeights = \App\Services\ScoreService::GRADE_WEIGHTS;
    @endphp

    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <h2 class="text-xl font-extrabold tracking-tight text-white">Semester {{ $semester->semester_ke }}</h2>
                <x-status-badge :status="$semester->status" />
            </div>
            <div class="flex items-center gap-4 text-xs font-semibold">
                @if ($canEdit)
                    <a href="{{ route('semesters.edit', $semester) }}" class="text-zinc-300 underline transition hover:text-[#9EFF4D]">
                        Edit Nomor Semester
                    </a>
                @endif
                <a href="{{ route('semesters.index') }}" class="text-zinc-400 transition hover:text-[#9EFF4D]">
                    ← Kembali
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if ($semester->status === \App\Models\Semester::STATUS_REJECTED && $semester->catatan_verifikator)
                <div class="rounded-2xl border border-rose-500/35 bg-rose-500/10 p-4">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-rose-300">Catatan Verifikator (Ditolak)</h3>
                    <p class="mt-1 text-sm text-rose-200">{{ $semester->catatan_verifikator }}</p>
                </div>
            @endif

            <!-- Ringkasan IPS & SKS -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="gpa-card gpa-spotlight-card border-[#9EFF4D]/35 p-5">
                    <p class="text-[11px] font-bold uppercase tracking-widest text-zinc-400">IPS Otomatis (Server)</p>
                    <p class="mt-2 text-4xl font-extrabold tabular-nums text-[#9EFF4D]">{{ number_format($ips, 2) }}</p>
                    <p class="mt-1 text-xs text-zinc-500">Dihitung otomatis dari nilai mata kuliah berbobot SKS.</p>
                </div>
                <div class="gpa-card gpa-spotlight-card p-5">
                    <p class="text-[11px] font-bold uppercase tracking-widest text-zinc-400">Total SKS</p>
                    <p class="mt-2 text-4xl font-extrabold tabular-nums text-white">{{ $totalSks }}</p>
                    <p class="mt-1 text-xs text-zinc-500">{{ $semester->courseGrades->count() }} mata kuliah tercatat.</p>
                    @if (! empty($gradeDistribution))
                        <div class="mt-2.5 flex flex-wrap gap-1.5">
                            @foreach ($gradeOptions as $opt)
                                @if (! empty($gradeDistribution[$opt]))
                                    <span class="rounded-full border border-white/10 bg-white/5 px-2 py-0.5 text-[10px] font-bold text-zinc-300">
                                        {{ $opt }}: <strong class="text-[#9EFF4D]">{{ $gradeDistribution[$opt] }}</strong>
                                    </span>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="gpa-card gpa-spotlight-card p-5">
                    <p class="text-[11px] font-bold uppercase tracking-widest text-zinc-400">Dokumen KHS (Private)</p>
                    @if ($semester->khs_path)
                        <p class="mt-2 text-base font-bold text-[#9EFF4D]">✓ Sudah diunggah</p>
                        <div class="mt-1 flex flex-wrap items-center gap-3 text-xs font-semibold">
                            <a href="{{ route('semesters.khs.download', [$semester, 'inline' => 1]) }}"
                               target="_blank" rel="noopener"
                               class="text-white underline hover:text-[#9EFF4D]">
                                Lihat di Browser
                            </a>
                            <a href="{{ route('semesters.khs.download', $semester) }}"
                               class="text-zinc-300 underline hover:text-[#9EFF4D]">
                                Unduh KHS →
                            </a>
                        </div>
                    @else
                        <p class="mt-2 text-base font-bold text-amber-300">Belum diunggah</p>
                        <p class="mt-1 text-xs text-zinc-500">Wajib diunggah sebelum mengajukan verifikasi.</p>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Daftar & Form Nilai Mata Kuliah -->
                <div class="space-y-6 lg:col-span-2">
                    @if ($canEdit)
                        <div class="gpa-card gpa-spotlight-card p-6"
                             x-data="{
                                mode: 'single',
                                existingBobot: {{ (float) $semester->courseGrades->sum(fn ($g) => ($gradeWeights[$g->nilai] ?? 0.0) * $g->sks) }},
                                existingSks: {{ $totalSks }},
                                weights: @js($gradeWeights),
                                newSks: {{ (int) old('sks', 3) }},
                                newNilai: '{{ old('nilai', 'A') }}',
                                bulkRows: [
                                    { nama_mk: '', sks: 3, nilai: 'A' },
                                    { nama_mk: '', sks: 3, nilai: 'AB' }
                                ],
                                addBulkRow() {
                                    if (this.bulkRows.length < 20) {
                                        this.bulkRows.push({ nama_mk: '', sks: 3, nilai: 'A' });
                                    }
                                },
                                removeBulkRow(idx) {
                                    if (this.bulkRows.length > 1) {
                                        this.bulkRows.splice(idx, 1);
                                    }
                                },
                                get previewIps() {
                                    if (this.mode === 'bulk') {
                                        let addedSks = 0;
                                        let addedBobot = 0;
                                        for (const row of this.bulkRows) {
                                            const s = Number(row.sks) || 0;
                                            const w = Number(this.weights[row.nilai] ?? 0);
                                            addedSks += s;
                                            addedBobot += w * s;
                                        }
                                        const totalSks = this.existingSks + addedSks;
                                        if (totalSks <= 0) return '0.00';
                                        return ((this.existingBobot + addedBobot) / totalSks).toFixed(2);
                                    }
                                    const s = Number(this.newSks) || 0;
                                    const w = Number(this.weights[this.newNilai] ?? 0);
                                    const totalSks = this.existingSks + s;
                                    if (totalSks <= 0) return '0.00';
                                    return ((this.existingBobot + (w * s)) / totalSks).toFixed(2);
                                }
                             }">
                            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <h3 class="text-base font-extrabold text-white">Tambah Mata Kuliah</h3>
                                    <div class="inline-flex rounded-full border border-white/10 bg-[#0B0C0B] p-0.5 text-[11px] font-bold">
                                        <button type="button" @click="mode = 'single'"
                                                :class="mode === 'single' ? 'bg-[#9EFF4D] text-[#060606]' : 'text-zinc-400 hover:text-white'"
                                                class="rounded-full px-2.5 py-0.5 transition">
                                            1 MK
                                        </button>
                                        <button type="button" @click="mode = 'bulk'"
                                                :class="mode === 'bulk' ? 'bg-[#9EFF4D] text-[#060606]' : 'text-zinc-400 hover:text-white'"
                                                class="rounded-full px-2.5 py-0.5 transition">
                                            Banyak MK
                                        </button>
                                    </div>
                                </div>
                                <span class="rounded-full border border-[#9EFF4D]/25 bg-[#9EFF4D]/10 px-3 py-1 text-xs font-semibold text-zinc-300">
                                    Simulasi IPS:
                                    <strong class="tabular-nums text-[#9EFF4D]" x-text="previewIps"></strong>
                                </span>
                            </div>

                            <form x-show="mode === 'single'" action="{{ route('semesters.grades.store', $semester) }}" method="POST"
                                  class="grid grid-cols-1 items-end gap-4 sm:grid-cols-12">
                                @csrf

                                <div class="sm:col-span-5">
                                    <x-input-label for="nama_mk" value="Nama Mata Kuliah" />
                                    <x-text-input id="nama_mk" name="nama_mk" type="text" maxlength="120"
                                                  class="mt-1.5 block w-full" :value="old('nama_mk')" required
                                                  placeholder="mis. Pemrograman Web" />
                                    <x-input-error class="mt-1" :messages="$errors->get('nama_mk')" />
                                </div>

                                <div class="sm:col-span-2">
                                    <x-input-label for="sks" value="SKS" />
                                    <x-text-input id="sks" name="sks" type="number" min="1" max="6"
                                                  x-model="newSks" class="mt-1.5 block w-full"
                                                  :value="old('sks', 3)" required />
                                    <x-input-error class="mt-1" :messages="$errors->get('sks')" />
                                </div>

                                <div class="sm:col-span-2">
                                    <x-input-label for="nilai" value="Nilai" />
                                    <select id="nilai" name="nilai" x-model="newNilai"
                                            class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] text-white shadow-sm focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40"
                                            required>
                                        @foreach ($gradeOptions as $option)
                                            <option value="{{ $option }}" @selected(old('nilai', 'A') === $option)>
                                                {{ $option }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <x-input-error class="mt-1" :messages="$errors->get('nilai')" />
                                </div>

                                <div class="sm:col-span-3">
                                    <x-primary-button class="w-full justify-center">Tambah</x-primary-button>
                                </div>
                            </form>

                            <form x-show="mode === 'bulk'" x-cloak action="{{ route('semesters.grades.bulk', $semester) }}" method="POST"
                                  class="space-y-3">
                                @csrf
                                <template x-for="(row, idx) in bulkRows" :key="idx">
                                    <div class="grid grid-cols-1 items-center gap-2.5 sm:grid-cols-12">
                                        <div class="sm:col-span-6">
                                            <input type="text" :name="'grades[' + idx + '][nama_mk]'" x-model="row.nama_mk"
                                                   required maxlength="120" placeholder="Nama mata kuliah..."
                                                   class="block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] px-3.5 py-2 text-sm text-white placeholder-zinc-500 focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                                        </div>
                                        <div class="sm:col-span-2">
                                            <input type="number" :name="'grades[' + idx + '][sks]'" x-model="row.sks"
                                                   min="1" max="6" required
                                                   class="block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] px-3 py-2 text-sm text-white focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                                        </div>
                                        <div class="sm:col-span-3">
                                            <select :name="'grades[' + idx + '][nilai]'" x-model="row.nilai" required
                                                    class="block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] px-3 py-2 text-sm text-white focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                                                @foreach ($gradeOptions as $option)
                                                    <option value="{{ $option }}">{{ $option }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="text-right sm:col-span-1">
                                            <button type="button" @click="removeBulkRow(idx)" x-show="bulkRows.length > 1"
                                                    class="text-xs font-bold text-rose-400 hover:text-rose-300">
                                                ✕
                                            </button>
                                        </div>
                                    </div>
                                </template>

                                <div class="flex flex-wrap items-center justify-between gap-2 pt-2">
                                    <button type="button" @click="addBulkRow()"
                                            class="rounded-full border border-white/15 bg-white/5 px-3.5 py-1.5 text-xs font-bold text-zinc-200 transition hover:border-[#9EFF4D]/40 hover:text-[#9EFF4D]">
                                        + Tambah Baris
                                    </button>
                                    <x-primary-button>Simpan Semua MK</x-primary-button>
                                </div>
                            </form>
                        </div>
                    @endif

                    <div class="gpa-card overflow-hidden">
                        <div class="border-b border-white/10 px-6 py-4">
                            <h3 class="text-base font-extrabold text-white">Daftar Mata Kuliah</h3>
                        </div>

                        @if ($semester->courseGrades->isEmpty())
                            <div class="p-8 text-center text-sm text-zinc-400">
                                Belum ada mata kuliah yang ditambahkan untuk semester ini.
                            </div>
                        @else
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-white/10 text-sm">
                                    <thead class="bg-white/[0.03]">
                                        <tr>
                                            <th class="px-6 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-400">Mata Kuliah</th>
                                            <th class="px-6 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-400">SKS</th>
                                            <th class="px-6 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-400">Nilai</th>
                                            @if ($canEdit)
                                                <th class="px-6 py-3 text-right text-[11px] font-bold uppercase tracking-wider text-zinc-400">Aksi</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-white/[0.06]">
                                        @foreach ($semester->courseGrades as $grade)
                                            <tr x-data="{ editing: false }" class="transition hover:bg-white/[0.025]">
                                                <td class="px-6 py-4 text-white" :colspan="editing ? 3 : 1">
                                                    <span x-show="!editing" class="font-semibold">{{ $grade->nama_mk }}</span>
                                                    @if ($canEdit)
                                                        <form x-show="editing" x-cloak id="edit-grade-{{ $grade->id }}"
                                                              action="{{ route('semesters.grades.update', [$semester, $grade]) }}"
                                                              method="POST" class="flex flex-col gap-2 sm:flex-row">
                                                            @csrf
                                                            @method('PUT')
                                                            <input type="text" name="nama_mk" value="{{ $grade->nama_mk }}" required maxlength="120"
                                                                   class="flex-1 rounded-xl border border-white/15 bg-[#0B0C0B] text-sm text-white focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                                                            <input type="number" name="sks" value="{{ $grade->sks }}" min="1" max="6" required
                                                                   class="w-20 rounded-xl border border-white/15 bg-[#0B0C0B] text-sm text-white focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                                                            <select name="nilai" required
                                                                    class="w-24 rounded-xl border border-white/15 bg-[#0B0C0B] text-sm text-white focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                                                                @foreach ($gradeOptions as $option)
                                                                    <option value="{{ $option }}" @selected($grade->nilai === $option)>{{ $option }}</option>
                                                                @endforeach
                                                            </select>
                                                        </form>
                                                    @endif
                                                </td>
                                                <td class="whitespace-nowrap px-6 py-4 tabular-nums text-zinc-300" x-show="!editing">
                                                    {{ $grade->sks }}
                                                </td>
                                                <td class="whitespace-nowrap px-6 py-4 font-extrabold text-[#9EFF4D]" x-show="!editing">
                                                    {{ $grade->nilai }}
                                                </td>
                                                @if ($canEdit)
                                                    <td class="whitespace-nowrap px-6 py-4 text-right text-xs font-semibold space-x-2">
                                                        <template x-if="!editing">
                                                            <span class="space-x-3">
                                                                <button type="button" @click="editing = true" class="text-zinc-300 hover:text-[#9EFF4D]">
                                                                    Edit
                                                                </button>
                                                                <form action="{{ route('semesters.grades.destroy', [$semester, $grade]) }}"
                                                                      method="POST" class="inline"
                                                                      onsubmit="return confirm('Hapus mata kuliah {{ addslashes($grade->nama_mk) }}?');">
                                                                    @csrf
                                                                    @method('DELETE')
                                                                    <button type="submit" class="text-rose-400 hover:text-rose-300">
                                                                        Hapus
                                                                    </button>
                                                                </form>
                                                            </span>
                                                        </template>
                                                        <template x-if="editing">
                                                            <span class="space-x-2">
                                                                <button type="submit" form="edit-grade-{{ $grade->id }}" class="font-bold text-[#9EFF4D] hover:text-[#B8FF78]">
                                                                    Simpan
                                                                </button>
                                                                <button type="button" @click="editing = false" class="text-zinc-400 hover:text-white">
                                                                    Batal
                                                                </button>
                                                            </span>
                                                        </template>
                                                    </td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Sidebar Upload KHS & Ajukan Verifikasi -->
                <div class="space-y-6">
                    <div class="gpa-card gpa-spotlight-card p-6">
                        <h3 class="text-base font-extrabold text-white">Unggah Dokumen KHS</h3>
                        <p class="mt-1 text-xs leading-relaxed text-zinc-400">
                            Format PDF, JPG, JPEG, atau PNG (maks. 2 MB). Disimpan di storage private dan hanya dapat diakses oleh kamu dan admin.
                        </p>

                        @if ($canEdit)
                            <form action="{{ route('semesters.khs.upload', $semester) }}" method="POST"
                                  enctype="multipart/form-data" class="mt-4 space-y-4">
                                @csrf

                                <div>
                                    <input id="khs" name="khs" type="file" accept=".pdf,.jpg,.jpeg,.png" required
                                           class="block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] text-xs text-zinc-300 file:mr-3 file:rounded-full file:border-0 file:bg-[#9EFF4D] file:px-3.5 file:py-2 file:text-xs file:font-extrabold file:text-[#060606] hover:file:bg-[#B8FF78]">
                                    <x-input-error class="mt-2" :messages="$errors->get('khs')" />
                                </div>

                                <x-primary-button class="w-full justify-center">
                                    {{ $semester->khs_path ? 'Ganti Dokumen KHS' : 'Unggah KHS' }}
                                </x-primary-button>
                            </form>
                        @else
                            <p class="mt-4 text-xs text-zinc-400">
                                Dokumen KHS tidak dapat diubah saat status semester <strong class="text-white">{{ $semester->status }}</strong>.
                            </p>
                        @endif
                    </div>

                    <div class="gpa-card gpa-spotlight-card p-6">
                        <h3 class="text-base font-extrabold text-white">Pengajuan Verifikasi</h3>

                        @if ($canEdit)
                            <p class="mt-1 text-xs leading-relaxed text-zinc-400">
                                Pastikan seluruh mata kuliah sudah sesuai KHS dan dokumen KHS sudah diunggah sebelum mengajukan.
                            </p>

                            <ul class="mt-3 space-y-1.5 rounded-2xl border border-white/10 bg-[#0B0C0B] p-3.5 text-xs">
                                <li class="flex items-center gap-2 {{ $readinessChecklist['has_grades'] ? 'text-[#9EFF4D]' : 'text-rose-300' }}">
                                    <span>{{ $readinessChecklist['has_grades'] ? '✓' : '✕' }}</span>
                                    <span>Minimal 1 mata kuliah tercatat</span>
                                </li>
                                <li class="flex items-center gap-2 {{ $readinessChecklist['sks_normal'] ? 'text-[#9EFF4D]' : 'text-amber-300' }}">
                                    <span>{{ $readinessChecklist['sks_normal'] ? '✓' : '!' }}</span>
                                    <span>Total SKS wajar (1–24 SKS)</span>
                                </li>
                                <li class="flex items-center gap-2 {{ $readinessChecklist['has_khs'] ? 'text-[#9EFF4D]' : 'text-rose-300' }}">
                                    <span>{{ $readinessChecklist['has_khs'] ? '✓' : '✕' }}</span>
                                    <span>Dokumen KHS sudah diunggah</span>
                                </li>
                            </ul>

                            <form action="{{ route('semesters.submit', $semester) }}" method="POST" class="mt-4"
                                  onsubmit="return confirm('Ajukan Semester {{ $semester->semester_ke }} untuk diverifikasi admin? Data tidak dapat diubah selama menunggu verifikasi.');">
                                @csrf
                                <button type="submit"
                                        class="gpa-magnetic inline-flex w-full items-center justify-center rounded-full bg-[#9EFF4D] px-5 py-2.5 text-xs font-extrabold uppercase tracking-wider text-[#060606] shadow-lime-sm transition hover:bg-[#B8FF78]">
                                    Ajukan Verifikasi
                                </button>
                            </form>
                        @elseif ($semester->status === \App\Models\Semester::STATUS_PENDING)
                            <p class="mt-2 text-xs text-amber-300">
                                Semester ini sedang menunggu verifikasi admin dan tidak dapat diubah sementara.
                            </p>
                        @elseif ($semester->status === \App\Models\Semester::STATUS_APPROVED)
                            <p class="mt-2 text-xs text-[#9EFF4D]">
                                Semester ini telah disetujui admin dan sudah masuk ke perhitungan skor komposit.
                            </p>
                        @endif
                    </div>

                    @can('delete', $semester)
                        <div class="gpa-card gpa-spotlight-card border-rose-500/20 p-6">
                            <h3 class="text-sm font-extrabold text-rose-400">Hapus Semester</h3>
                            <p class="mt-1 text-xs text-zinc-400">Menghapus semester juga menghapus seluruh nilai mata kuliah dan file KHS terkait.</p>
                            <form action="{{ route('semesters.destroy', $semester) }}" method="POST" class="mt-4"
                                  onsubmit="return confirm('Yakin ingin menghapus Semester {{ $semester->semester_ke }}?');">
                                @csrf
                                @method('DELETE')
                                <x-danger-button class="w-full justify-center">Hapus Semester</x-danger-button>
                            </form>
                        </div>
                    @endcan
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
