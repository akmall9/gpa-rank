@php
    $fallbackRanks = [
        'ti' => [
            'prodi_id' => null,
            'label' => 'Teknik Informatika',
            'short' => 'TI',
            'rows' => [
                ['name' => 'Raka Pratama', 'year' => 2022, 'ak' => 91.2, 'kt' => 75, 'total' => 87.16, 'tier' => 'Diamond'],
                ['name' => 'Nadia Kusuma', 'year' => 2022, 'ak' => 88.5, 'kt' => 75, 'total' => 82.08, 'tier' => 'Gold'],
                ['name' => 'Dimas Wijaya', 'year' => 2023, 'ak' => 84.0, 'kt' => 60, 'total' => 74.43, 'tier' => 'Gold'],
                ['name' => 'Putri Lestari', 'year' => 2023, 'ak' => 79.5, 'kt' => 50, 'total' => 65.40, 'tier' => 'Silver'],
                ['name' => 'Fajar Nugroho', 'year' => 2024, 'ak' => 72.0, 'kt' => 10, 'total' => 44.55, 'tier' => 'Bronze'],
            ],
        ],
        'si' => [
            'prodi_id' => null,
            'label' => 'Sistem Informasi',
            'short' => 'SI',
            'rows' => [
                ['name' => 'Aulia Rahman', 'year' => 2022, 'ak' => 90.0, 'kt' => 80, 'total' => 87.08, 'tier' => 'Diamond'],
                ['name' => 'Salsa Maharani', 'year' => 2023, 'ak' => 82.0, 'kt' => 55, 'total' => 71.43, 'tier' => 'Gold'],
                ['name' => 'Bima Saputra', 'year' => 2023, 'ak' => 76.5, 'kt' => 35, 'total' => 60.60, 'tier' => 'Silver'],
                ['name' => 'Citra Dewi', 'year' => 2024, 'ak' => 70.0, 'kt' => 25, 'total' => 46.75, 'tier' => 'Bronze'],
            ],
        ],
        'mj' => [
            'prodi_id' => null,
            'label' => 'Manajemen',
            'short' => 'Manajemen',
            'rows' => [
                ['name' => 'Hana Safitri', 'year' => 2022, 'ak' => 87.0, 'kt' => 65, 'total' => 79.30, 'tier' => 'Gold'],
                ['name' => 'Bagas Kurniawan', 'year' => 2023, 'ak' => 78.0, 'kt' => 35, 'total' => 61.50, 'tier' => 'Silver'],
                ['name' => 'Intan Permata', 'year' => 2024, 'ak' => 68.5, 'kt' => 10, 'total' => 43.15, 'tier' => 'Bronze'],
            ],
        ],
    ];

    $isLiveRanks = ! empty($liveRanksByProdi ?? []);
    $displayRanks = $isLiveRanks ? $liveRanksByProdi : $fallbackRanks;
    $firstRankKey = array_key_first($displayRanks);

    $pillars = [
        ['name' => 'Akademik', 'pct' => '40%', 'desc' => 'IPK berbobot SKS dari nilai mata kuliah terverifikasi KHS'],
        ['name' => 'Progres', 'pct' => '25%', 'desc' => 'Ketercapaian semester berstatus approved (target 8 semester)'],
        ['name' => 'Konsistensi', 'pct' => '15%', 'desc' => 'Kestabilan capaian IPS antarsemester terverifikasi'],
        ['name' => 'Kontribusi', 'pct' => '20%', 'desc' => 'Lomba, sertifikasi, organisasi, dan publikasi berbukti valid'],
    ];

    $tiers = [
        ['name' => 'Bronze', 'range' => '< 50.00', 'note' => 'Tahap awal membangun rekam prestasi'],
        ['name' => 'Silver', 'range' => '50.00 – 69.99', 'note' => 'Progres stabil di akademik & aktivitas'],
        ['name' => 'Gold', 'range' => '70.00 – 84.99', 'note' => 'Konsisten unggul dengan kontribusi aktif'],
        ['name' => 'Diamond', 'range' => '≥ 85.00', 'note' => 'Peringkat puncak prestasi komposit'],
    ];
