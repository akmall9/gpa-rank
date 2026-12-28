<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-extrabold tracking-tight text-white">Semester & Nilai</h2>
                <p class="mt-1 text-xs text-zinc-400">
                    Kelola nilai mata kuliah per semester (IPS otomatis) dan unggah dokumen KHS private untuk verifikasi admin.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('semesters.transcript') }}"
                   class="inline-flex items-center justify-center rounded-full border border-white/15 bg-white/5 px-4 py-2.5 text-xs font-extrabold uppercase tracking-wider text-zinc-200 transition hover:border-[#9EFF4D]/40 hover:text-[#9EFF4D]">
                    Transkrip Cetak
                </a>
                <a href="{{ route('semesters.create') }}"
                   class="gpa-magnetic inline-flex items-center justify-center rounded-full bg-[#9EFF4D] px-5 py-2.5 text-xs font-extrabold uppercase tracking-wider text-[#060606] shadow-lime-sm transition hover:bg-[#B8FF78]">
                    + Tambah Semester
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if ($semesters->isNotEmpty())
                <!-- Ringkasan Akademik Kumulatif -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="gpa-card gpa-spotlight-card border-[#9EFF4D]/35 p-5">
                        <p class="text-[11px] font-bold uppercase tracking-widest text-zinc-400">IPK Kumulatif (Approved)</p>
                        <p class="mt-2 text-3xl font-extrabold tabular-nums text-[#9EFF4D]">
                            {{ number_format($academicSummary['ipk_approved'], 2) }}
                            <span class="text-sm font-semibold text-zinc-500">/ 4.00</span>
                        </p>
                        <p class="mt-1 text-xs text-zinc-500">Rata-rata berbobot SKS dari semester disetujui.</p>
                    </div>
                    <div class="gpa-card gpa-spotlight-card p-5">
                        <p class="text-[11px] font-bold uppercase tracking-widest text-zinc-400">Total SKS Terverifikasi</p>
                        <p class="mt-2 text-3xl font-extrabold tabular-nums text-white">{{ $academicSummary['approved_sks'] }}</p>
                        <p class="mt-1 text-xs text-zinc-500">{{ $academicSummary['approved_courses'] }} mata kuliah disetujui admin.</p>
                    </div>
                    <div class="gpa-card gpa-spotlight-card p-5">
                        <p class="text-[11px] font-bold uppercase tracking-widest text-zinc-400">Progres Target 8 Semester</p>
                        <p class="mt-2 text-3xl font-extrabold tabular-nums text-white">
                            {{ $academicSummary['approved_semesters'] }}<span class="text-base font-semibold text-zinc-500"> / 8</span>
                        </p>
                        <div class="gpa-bar-track mt-3">
                            <div class="gpa-bar-fill" style="width: {{ $academicSummary['progress_pct'] }}%;"></div>
                        </div>
                    </div>
                </div>
            @endif

            @if ($semesters->isEmpty())
                <x-empty-state
                    title="Belum ada data semester"
                    description="Mulai dengan menambahkan semester pertama untuk mencatat nilai mata kuliah dan mengunggah KHS."
                >
                    <a href="{{ route('semesters.create') }}"
                       class="inline-flex items-center rounded-full bg-[#9EFF4D] px-5 py-2.5 text-xs font-extrabold uppercase tracking-wider text-[#060606] shadow-lime-sm transition hover:bg-[#B8FF78]">
                        Tambah Semester
                    </a>
                </x-empty-state>
            @else
                <div class="gpa-card overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-white/10 text-sm">
                            <thead class="bg-white/[0.03]">
                                <tr>
                                    <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-400">Semester</th>
                                    <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-400">Status</th>
                                    <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-400">Mata Kuliah</th>
                                    <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-400">Total SKS</th>
                                    <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-400">IPS Otomatis</th>
                                    <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-400">KHS</th>
                                    <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-zinc-400">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-white/[0.06]">
                                @foreach ($semesters as $semester)
                                    <tr class="transition hover:bg-white/[0.03]">
                                        <td class="whitespace-nowrap px-6 py-4 font-bold text-white">
                                            Semester {{ $semester->semester_ke }}
                                        </td>
                                        <td class="px-6 py-4">
                                            <x-status-badge :status="$semester->status" />
                                            @if ($semester->status === \App\Models\Semester::STATUS_REJECTED && $semester->catatan_verifikator)
                                                <p class="mt-1 max-w-xs truncate text-xs text-rose-300" title="{{ $semester->catatan_verifikator }}">
                                                    {{ $semester->catatan_verifikator }}
                                                </p>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 tabular-nums text-zinc-300">
                                            {{ $semester->courseGrades->count() }} MK
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 tabular-nums text-zinc-300">
                                            {{ $semester->total_sks }} SKS
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-base font-extrabold tabular-nums text-[#9EFF4D]">
                                            {{ number_format($semester->ips, 2) }}
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-xs">
                                            @if ($semester->khs_path)
                                                <a href="{{ route('semesters.khs.download', $semester) }}"
                                                   class="font-semibold text-[#9EFF4D] underline hover:text-[#B8FF78]">
                                                    Unduh KHS
                                                </a>
                                            @else
                                                <span class="text-zinc-500">Belum ada</span>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right text-xs font-semibold space-x-3">
                                            <a href="{{ route('semesters.show', $semester) }}" class="text-[#9EFF4D] hover:text-[#B8FF78]">
                                                Kelola
                                            </a>
                                            @can('update', $semester)
                                                <a href="{{ route('semesters.edit', $semester) }}" class="text-zinc-400 hover:text-white">
                                                    Edit
                                                </a>
                                            @endcan
                                            @can('delete', $semester)
                                                <form action="{{ route('semesters.destroy', $semester) }}" method="POST" class="inline"
                                                      onsubmit="return confirm('Hapus Semester {{ $semester->semester_ke }} beserta seluruh nilainya?');">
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
