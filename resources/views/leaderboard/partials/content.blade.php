<div class="space-y-6">
    <!-- Pilih Level Cakupan (Prodi / Fakultas / Universitas) + Universitas -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2.5">
            @if ($universities->isNotEmpty())
                <div class="gpa-pill-nav">
                    @foreach (['prodi' => 'Per Prodi', 'fakultas' => 'Per Fakultas', 'universitas' => 'Per Universitas'] as $scopeKey => $scopeLabel)
                        <a href="{{ route('leaderboard.index', array_filter(['scope' => $scopeKey, 'university_id' => $selectedUniversityId, 'faculty_id' => $scopeKey === 'fakultas' ? $selectedFacultyId : null])) }}"
                           class="whitespace-nowrap rounded-full px-3.5 py-1.5 text-xs font-bold transition {{ $scope === $scopeKey ? 'bg-[#9EFF4D] text-[#060606] shadow-lime-sm' : 'text-zinc-300 hover:text-white' }}">
                            {{ $scopeLabel }}
                        </a>
                    @endforeach
                </div>
            @endif

            @if ($universities->count() > 1)
                <form action="{{ route('leaderboard.index') }}" method="GET" class="inline-flex items-center">
                    <input type="hidden" name="scope" value="{{ $scope }}">
                    <select name="university_id" onchange="this.form.submit()"
                            class="rounded-full border border-white/15 bg-[#0B0C0B] px-4 py-1.5 text-xs font-bold text-white focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                        @foreach ($universities as $uni)
                            <option value="{{ $uni->id }}" @selected((int) $selectedUniversityId === (int) $uni->id)>
                                {{ $uni->label }}
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>

        <span class="rounded-full border border-white/10 bg-white/5 px-3.5 py-1.5 text-xs font-semibold text-zinc-300">
            🔒 Hanya mahasiswa dengan tampil publik aktif
        </span>
    </div>

    <!-- Filter Fakultas (jika scope = fakultas) atau Prodi (jika scope = prodi) -->
    @if ($scope === 'fakultas' && $faculties->isNotEmpty())
        <div class="gpa-pill-nav max-w-full overflow-x-auto">
            @foreach ($faculties as $fac)
                <a href="{{ route('leaderboard.index', ['scope' => 'fakultas', 'university_id' => $selectedUniversityId, 'faculty_id' => $fac->id]) }}"
                   class="whitespace-nowrap rounded-full px-4 py-1.5 text-xs font-bold transition {{ (int) $selectedFacultyId === (int) $fac->id ? 'bg-[#9EFF4D] text-[#060606] shadow-lime-sm' : 'text-zinc-300 hover:text-white' }}">
                    {{ $fac->nama }}
                </a>
            @endforeach
        </div>
    @elseif ($scope === 'prodi')
        <div class="gpa-pill-nav max-w-full overflow-x-auto">
            @foreach ($prodis as $prodi)
                <a href="{{ route('leaderboard.index', array_filter(['scope' => 'prodi', 'university_id' => $selectedUniversityId, 'prodi_id' => $prodi->id])) }}"
                   class="whitespace-nowrap rounded-full px-4 py-1.5 text-xs font-bold transition {{ (int) $selectedProdiId === (int) $prodi->id ? 'bg-[#9EFF4D] text-[#060606] shadow-lime-sm' : 'text-zinc-300 hover:text-white' }}">
                    {{ $prodi->nama }}
                </a>
            @endforeach
        </div>
    @endif

    @php
        $activeUniversity = $universities->firstWhere('id', (int) $selectedUniversityId);
    @endphp

    <div class="flex items-center gap-3">
        @if ($activeUniversity)
            <img src="{{ $activeUniversity->logo_url }}"
                 alt="Logo {{ $activeUniversity->nama }}"
                 class="h-10 w-10 shrink-0 rounded-full border border-[#9EFF4D]/35 bg-[#0B0C0B] object-contain p-0.5">
        @endif
        <p class="text-xs text-zinc-400">
            Menampilkan peringkat <strong class="text-white">{{ $scopeTitle }}</strong> — hanya semester & kontribusi berstatus
            <strong class="text-[#9EFF4D]">approved</strong> yang masuk perhitungan skor.
        </p>
    </div>

    @if ($prodiStats['total_students'] > 0)
        <!-- Statistik Prodi & Posisi Kamu -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="gpa-card gpa-spotlight-card p-4">
                <p class="text-[11px] font-bold uppercase tracking-widest text-zinc-400">Peserta Publik</p>
                <p class="mt-1.5 text-2xl font-extrabold tabular-nums text-white">{{ $prodiStats['total_students'] }}</p>
            </div>
            <div class="gpa-card gpa-spotlight-card p-4">
                <p class="text-[11px] font-bold uppercase tracking-widest text-zinc-400">Rata-Rata Skor</p>
                <p class="mt-1.5 text-2xl font-extrabold tabular-nums text-white">{{ number_format($prodiStats['avg_score'], 2) }}</p>
            </div>
            <div class="gpa-card gpa-spotlight-card p-4">
                <p class="text-[11px] font-bold uppercase tracking-widest text-zinc-400">Skor Tertinggi</p>
                <p class="mt-1.5 text-2xl font-extrabold tabular-nums text-[#9EFF4D]">{{ number_format($prodiStats['top_score'], 2) }}</p>
            </div>
            <div class="gpa-card gpa-spotlight-card border-[#9EFF4D]/35 p-4">
                <p class="text-[11px] font-bold uppercase tracking-widest text-zinc-400">Posisi Kamu</p>
                @if ($myRankEntry)
                    <div class="mt-1.5 flex items-baseline justify-between gap-2">
                        <span class="text-2xl font-extrabold tabular-nums text-[#9EFF4D]">#{{ $myRankEntry['rank'] }}</span>
                        <x-tier-badge :tier="$myRankEntry['tier']" size="sm" />
                    </div>
                    <p class="mt-1 text-[11px] text-zinc-400">
                        @if ($myRankEntry['rank'] === 1)
                            Posisi #1 di prodi ini!
                        @else
                            Selisih +{{ number_format($myRankEntry['gap_to_above'], 2) }} ke #{{ $myRankEntry['rank'] - 1 }}
                        @endif
                    </p>
                    @if (auth()->check() && auth()->user()->tampil_publik && auth()->user()->prodi_id)
                        <a href="{{ route('leaderboard.share', auth()->user()) }}"
                           class="mt-2 inline-flex items-center rounded-full border border-[#9EFF4D]/40 bg-[#9EFF4D]/15 px-3 py-1 text-[11px] font-extrabold text-[#9EFF4D] transition hover:bg-[#9EFF4D] hover:text-[#060606]">
                            Bagikan Kartu Rank →
                        </a>
                    @endif
                @else
                    <p class="mt-1.5 text-xs font-semibold text-zinc-400">
                        @auth
                            Tidak terdaftar di prodi publik ini
                        @else
                            Masuk untuk melihat posisimu
                        @endauth
                    </p>
                @endif
            </div>
        </div>

        <!-- Pencarian, Filter Angkatan/Tier & Pengurutan Komponen -->
        <form action="{{ route('leaderboard.index') }}" method="GET"
              class="gpa-card grid grid-cols-1 items-end gap-3 p-4 sm:grid-cols-12">
            <input type="hidden" name="scope" value="{{ $scope }}">
            @if ($selectedUniversityId)
                <input type="hidden" name="university_id" value="{{ $selectedUniversityId }}">
            @endif
            @if ($scope === 'fakultas' && $selectedFacultyId)
                <input type="hidden" name="faculty_id" value="{{ $selectedFacultyId }}">
            @endif
            @if ($scope === 'prodi' && $selectedProdiId)
                <input type="hidden" name="prodi_id" value="{{ $selectedProdiId }}">
            @endif

            <div class="sm:col-span-4">
                <label for="lb-q" class="block text-[11px] font-bold uppercase tracking-wider text-zinc-400">Cari Mahasiswa</label>
                <input id="lb-q" type="text" name="q" value="{{ $filters['q'] }}"
                       placeholder="Ketik nama mahasiswa..."
                       class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] px-3.5 py-2 text-sm text-white placeholder-zinc-500 focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
            </div>

            <div class="sm:col-span-2">
                <label for="lb-angkatan" class="block text-[11px] font-bold uppercase tracking-wider text-zinc-400">Angkatan</label>
                <select id="lb-angkatan" name="angkatan"
                        class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] px-3 py-2 text-sm text-white focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                    <option value="">Semua</option>
                    @foreach ($availableAngkatans as $angkatan)
                        <option value="{{ $angkatan }}" @selected((int) $filters['angkatan'] === (int) $angkatan)>
                            {{ $angkatan }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <label for="lb-tier" class="block text-[11px] font-bold uppercase tracking-wider text-zinc-400">Tier</label>
                <select id="lb-tier" name="tier"
                        class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] px-3 py-2 text-sm text-white focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                    <option value="">Semua</option>
                    @foreach (['Diamond', 'Gold', 'Silver', 'Bronze'] as $tierOpt)
                        <option value="{{ $tierOpt }}" @selected($filters['tier'] === $tierOpt)>{{ $tierOpt }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <label for="lb-sort" class="block text-[11px] font-bold uppercase tracking-wider text-zinc-400">Urutkan</label>
                <select id="lb-sort" name="sort"
                        class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] px-3 py-2 text-sm text-white focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                    <option value="total" @selected($filters['sort'] === 'total')>Skor Total</option>
                    <option value="akademik" @selected($filters['sort'] === 'akademik')>Akademik</option>
                    <option value="progres" @selected($filters['sort'] === 'progres')>Progres</option>
                    <option value="konsistensi" @selected($filters['sort'] === 'konsistensi')>Konsistensi</option>
                    <option value="kontribusi" @selected($filters['sort'] === 'kontribusi')>Kontribusi</option>
                </select>
            </div>

            <div class="flex items-center gap-2 sm:col-span-2">
                <button type="submit"
                        class="flex-1 rounded-full bg-[#9EFF4D] px-4 py-2 text-xs font-extrabold uppercase tracking-wider text-[#060606] transition hover:bg-[#B8FF78]">
                    Filter
                </button>
                @if ($hasActiveFilter)
                    <a href="{{ route('leaderboard.index', ['prodi_id' => $selectedProdiId]) }}"
                       class="rounded-full border border-white/15 px-3 py-2 text-xs font-bold text-zinc-300 transition hover:text-white">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        <!-- Distribusi Tier Prodi -->
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <span class="font-bold uppercase tracking-wider text-zinc-500">Distribusi Tier:</span>
            @foreach ($prodiStats['tiers'] as $tierLabel => $tierQty)
                <a href="{{ route('leaderboard.index', ['prodi_id' => $selectedProdiId, 'tier' => $tierLabel]) }}"
                   class="inline-flex items-center gap-1.5 rounded-full border border-white/10 bg-white/[0.03] px-3 py-1 transition hover:border-[#9EFF4D]/40">
                    <x-tier-badge :tier="$tierLabel" size="sm" />
                    <span class="font-extrabold tabular-nums text-white">{{ $tierQty }}</span>
                </a>
            @endforeach
        </div>
    @endif

    @if ($rankings->isEmpty())
        @if ($hasActiveFilter)
            <x-empty-state
                title="Tidak ada mahasiswa yang cocok"
                description="Coba ubah kata kunci pencarian, angkatan, atau filter tier."
            >
                <a href="{{ route('leaderboard.index', ['prodi_id' => $selectedProdiId]) }}"
                   class="inline-flex items-center rounded-full border border-white/15 bg-white/5 px-5 py-2.5 text-xs font-extrabold uppercase tracking-wider text-white transition hover:border-[#9EFF4D] hover:text-[#9EFF4D]">
                    Reset Filter
                </a>
            </x-empty-state>
        @else
            <x-empty-state
                title="Belum ada data peringkat"
                description="Belum ada mahasiswa pada program studi ini yang tampil di leaderboard publik."
            />
        @endif
    @else
        <!-- Top 3 Podium Cards (tampil saat tanpa filter) -->
        @if (! $hasActiveFilter)
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                @foreach ($podium as $top)
                    @php $isFirst = $top['rank'] === 1; @endphp
                    <div
                        class="gpa-card gpa-spotlight-card flex flex-col justify-between gap-4 p-5 {{ $isFirst ? 'border-[#9EFF4D]/45' : '' }}"
                        @if ($isFirst)
                            style="background: radial-gradient(circle at 95% 0%, rgba(158, 255, 77, 0.16), transparent 55%), #111211;"
                        @endif
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="rounded-full px-3 py-1 text-xs font-extrabold tabular-nums {{ $isFirst ? 'bg-[#9EFF4D] text-[#060606] shadow-lime-sm' : 'bg-white/10 text-white' }}">
                                #{{ $top['rank'] }}
                            </span>
                            <x-tier-badge :tier="$top['score']['tier']" size="sm" />
                        </div>

                        <div class="flex items-end justify-between gap-3">
                            <div class="min-w-0">
                                <div class="truncate text-base font-extrabold text-white">
                                    {{ $top['user']->name }}
                                    @if (auth()->check() && auth()->id() === $top['user']->id)
                                        <span class="ms-1 text-xs font-bold text-[#9EFF4D]">(Kamu)</span>
                                    @endif
                                </div>
                                <div class="text-xs text-zinc-400">
                                    Angkatan {{ $top['user']->angkatan ?? '-' }}
                                </div>
                            </div>
                            <div class="text-3xl font-extrabold leading-none tabular-nums text-[#9EFF4D]">
                                {{ number_format($top['score']['total'], 2) }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Tabel Peringkat Lengkap -->
        <div class="gpa-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-white/10 text-sm">
                    <thead class="bg-white/[0.03]">
                        <tr>
                            <th class="px-5 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-400">#</th>
                            <th class="px-5 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-400">Mahasiswa</th>
                            <th class="px-5 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-400">Angkatan</th>
                            <th class="px-5 py-3.5 text-center text-[11px] font-bold uppercase tracking-wider text-zinc-400">Tier</th>
                            <th class="px-5 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-zinc-400">Akademik</th>
                            <th class="px-5 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-zinc-400">Progres</th>
                            <th class="px-5 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-zinc-400">Konsistensi</th>
                            <th class="px-5 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-zinc-400">Kontribusi</th>
                            <th class="px-5 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-zinc-400">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/[0.06]">
                        @foreach ($rankings as $row)
                            @php
                                $isCurrentUser = auth()->check() && auth()->id() === $row['user']->id;
                            @endphp
                            <tr class="transition {{ $isCurrentUser ? 'bg-[#9EFF4D]/[0.07]' : 'hover:bg-white/[0.025]' }}">
                                <td class="whitespace-nowrap px-5 py-4 font-extrabold tabular-nums text-white">
                                    #{{ $row['rank'] }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <div class="font-bold text-white">
                                        {{ $row['user']->name }}
                                        @if ($isCurrentUser)
                                            <span class="ms-1.5 rounded-full border border-[#9EFF4D]/30 bg-[#9EFF4D]/15 px-2 py-0.5 text-[10px] font-extrabold text-[#9EFF4D]">
                                                Kamu
                                            </span>
                                        @endif
                                    </div>
                                    @if ($scope !== 'prodi' && $row['user']->prodi)
                                        <div class="text-[11px] text-zinc-400">
                                            {{ $row['user']->prodi->nama }}
                                            @if ($scope === 'universitas' && $row['user']->prodi->faculty)
                                                · {{ $row['user']->prodi->faculty->nama }}
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 tabular-nums text-zinc-400">
                                    {{ $row['user']->angkatan ?? '-' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-center">
                                    <x-tier-badge :tier="$row['score']['tier']" size="sm" />
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right tabular-nums text-zinc-300">
                                    {{ number_format($row['score']['akademik'], 2) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right tabular-nums text-zinc-300">
                                    {{ number_format($row['score']['progres'], 2) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right tabular-nums text-zinc-300">
                                    {{ number_format($row['score']['konsistensi'], 2) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right tabular-nums text-zinc-300">
                                    {{ number_format($row['score']['kontribusi'], 2) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right text-base font-extrabold tabular-nums text-[#9EFF4D]">
                                    {{ number_format($row['score']['total'], 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($prodiComparison->count() > 1)
        <!-- Ringkasan Perbandingan Antar-Prodi -->
        <div class="gpa-card gpa-spotlight-card p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <span class="text-xs font-bold uppercase tracking-widest text-zinc-400">Ringkasan Perbandingan Antar-Prodi</span>
                    <p class="mt-0.5 text-xs text-zinc-500">Rata-rata skor komposit mahasiswa publik di masing-masing program studi.</p>
                </div>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($prodiComparison as $item)
                    <a href="{{ route('leaderboard.index', ['prodi_id' => $item['prodi']->id]) }}"
                       class="rounded-2xl border p-4 transition {{ (int) $selectedProdiId === (int) $item['prodi']->id ? 'border-[#9EFF4D]/45 bg-[#9EFF4D]/[0.07]' : 'border-white/10 bg-white/[0.03] hover:border-white/25' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="truncate text-sm font-extrabold text-white">{{ $item['prodi']->nama }}</span>
                            <span class="text-xs font-semibold text-zinc-400">{{ $item['count'] }} mhs</span>
                        </div>
                        <div class="mt-2 flex items-baseline justify-between gap-2">
                            <span class="text-xl font-extrabold tabular-nums text-[#9EFF4D]">{{ number_format($item['avg'], 2) }}</span>
                            <span class="text-[11px] font-semibold text-zinc-400">Tertinggi: {{ number_format($item['top'], 2) }}</span>
                        </div>
                        <div class="gpa-bar-track mt-2">
                            <div class="gpa-bar-fill" style="width: {{ min(100, $item['avg']) }}%;"></div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</div>
