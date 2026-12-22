<x-app-layout>
    @php
        $statusStyles = [
            'draft' => 'bg-gray-100 text-gray-700',
            'pending' => 'bg-amber-100 text-amber-800',
            'approved' => 'bg-green-100 text-green-800',
            'rejected' => 'bg-red-100 text-red-800',
        ];
        $gradeOptions = \App\Http\Requests\CourseGradeRequest::VALID_GRADES;
        $gradeWeights = \App\Services\ScoreService::GRADE_WEIGHTS;
    @endphp

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-center gap-3">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Semester {{ $semester->semester_ke }}
                </h2>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold uppercase {{ $statusStyles[$semester->status] ?? 'bg-gray-100 text-gray-700' }}">
                    {{ $semester->status }}
                </span>
            </div>
            <div class="flex items-center gap-4 text-sm">
                @if ($canEdit)
                    <a href="{{ route('semesters.edit', $semester) }}" class="text-gray-600 hover:text-gray-900 underline">
                        Edit Nomor Semester
                    </a>
                @endif
                <a href="{{ route('semesters.index') }}" class="text-gray-600 hover:text-gray-900 underline">
                    &larr; Kembali
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="rounded-md bg-green-50 border border-green-200 p-4 text-sm text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-md bg-red-50 border border-red-200 p-4 text-sm text-red-800">
                    {{ session('error') }}
                </div>
            @endif

            @if ($semester->status === \App\Models\Semester::STATUS_REJECTED && $semester->catatan_verifikator)
                <div class="rounded-md bg-red-50 border border-red-300 p-4">
                    <h3 class="text-sm font-semibold text-red-800">Catatan Verifikator (Ditolak)</h3>
                    <p class="mt-1 text-sm text-red-700">{{ $semester->catatan_verifikator }}</p>
                </div>
            @endif

            <!-- Ringkasan IPS & SKS -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">IPS Otomatis (Server)</p>
                    <p class="mt-2 text-3xl font-bold text-indigo-700">{{ number_format($ips, 2) }}</p>
                    <p class="mt-1 text-xs text-gray-400">Dihitung otomatis dari nilai mata kuliah berbobot SKS.</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Total SKS</p>
                    <p class="mt-2 text-3xl font-bold text-gray-900">{{ $totalSks }}</p>
                    <p class="mt-1 text-xs text-gray-400">{{ $semester->courseGrades->count() }} mata kuliah tercatat.</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Dokumen KHS</p>
                    @if ($semester->khs_path)
                        <p class="mt-2 text-sm font-semibold text-green-700">Sudah diunggah</p>
                        <a href="{{ route('semesters.khs.download', $semester) }}"
                           class="mt-1 inline-block text-sm text-indigo-600 hover:text-indigo-800 underline">
                            Unduh file KHS
                        </a>
                    @else
                        <p class="mt-2 text-sm font-semibold text-amber-700">Belum diunggah</p>
                        <p class="mt-1 text-xs text-gray-400">Wajib diunggah sebelum mengajukan verifikasi.</p>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Daftar & Form Nilai Mata Kuliah -->
                <div class="lg:col-span-2 space-y-6">
                    @if ($canEdit)
                        <div class="bg-white shadow-sm sm:rounded-lg p-6"
                             x-data="{
                                existingBobot: {{ (float) $semester->courseGrades->sum(fn ($g) => ($gradeWeights[$g->nilai] ?? 0.0) * $g->sks) }},
                                existingSks: {{ $totalSks }},
                                weights: @js($gradeWeights),
                                newSks: {{ (int) old('sks', 3) }},
                                newNilai: '{{ old('nilai', 'A') }}',
                                get previewIps() {
                                    const s = Number(this.newSks) || 0;
                                    const w = Number(this.weights[this.newNilai] ?? 0);
                                    const totalSks = this.existingSks + s;
                                    if (totalSks <= 0) return '0.00';
                                    return ((this.existingBobot + (w * s)) / totalSks).toFixed(2);
                                }
                             }">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                                <h3 class="text-base font-semibold text-gray-900">Tambah Mata Kuliah</h3>
                                <span class="text-xs text-gray-500">
                                    Simulasi IPS setelah tambah:
                                    <strong class="text-indigo-700" x-text="previewIps"></strong>
                                </span>
                            </div>

                            <form action="{{ route('semesters.grades.store', $semester) }}" method="POST"
                                  class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-end">
                                @csrf

                                <div class="sm:col-span-6">
                                    <x-input-label for="nama_mk" value="Nama Mata Kuliah" />
                                    <x-text-input id="nama_mk" name="nama_mk" type="text" maxlength="120"
                                                  class="mt-1 block w-full" :value="old('nama_mk')" required
                                                  placeholder="mis. Pemrograman Web" />
                                    <x-input-error class="mt-1" :messages="$errors->get('nama_mk')" />
                                </div>

                                <div class="sm:col-span-2">
                                    <x-input-label for="sks" value="SKS" />
                                    <x-text-input id="sks" name="sks" type="number" min="1" max="6"
                                                  x-model="newSks" class="mt-1 block w-full"
                                                  :value="old('sks', 3)" required />
                                    <x-input-error class="mt-1" :messages="$errors->get('sks')" />
                                </div>

                                <div class="sm:col-span-2">
                                    <x-input-label for="nilai" value="Nilai" />
                                    <select id="nilai" name="nilai" x-model="newNilai"
                                            class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                            required>
                                        @foreach ($gradeOptions as $option)
                                            <option value="{{ $option }}" @selected(old('nilai', 'A') === $option)>
                                                {{ $option }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <x-input-error class="mt-1" :messages="$errors->get('nilai')" />
                                </div>

                                <div class="sm:col-span-2">
                                    <x-primary-button class="w-full justify-center">Tambah</x-primary-button>
                                </div>
                            </form>
                        </div>
                    @endif

                    <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                        <div class="px-6 py-4 border-b border-gray-100">
                            <h3 class="text-base font-semibold text-gray-900">Daftar Mata Kuliah</h3>
                        </div>

                        @if ($semester->courseGrades->isEmpty())
                            <div class="p-8 text-center text-sm text-gray-500">
                                Belum ada mata kuliah yang ditambahkan untuk semester ini.
                            </div>
                        @else
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Mata Kuliah</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">SKS</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nilai</th>
                                            @if ($canEdit)
                                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        @foreach ($semester->courseGrades as $grade)
                                            <tr x-data="{ editing: false }">
                                                <td class="px-6 py-4 text-sm text-gray-900" :colspan="editing ? 3 : 1">
                                                    <span x-show="!editing">{{ $grade->nama_mk }}</span>
                                                    @if ($canEdit)
                                                        <form x-show="editing" x-cloak id="edit-grade-{{ $grade->id }}"
                                                              action="{{ route('semesters.grades.update', [$semester, $grade]) }}"
                                                              method="POST" class="flex flex-col sm:flex-row gap-2">
                                                            @csrf
                                                            @method('PUT')
                                                            <input type="text" name="nama_mk" value="{{ $grade->nama_mk }}" required maxlength="120"
                                                                   class="flex-1 border-gray-300 rounded-md shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                                            <input type="number" name="sks" value="{{ $grade->sks }}" min="1" max="6" required
                                                                   class="w-20 border-gray-300 rounded-md shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                                            <select name="nilai" required
                                                                    class="w-24 border-gray-300 rounded-md shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                                                @foreach ($gradeOptions as $option)
                                                                    <option value="{{ $option }}" @selected($grade->nilai === $option)>{{ $option }}</option>
                                                                @endforeach
                                                            </select>
                                                        </form>
                                                    @endif
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700" x-show="!editing">
                                                    {{ $grade->sks }}
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900" x-show="!editing">
                                                    {{ $grade->nilai }}
                                                </td>
                                                @if ($canEdit)
                                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                                        <template x-if="!editing">
                                                            <span class="space-x-3">
                                                                <button type="button" @click="editing = true" class="text-indigo-600 hover:text-indigo-900">
                                                                    Edit
                                                                </button>
                                                                <form action="{{ route('semesters.grades.destroy', [$semester, $grade]) }}"
                                                                      method="POST" class="inline"
                                                                      onsubmit="return confirm('Hapus mata kuliah {{ addslashes($grade->nama_mk) }}?');">
                                                                    @csrf
                                                                    @method('DELETE')
                                                                    <button type="submit" class="text-red-600 hover:text-red-900">
                                                                        Hapus
                                                                    </button>
                                                                </form>
                                                            </span>
                                                        </template>
                                                        <template x-if="editing">
                                                            <span class="space-x-2">
                                                                <button type="submit" form="edit-grade-{{ $grade->id }}" class="text-green-700 hover:text-green-900 font-semibold">
                                                                    Simpan
                                                                </button>
                                                                <button type="button" @click="editing = false" class="text-gray-500 hover:text-gray-800">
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
                    <div class="bg-white shadow-sm sm:rounded-lg p-6">
                        <h3 class="text-base font-semibold text-gray-900">Unggah Dokumen KHS</h3>
                        <p class="mt-1 text-xs text-gray-500">
                            Format PDF, JPG, JPEG, atau PNG (maks. 2 MB). Disimpan di storage private dan hanya dapat diakses oleh kamu dan admin.
                        </p>

                        @if ($canEdit)
                            <form action="{{ route('semesters.khs.upload', $semester) }}" method="POST"
                                  enctype="multipart/form-data" class="mt-4 space-y-4">
                                @csrf

                                <div>
                                    <input id="khs" name="khs" type="file" accept=".pdf,.jpg,.jpeg,.png" required
                                           class="block w-full text-sm text-gray-700 file:mr-4 file:py-2 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                                    <x-input-error class="mt-2" :messages="$errors->get('khs')" />
                                </div>

                                <x-primary-button class="w-full justify-center">
                                    {{ $semester->khs_path ? 'Ganti Dokumen KHS' : 'Unggah KHS' }}
                                </x-primary-button>
                            </form>
                        @else
                            <p class="mt-4 text-sm text-gray-500">
                                Dokumen KHS tidak dapat diubah saat status semester <strong>{{ $semester->status }}</strong>.
                            </p>
                        @endif
                    </div>

                    <div class="bg-white shadow-sm sm:rounded-lg p-6">
                        <h3 class="text-base font-semibold text-gray-900">Pengajuan Verifikasi</h3>

                        @if ($canEdit)
                            <p class="mt-1 text-xs text-gray-500">
                                Pastikan seluruh mata kuliah sudah sesuai KHS dan dokumen KHS sudah diunggah sebelum mengajukan.
                            </p>
                            <form action="{{ route('semesters.submit', $semester) }}" method="POST" class="mt-4"
                                  onsubmit="return confirm('Ajukan Semester {{ $semester->semester_ke }} untuk diverifikasi admin? Data tidak dapat diubah selama menunggu verifikasi.');">
                                @csrf
                                <button type="submit"
                                        class="w-full inline-flex justify-center items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 transition">
                                    Ajukan Verifikasi
                                </button>
                            </form>
                        @elseif ($semester->status === \App\Models\Semester::STATUS_PENDING)
                            <p class="mt-2 text-sm text-amber-700">
                                Semester ini sedang menunggu verifikasi admin dan tidak dapat diubah sementara.
                            </p>
                        @elseif ($semester->status === \App\Models\Semester::STATUS_APPROVED)
                            <p class="mt-2 text-sm text-green-700">
                                Semester ini telah disetujui admin dan sudah masuk ke perhitungan skor komposit.
                            </p>
                        @endif
                    </div>

                    @can('delete', $semester)
                        <div class="bg-white shadow-sm sm:rounded-lg p-6">
                            <h3 class="text-sm font-semibold text-red-700">Hapus Semester</h3>
                            <p class="mt-1 text-xs text-gray-500">Menghapus semester juga menghapus seluruh nilai mata kuliah dan file KHS terkait.</p>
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