@endphp

<x-public-layout title="GPA Rank — Peringkat Prestasi Mahasiswa Berbasis Skor Komposit">
    <div class="mx-auto max-w-7xl px-4 pb-16 pt-4 sm:px-6 lg:px-8">
        <!-- HERO SECTION -->
        <section class="grid grid-cols-1 items-center gap-10 py-6 lg:grid-cols-12 lg:py-12">
            <div class="lg:col-span-6">
                <div class="inline-flex items-center gap-2 rounded-full border border-[#9EFF4D]/30 bg-[#9EFF4D]/10 px-3.5 py-1 text-xs font-bold text-[#9EFF4D]">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#9EFF4D] shadow-lime-sm"></span>
                    Skor Komposit · Terverifikasi KHS Admin
                </div>

                <h1 class="mt-5 text-4xl font-extrabold leading-[1.03] tracking-tight text-white sm:text-6xl lg:text-[66px]">
                    Prestasi yang<br>
                    <span class="gpa-glow-word">tumbuh</span> lebih<br>
                    dari IPK
                </h1>

                <p class="mt-6 max-w-lg text-sm leading-relaxed text-zinc-400 sm:text-base">
                    Peringkat prestasi mahasiswa yang adil per program studi. Menggabungkan capaian
                    <strong class="text-zinc-200">akademik, progres, konsistensi, dan kontribusi</strong> —
                    IPS dihitung otomatis dari mata kuliah dan seluruh dokumen disimpan secara private.
                </p>

                <div class="mt-8 flex flex-wrap items-center gap-3.5">
                    @if (Route::has('leaderboard.index'))
                        <a
                            href="{{ route('leaderboard.index') }}"
                            class="gpa-magnetic inline-flex items-center gap-2.5 rounded-full bg-[#9EFF4D] px-6 py-3.5 text-sm font-extrabold text-[#060606] shadow-lime-md transition hover:bg-[#B8FF78] hover:shadow-lime-lg"
                        >
                            <span>Lihat Leaderboard</span>
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 12h14" />
                                <path d="m12 5 7 7-7 7" />
                            </svg>
                        </a>
                    @else
                        <a
                            href="#top-rank"
                            class="gpa-magnetic inline-flex items-center gap-2.5 rounded-full bg-[#9EFF4D] px-6 py-3.5 text-sm font-extrabold text-[#060606] shadow-lime-md transition hover:bg-[#B8FF78] hover:shadow-lime-lg"
                        >
                            <span>Lihat Top Rank</span>
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 12h14" />
                                <path d="m12 5 7 7-7 7" />
                            </svg>
                        </a>
                    @endif

                    @auth
                        <a
                            href="{{ route('dashboard') }}"
                            class="inline-flex items-center rounded-full bg-white px-6 py-3.5 text-sm font-bold text-[#060606] transition hover:bg-zinc-200"
                        >
                            Buka Dashboard
                        </a>
                    @else
                        @if (Route::has('register'))
                            <a
                                href="{{ route('register') }}"
                                class="inline-flex items-center rounded-full bg-white px-6 py-3.5 text-sm font-bold text-[#060606] transition hover:bg-zinc-200"
                            >
                                Mulai Sekarang
                            </a>
                        @elseif (Route::has('login'))
                            <a
                                href="{{ route('login') }}"
                                class="inline-flex items-center rounded-full bg-white px-6 py-3.5 text-sm font-bold text-[#060606] transition hover:bg-zinc-200"
                            >
                                Masuk
                            </a>
                        @endif
                    @endauth
                </div>

                <div class="mt-7 flex flex-wrap gap-2.5 text-xs font-semibold text-zinc-300">
                    <span class="rounded-full border border-white/10 bg-white/5 px-3 py-1.5">🔒 KHS & Bukti Private</span>
                    <span class="rounded-full border border-white/10 bg-white/5 px-3 py-1.5">⚖️ Ranking Per Prodi</span>
                    <span class="rounded-full border border-white/10 bg-white/5 px-3 py-1.5">🏆 Tier Bronze → Diamond</span>
                </div>
            </div>

            <!-- Mascot + Floating Glass Activity Pills -->
            <div class="gpa-mascot-stage relative flex flex-col items-center justify-center lg:col-span-6 lg:min-h-[430px]">
                <div
                    id="mascot-glow"
                    aria-hidden="true"
                    class="pointer-events-none absolute h-80 w-80 rounded-full blur-2xl"
                    style="background: radial-gradient(circle, rgba(158, 255, 77, 0.34) 0%, rgba(158, 255, 77, 0.08) 52%, transparent 72%);"
                ></div>

                <x-apex-mascot />

                <div id="glass-stack" class="relative z-20 mt-5 flex w-full max-w-xs flex-col gap-2.5 lg:absolute lg:-left-4 lg:bottom-4 lg:mt-0 lg:w-72">
                    <div class="gpa-glass-pill gpa-spotlight-card flex items-center justify-between gap-3 py-2.5 pe-3.5 ps-2.5">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#9EFF4D] text-xs font-extrabold text-[#060606]">✓</span>
                            <div>
                                <div class="text-xs font-bold leading-tight text-white">Semester 2 Approved</div>
                                <div class="text-[10px] text-zinc-300/70">Diverifikasi admin</div>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/10 bg-black/40 px-2.5 py-1 text-[11px] font-bold tabular-nums text-white">
                            <span class="h-1.5 w-1.5 rounded-full bg-[#9EFF4D] shadow-lime-sm"></span>
                            IPS 3.72
                        </span>
                    </div>

                    <div class="gpa-glass-pill gpa-spotlight-card flex items-center justify-between gap-3 py-2.5 pe-3.5 ps-2.5">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#9EFF4D] text-xs font-extrabold text-[#060606]">★</span>
                            <div>
                                <div class="text-xs font-bold leading-tight text-white">Lomba Nasional</div>
                                <div class="text-[10px] text-zinc-300/70">Kontribusi disetujui</div>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/10 bg-black/40 px-2.5 py-1 text-[11px] font-bold tabular-nums text-white">
                            <span class="h-1.5 w-1.5 rounded-full bg-teal-300"></span>
                            +25 poin
                        </span>
                    </div>

                    <div class="gpa-glass-pill gpa-spotlight-card flex items-center justify-between gap-3 py-2.5 pe-3.5 ps-2.5">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#9EFF4D] text-xs font-extrabold text-[#060606]">▲</span>
                            <div>
                                <div class="text-xs font-bold leading-tight text-white">Tier Naik!</div>
                                <div class="text-[10px] text-zinc-300/70">Skor komposit 82.40</div>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/10 bg-black/40 px-2.5 py-1 text-[11px] font-bold text-yellow-300">
                            <span class="h-1.5 w-1.5 rounded-full bg-yellow-400"></span>
                            Gold
                        </span>
                    </div>
                </div>
            </div>
        </section>

        <!-- 4 PILAR SKOR KOMPOSIT -->
        <section id="cara-kerja" class="mt-6">
            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($pillars as $pillar)
                    <div class="gpa-card gpa-spotlight-card flex flex-col justify-between gap-3 p-5">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-sm font-extrabold text-white">{{ $pillar['name'] }}</h2>
                            <span class="rounded-full border border-[#9EFF4D]/25 bg-[#9EFF4D]/10 px-2.5 py-0.5 text-xs font-extrabold tabular-nums text-[#9EFF4D]">
                                {{ $pillar['pct'] }}
                            </span>
                        </div>
                        <p class="text-xs leading-relaxed text-zinc-400">{{ $pillar['desc'] }}</p>
                    </div>
                @endforeach
            </div>

            <!-- Sistem Tier -->
            <div class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
                @foreach ($tiers as $tier)
                    <div class="gpa-card gpa-spotlight-card flex flex-col gap-2 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <x-tier-badge :tier="$tier['name']" size="sm" />
                            <span class="text-xs font-bold tabular-nums text-zinc-300">{{ $tier['range'] }}</span>
                        </div>
                        <p class="text-[11px] text-zinc-500">{{ $tier['note'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- TOP RANK SECTION DI LANDING PAGE -->
        <section
            id="top-rank"
            x-data="{ activeProdi: '{{ $firstRankKey }}' }"
            class="mt-12 border-t border-white/10 pt-10"
        >
            <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <span class="text-xs font-bold uppercase tracking-widest text-zinc-400">
                        {{ $isLiveRanks ? 'Peringkat Live Per Prodi' : 'Pratinjau Peringkat Per Prodi' }}
                    </span>
                    <h2 class="mt-1 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                        Top <span class="gpa-glow-word">Rank</span> Mahasiswa
                    </h2>
                    <p class="mt-1 text-xs text-zinc-400 sm:text-sm">
                        Peringkat disusun adil per program studi — hanya menampilkan mahasiswa dengan opsi tampil publik aktif.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="gpa-pill-nav max-w-full overflow-x-auto">
                        @foreach ($displayRanks as $key => $group)
                            <button
                                type="button"
                                @click="activeProdi = '{{ $key }}'"
                                :class="activeProdi === '{{ $key }}' ? 'bg-[#9EFF4D] font-bold text-[#060606]' : 'text-white/75 hover:text-white'"
                                class="whitespace-nowrap rounded-full px-3.5 py-1.5 text-xs font-semibold transition"
                            >
                                {{ $group['short'] }}
                            </button>
                        @endforeach
                    </div>

                    @if (Route::has('leaderboard.index'))
                        <a
                            href="{{ route('leaderboard.index') }}"
                            class="inline-flex items-center rounded-full border border-white/15 bg-white/5 px-4 py-2 text-xs font-bold text-white transition hover:border-[#9EFF4D]/40 hover:text-[#9EFF4D]"
                        >
                            Lihat Semua →
                        </a>
                    @endif
                </div>
            </div>

            @foreach ($displayRanks as $key => $group)
                <div x-show="activeProdi === '{{ $key }}'" x-transition.opacity class="flex flex-col gap-2.5" @if ($key !== $firstRankKey) style="display: none;" @endif>
                    @foreach ($group['rows'] as $idx => $row)
                        @php $rank = $idx + 1; @endphp
                        <div
                            class="gpa-spotlight-card grid grid-cols-[44px_1fr_auto] items-center gap-3 rounded-2xl border px-4 py-3.5 transition sm:grid-cols-[52px_1.2fr_115px_1fr_90px] sm:px-5 {{ $rank === 1 ? 'border-[#9EFF4D]/40' : 'border-white/10 bg-white/[0.03] hover:border-[#9EFF4D]/30' }}"
                            @if ($rank === 1)
                                style="background: radial-gradient(circle at 0% 50%, rgba(158, 255, 77, 0.16), transparent 55%), rgba(255, 255, 255, 0.04);"
                            @endif
                        >
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl text-sm font-extrabold tabular-nums {{ $rank === 1 ? 'bg-[#9EFF4D] text-[#060606] shadow-lime-sm' : 'bg-white/10 text-white' }}">
                                #{{ $rank }}
                            </div>

                            <div class="min-w-0">
                                <div class="truncate text-sm font-bold text-white">{{ $row['name'] }}</div>
                                <div class="text-[11px] text-zinc-400">
                                    Angkatan {{ $row['year'] }} · Akademik {{ number_format($row['ak'], 1) }} · Kontribusi {{ number_format($row['kt'], 0) }}
                                </div>
                            </div>

                            <div class="col-start-2 sm:col-auto">
                                <x-tier-badge :tier="$row['tier']" size="sm" />
                            </div>

                            <div class="col-span-3 sm:col-auto">
                                <div class="gpa-bar-track">
                                    <div class="gpa-bar-fill" style="width: {{ $row['total'] }}%;"></div>
                                </div>
                            </div>

                            <div class="col-start-3 row-start-1 text-right text-lg font-extrabold tabular-nums text-[#9EFF4D] sm:col-auto sm:row-auto sm:text-xl">
                                {{ number_format($row['total'], 2) }}
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </section>
    </div>
</x-public-layout>
