{{--
    Kartu skor komposit + ring SVG + rincian 4 komponen (sesuai kontrak ScoreService::hitung()).
    Pemakaian:
        <x-score-card :score="$score" :approved-semesters="$approvedSemestersCount ?? null" />
--}}
@props([
    'score' => [
        'total' => 0.0,
        'tier' => 'Bronze',
        'akademik' => 0.0,
        'progres' => 0.0,
        'konsistensi' => 0.0,
        'kontribusi' => 0.0,
    ],
    'approvedSemesters' => null,
])

@php
    $total = max(0, min(100, (float) ($score['total'] ?? 0)));
    $tier = (string) ($score['tier'] ?? 'Bronze');
    $akademik = max(0, min(100, (float) ($score['akademik'] ?? 0)));
    $progres = max(0, min(100, (float) ($score['progres'] ?? 0)));
    $konsistensi = max(0, min(100, (float) ($score['konsistensi'] ?? 0)));
    $kontribusi = max(0, min(100, (float) ($score['kontribusi'] ?? 0)));

    $circumference = 301.59;
    $dashOffset = $circumference * (1 - ($total / 100));

    $nextTarget = match (strtolower($tier)) {
        'bronze' => ['name' => 'Silver', 'threshold' => 50],
        'silver' => ['name' => 'Gold', 'threshold' => 70],
        'gold' => ['name' => 'Diamond', 'threshold' => 85],
        default => null,
    };

    $components = [
        ['label' => 'Akademik', 'weight' => '40%', 'value' => $akademik, 'note' => null],
        ['label' => 'Progres', 'weight' => '25%', 'value' => $progres, 'note' => $approvedSemesters !== null ? "({$approvedSemesters}/8 sem)" : null],
        ['label' => 'Konsistensi', 'weight' => '15%', 'value' => $konsistensi, 'note' => null],
        ['label' => 'Kontribusi', 'weight' => '20%', 'value' => $kontribusi, 'note' => null],
    ];
@endphp

<div {{ $attributes->merge(['class' => 'grid grid-cols-1 gap-4 lg:grid-cols-12']) }}>
    <!-- Hero Composite Score Card -->
    <div
        class="gpa-card gpa-spotlight-card flex flex-col justify-between gap-5 border-[#9EFF4D]/35 p-6 lg:col-span-5"
        style="background: radial-gradient(circle at 90% 10%, rgba(158, 255, 77, 0.16), transparent 55%), #111211;"
    >
        <div class="flex items-center justify-between gap-3">
            <span class="text-xs font-bold uppercase tracking-widest text-zinc-400">Skor Komposit</span>
            <x-tier-badge :tier="$tier" />
        </div>

        <div class="flex items-center justify-between gap-4">
            <div>
                <div class="text-5xl font-extrabold tabular-nums tracking-tight text-white sm:text-6xl">
                    {{ number_format($total, 2) }}<span class="text-xl font-semibold text-zinc-500"> / 100</span>
                </div>
                <p class="mt-2.5 text-xs text-zinc-400">
                    Dihitung otomatis dari data berstatus <span class="font-bold text-[#9EFF4D]">approved</span>.
                </p>
            </div>

            <svg class="h-24 w-24 shrink-0 sm:h-28 sm:w-28" viewBox="0 0 120 120" aria-hidden="true">
                <circle cx="60" cy="60" r="48" stroke="rgba(255,255,255,0.09)" stroke-width="11" fill="none" />
                <circle
                    cx="60"
                    cy="60"
                    r="48"
                    stroke="#9EFF4D"
                    stroke-width="11"
                    fill="none"
                    stroke-linecap="round"
                    stroke-dasharray="{{ $circumference }}"
                    stroke-dashoffset="{{ number_format($dashOffset, 2, '.', '') }}"
                    transform="rotate(-90 60 60)"
                    style="filter: drop-shadow(0 0 8px rgba(158,255,77,0.55));"
                />
                <text x="60" y="65" text-anchor="middle" fill="#ffffff" font-size="20" font-weight="800">
                    {{ round($total) }}%
                </text>
            </svg>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            @if ($nextTarget)
                @php $gap = max(0, $nextTarget['threshold'] - $total); @endphp
                <span class="rounded-full border border-[#9EFF4D]/25 bg-[#9EFF4D]/10 px-3 py-1 font-bold text-[#9EFF4D] tabular-nums">
                    Target {{ $nextTarget['name'] }}: {{ number_format($nextTarget['threshold'], 2) }} (+{{ number_format($gap, 2) }} lagi)
                </span>
            @else
                <span class="rounded-full border border-teal-300/35 bg-teal-300/15 px-3 py-1 font-bold text-teal-200">
                    ◆ Tier Tertinggi Tercapai — Diamond
                </span>
            @endif
        </div>
    </div>

    <!-- 4 Component Breakdown Cards -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:col-span-7">
        @foreach ($components as $comp)
            <div class="gpa-card gpa-spotlight-card flex flex-col justify-between gap-3 p-5">
                <div class="flex items-center justify-between gap-2 text-xs font-semibold text-zinc-400">
                    <span>
                        {{ $comp['label'] }}
                        @if ($comp['note'])
                            <span class="text-zinc-500">{{ $comp['note'] }}</span>
                        @endif
                    </span>
                    <span class="rounded-full border border-white/10 bg-white/5 px-2 py-0.5 text-[11px] font-bold text-[#9EFF4D]">
                        {{ $comp['weight'] }}
                    </span>
                </div>
                <div class="text-3xl font-extrabold tabular-nums tracking-tight text-white">
                    {{ number_format($comp['value'], 2) }}
                </div>
                <div class="gpa-bar-track">
                    <div class="gpa-bar-fill" style="width: {{ $comp['value'] }}%;"></div>
                </div>
            </div>
        @endforeach
    </div>
</div>
