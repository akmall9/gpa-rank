<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Semester & Nilai') }}
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    Kelola nilai mata kuliah per semester dan unggah KHS untuk verifikasi admin.
                </p>
            </div>
            <a href="{{ route('semesters.create') }}"
               class="inline-flex items-center justify-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 transition">
                + Tambah Semester
            </a>
        </div>
    </x-slot>

    @php
        $statusStyles = [
            'draft' => 'bg-gray-100 text-gray-700',
            'pending' => 'bg-amber-100 text-amber-800',
            'approved' => 'bg-green-100 text-green-800',
            'rejected' => 'bg-red-100 text-red-800',
        ];
    @endphp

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

            @if ($semesters->isEmpty())
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-10 text-center">
                    <h3 class="text-base font-semibold text-gray-900">Belum ada data semester</h3>
                    <p class="mt-1 text-sm text-gray-500">
                        Mulai dengan menambahkan semester pertama untuk mencatat nilai mata kuliah dan KHS.
                    </p>
                    <div class="mt-5">
                        <a href="{{ route('semesters.create') }}"
                           class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition">
                            Tambah Semester
                        </a>
                    </div>
                </div>
            @else
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Semester</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Mata Kuliah</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total SKS</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">IPS Otomatis</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">KHS</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach ($semesters as $semester)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                            Semester {{ $semester->semester_ke }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold uppercase {{ $statusStyles[$semester->status] ?? 'bg-gray-100 text-gray-700' }}">
                                                {{ $semester->status }}
                                            </span>
                                            @if ($semester->status === \App\Models\Semester::STATUS_REJECTED && $semester->catatan_verifikator)
                                                <p class="mt-1 text-xs text-red-600 max-w-xs truncate" title="{{ $semester->catatan_verifikator }}">
                                                    {{ $semester->catatan_verifikator }}
                                                </p>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                            {{ $semester->courseGrades->count() }} MK
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                            {{ $semester->total_sks }} SKS
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900">
                                            {{ number_format($semester->ips, 2) }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            @if ($semester->khs_path)
                                                <a href="{{ route('semesters.khs.download', $semester) }}"
                                                   class="text-indigo-600 hover:text-indigo-800 underline">
                                                    Unduh KHS
                                                </a>
                                            @else
                                                <span class="text-gray-400">Belum ada</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-3">
                                            <a href="{{ route('semesters.show', $semester) }}" class="text-indigo-600 hover:text-indigo-900">
                                                Kelola
                                            </a>
                                            @can('update', $semester)
                                                <a href="{{ route('semesters.edit', $semester) }}" class="text-gray-600 hover:text-gray-900">
                                                    Edit
                                                </a>
                                            @endcan
                                            @can('delete', $semester)
                                                <form action="{{ route('semesters.destroy', $semester) }}" method="POST" class="inline"
                                                      onsubmit="return confirm('Hapus Semester {{ $semester->semester_ke }} beserta seluruh nilainya?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-red-600 hover:text-red-900">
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
