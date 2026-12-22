@php
    $tierStyles = [
        'Diamond' => 'bg-cyan-100 text-cyan-800 border-cyan-200',
        'Gold' => 'bg-amber-100 text-amber-800 border-amber-200',
        'Silver' => 'bg-slate-100 text-slate-700 border-slate-300',
        'Bronze' => 'bg-orange-100 text-orange-800 border-orange-200',
    ];
@endphp

<div class="space-y-6">
    <!-- Filter Prodi -->
    <div class="bg-white shadow-sm sm:rounded-lg p-5">
        <form method="GET" action="{{ route('leaderboard.index') }}"
              class="flex flex-col sm:flex-row sm:items-end gap-4">
            <div class="flex-1 max-w-sm">
                <label for="prodi_id" class="block text-sm font-medium text-gray-700">
                    Filter Program Studi
                </label>
                <select id="prodi_id" name="prodi_id"
                        class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @foreach ($prodis as $prodi)
                        <option value="{{ $prodi->id }}" @selected((int) $selectedProdiId === (int) $prodi->id)>
                            {{ $prodi->nama }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <button type="submit"
                        class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition">
                    Tampilkan
                </button>
            </div>
        </form>
        @if ($selectedProdi)
            <p class="mt-3 text-xs text-gray-500">
                Menampilkan peringkat mahasiswa <strong>{{ $selectedProdi->nama }}</strong> yang mengaktifkan opsi tampil publik.
                Hanya data semester dan kontribusi berstatus <strong>approved</strong> yang dihitung.
            </p>
        @endif
    </div>

    <!-- Tabel Peringkat -->
    <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
        @if ($rankings->isEmpty())
            <div class="p-10 text-center">
                <h3 class="text-base font-semibold text-gray-900">Belum ada data peringkat</h3>
                <p class="mt-1 text-sm text-gray-500">
                    Belum ada mahasiswa pada program studi ini yang tampil di leaderboard publik.
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Peringkat</th>
                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Angkatan</th>
                            <th class="px-5 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Skor Total</th>
                            <th class="px-5 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Tier</th>
                            <th class="px-5 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Akademik (40%)</th>
                            <th class="px-5 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Progres (25%)</th>
                            <th class="px-5 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Konsistensi (15%)</th>
                            <th class="px-5 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Kontribusi (20%)</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach ($rankings as $row)
                            @php
                                $tier = $row['score']['tier'];
                                $isCurrentUser = auth()->check() && auth()->id() === $row['user']->id;
                            @endphp
                            <tr class="{{ $isCurrentUser ? 'bg-indigo-50/60' : 'hover:bg-gray-50' }}">
                                <td class="px-5 py-4 whitespace-nowrap text-sm font-bold text-gray-900">
                                    #{{ $row['rank'] }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    {{ $row['user']->name }}
                                    @if ($isCurrentUser)
                                        <span class="ms-1 text-xs font-semibold text-indigo-600">(Kamu)</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-sm text-gray-600">
                                    {{ $row['user']->angkatan ?? '-' }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm font-bold text-indigo-700">
                                    {{ number_format($row['score']['total'], 2) }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-center">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $tierStyles[$tier] ?? 'bg-gray-100 text-gray-700 border-gray-200' }}">
                                        {{ $tier }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-gray-700">
                                    {{ number_format($row['score']['akademik'], 2) }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-gray-700">
                                    {{ number_format($row['score']['progres'], 2) }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-gray-700">
                                    {{ number_format($row['score']['konsistensi'], 2) }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right text-sm text-gray-700">
                                    {{ number_format($row['score']['kontribusi'], 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
