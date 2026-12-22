{{--
    Kurva tren performa interaktif (1:1 SVG, KPI strip, target Cum Laude / Diamond, crosshair & floating tooltip).
    Pemakaian di DashboardController / dashboard.blade.php:
        <x-trend-chart :series="$chartSeries" />

    Struktur opsional $series:
        [
            'ips' => [
                'label' => 'Tren IPS',
                'title' => 'Tren IPS Semester Approved',
                'unit' => 'IPS',
                'min' => 2.5, 'max' => 4.0, 'decimals' => 1,
                'ticks' => [4.0, 3.5, 3.0, 2.5],
                'target' => ['val' => 3.50, 'label' => 'Cum Laude · 3.50'],
                'points' => [
                    ['label' => 'Sem 1', 'val' => 3.50, 'sub' => '20 SKS', 'badge' => 'Approved'],
                ],
            ],
        ]
--}}
@props([
    'series' => [],
    'id' => 'gpa-trend-chart',
])

@php
    $hasData = collect($series)->contains(fn ($cfg) => ! empty($cfg['points']));
@endphp

@if ($hasData)
    <div
        id="{{ $id }}"
        data-gpa-trend-chart
        data-series='@json($series)'
        {{ $attributes->merge(['class' => 'gpa-card gpa-spotlight-card p-6']) }}
        style="background: radial-gradient(ellipse 65% 55% at 50% 0%, rgba(158, 255, 77, 0.09), transparent 65%), #111211;"
    >
        <div class="mb-4 flex flex-wrap items-start justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-widest text-zinc-400">Kurva Performa Antarsemester</span>
                <h3 data-chart-title class="mt-1 text-lg font-extrabold tracking-tight text-white">
                    {{ collect($series)->first()['title'] ?? 'Tren Performa' }}
                </h3>
            </div>

            @if (count($series) > 1)
                <div class="gpa-pill-nav">
                    @foreach ($series as $modeKey => $cfg)
                        <button
                            type="button"
                            data-chart-mode="{{ $modeKey }}"
                            class="rounded-full px-4 py-1.5 text-xs font-semibold transition {{ $loop->first ? 'bg-[#9EFF4D] font-bold text-[#060606]' : 'text-white/75 hover:text-white' }}"
                        >
                            {{ $cfg['label'] ?? ucfirst($modeKey) }}
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div data-chart-kpis class="mb-5 flex flex-wrap gap-2.5"></div>

        <div data-chart-wrap class="relative w-full select-none" style="touch-action: pan-y;">
            <div
                data-chart-tooltip
                class="pointer-events-none absolute left-0 top-0 z-10 min-w-[176px] rounded-2xl border border-[#9EFF4D]/40 bg-[#0A0C0A]/90 px-3.5 py-2.5 shadow-2xl backdrop-blur-md transition-transform duration-150 ease-out"
            ></div>
            <svg data-chart-svg class="block h-64 w-full overflow-visible"></svg>
        </div>
    </div>
@else
    <x-empty-state
        title="Belum ada data kurva performa"
        description="Kurva tren IPS dan skor komposit akan otomatis tampil setelah minimal satu semester Anda berstatus approved."
    />
@endif
