<div class="space-y-6">
    <!-- Filter Prodi (Pill Bar + Form Fallback) -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="gpa-pill-nav max-w-full overflow-x-auto">
            @foreach ($prodis as $prodi)
                <a href="{{ route('leaderboard.index', ['prodi_id' => $prodi->id]) }}"
                   class="whitespace-nowrap rounded-full px-4 py-1.5 text-xs font-bold transition {{ (int) $selectedProdiId === (int) $prodi->id ? 'bg-[#9EFF4D] text-[#060606] shadow-lime-sm' : 'text-zinc-300 hover:text-white' }}">
                    {{ $prodi->nama }}
                </a>
            @endforeach
        </div>

        <span class="rounded-full border border-white/10 bg-white/5 px-3.5 py-1.5 text-xs font-semibold text-zinc-300">
            🔒 Hanya mahasiswa dengan tampil publik aktif
        </span>
    </div>

    @if ($selectedProdi)
        <p class="text-xs text-zinc-400">
            Menampilkan peringkat <strong class="text-white">{{ $selectedProdi->nama }}</strong> — hanya semester & kontribusi berstatus
            <strong class="text-[#9EFF4D]">approved</strong> yang masuk perhitungan skor.
        </p>
    @endif

    @if ($rankings->isEmpty())
        <x-empty-state
            title="Belum ada data peringkat"
            description="Belum ada mahasiswa pada program studi ini yang tampil di leaderboard publik."
        />
    @else
        <!-- Top 3 Podium Cards -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            @foreach ($rankings->take(3) as $top)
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
                                <td class="whitespace-nowrap px-5 py-4 font-bold text-white">
                                    {{ $row['user']->name }}
                                    @if ($isCurrentUser)
                                        <span class="ms-1.5 rounded-full border border-[#9EFF4D]/30 bg-[#9EFF4D]/15 px-2 py-0.5 text-[10px] font-extrabold text-[#9EFF4D]">
                                            Kamu
                                        </span>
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
</div>
