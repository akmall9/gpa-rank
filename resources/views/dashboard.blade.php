<x-app-layout>
    <x-slot name="header">
        @if ($isAdmin)
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-2xl font-extrabold tracking-tight text-white">Dashboard Admin</h2>
                        <span class="rounded-full border border-[#9EFF4D]/35 bg-[#9EFF4D]/15 px-3 py-0.5 text-[11px] font-extrabold text-[#9EFF4D]">
                            {{ $adminScopeLabel }}
                        </span>
                    </div>
                    <p class="mt-0.5 text-xs text-zinc-400">Ringkasan antrean verifikasi dan master data universitas, fakultas, serta program studi.</p>
                </div>
                <a href="{{ route('admin.verifikasi.index') }}"
                   class="gpa-magnetic inline-flex items-center justify-center rounded-full bg-[#9EFF4D] px-5 py-2.5 text-xs font-extrabold uppercase tracking-wider text-[#060606] shadow-lime-sm transition hover:bg-[#B8FF78]">
                    Buka Panel Verifikasi →
                </a>
            </div>
        @else
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3.5">
                    @if ($user->prodi?->faculty?->university)
                        <img src="{{ $user->prodi->faculty->university->logo_url }}"
                             alt="Logo {{ $user->prodi->faculty->university->nama }}"
                             class="h-12 w-12 shrink-0 rounded-full border border-[#9EFF4D]/35 bg-[#0B0C0B] object-contain p-1 shadow-lime-sm">
                    @endif
                    <div>
                        <h2 class="text-2xl font-extrabold tracking-tight text-white">Halo, {{ $user->name }} 👋</h2>
                        <p class="mt-0.5 text-xs text-zinc-400">
                            @if ($user->prodi?->faculty?->university)
                                {{ $user->prodi->faculty->university->nama }}
                                · {{ $user->prodi->faculty->nama }}
                                ·
                            @endif
                            {{ $user->prodi?->nama ?? 'Program studi belum diatur' }}
                            @if ($user->angkatan)
                                · Angkatan {{ $user->angkatan }}
                            @endif
                            · {{ $user->tampil_publik ? 'Tampil di Leaderboard Publik' : 'Mode Privat (Tersembunyi)' }}
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 print:hidden">
                    <button type="button" onclick="window.print()"
                            class="inline-flex items-center rounded-full border border-white/15 bg-white/5 px-3.5 py-1.5 text-xs font-bold text-zinc-200 transition hover:border-[#9EFF4D]/40 hover:text-[#9EFF4D]">
                        Cetak Ringkasan
                    </button>
                    <x-tier-badge :tier="$score['tier']" size="lg" />
                </div>
            </div>
        @endif
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if ($isAdmin)
                <!-- Admin KPI Cards -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="gpa-card gpa-spotlight-card border-[#9EFF4D]/35 p-5">
                        <p class="text-[11px] font-bold uppercase tracking-widest text-zinc-400">Semester Pending</p>
                        <p class="mt-2 text-4xl font-extrabold tabular-nums text-[#9EFF4D]">{{ $adminStats['pending_semesters'] }}</p>
                        <p class="mt-1 text-xs text-zinc-500">Menunggu verifikasi KHS</p>
                    </div>
                    <div class="gpa-card gpa-spotlight-card border-[#9EFF4D]/35 p-5">
                        <p class="text-[11px] font-bold uppercase tracking-widest text-zinc-400">Kontribusi Pending</p>
                        <p class="mt-2 text-4xl font-extrabold tabular-nums text-[#9EFF4D]">{{ $adminStats['pending_contributions'] }}</p>
                        <p class="mt-1 text-xs text-zinc-500">Menunggu verifikasi bukti</p>
                    </div>
                    <div class="gpa-card gpa-spotlight-card p-5">
                        <p class="text-[11px] font-bold uppercase tracking-widest text-zinc-400">Total Mahasiswa</p>
                        <p class="mt-2 text-4xl font-extrabold tabular-nums text-white">{{ $adminStats['total_mahasiswa'] }}</p>
                        <p class="mt-1 text-xs text-zinc-500">Akun mahasiswa terdaftar</p>
                    </div>
                    <div class="gpa-card gpa-spotlight-card p-5">
                        <p class="text-[11px] font-bold uppercase tracking-widest text-zinc-400">Program Studi</p>
                        <p class="mt-2 text-4xl font-extrabold tabular-nums text-white">{{ $adminStats['total_prodis'] }}</p>
                        <p class="mt-1 text-xs text-zinc-500">Prodi aktif di leaderboard</p>
                    </div>
                </div>

                <!-- Admin Distribusi Tier Kampus -->
                <div class="gpa-card gpa-spotlight-card p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-extrabold uppercase tracking-wider text-zinc-300">Distribusi Tier Mahasiswa</h3>
                            <p class="mt-0.5 text-xs text-zinc-500">
                                Total terverifikasi: <strong class="text-zinc-200">{{ $adminStats['approved_semesters'] }}</strong> semester ·
                                <strong class="text-zinc-200">{{ $adminStats['approved_contributions'] }}</strong> kontribusi.
                            </p>
                        </div>
                        <span class="rounded-full border border-white/10 bg-white/5 px-3 py-1 text-xs font-semibold text-zinc-300">
                            {{ $adminStats['total_mahasiswa'] }} Mahasiswa
                        </span>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        @foreach ($tierDistribution as $tierName => $tierCount)
                            @php
                                $pct = $adminStats['total_mahasiswa'] > 0
                                    ? round(($tierCount / $adminStats['total_mahasiswa']) * 100)
                                    : 0;
                            @endphp
                            <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-4">
                                <div class="flex items-center justify-between gap-2">
                                    <x-tier-badge :tier="$tierName" size="sm" />
                                    <span class="text-xs font-bold tabular-nums text-zinc-400">{{ $pct }}%</span>
                                </div>
                                <p class="mt-3 text-2xl font-extrabold tabular-nums text-white">{{ $tierCount }}</p>
                                <div class="gpa-bar-track mt-2">
                                    <div class="gpa-bar-fill" style="width: {{ $pct }}%;"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Admin Quick Actions & Recent Queues -->
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <div class="gpa-card gpa-spotlight-card p-6 lg:col-span-7">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-sm font-extrabold uppercase tracking-wider text-zinc-300">Antrean Terbaru</h3>
                            <a href="{{ route('admin.verifikasi.index') }}" class="text-xs font-bold text-[#9EFF4D] hover:underline">
                                Lihat Semua →
                            </a>
                        </div>

                        @if ($recentPendingSemesters->isEmpty() && $recentPendingContributions->isEmpty())
                            <p class="mt-6 text-center text-sm text-zinc-500">Semua pengajuan sudah diverifikasi. Tidak ada antrean pending.</p>
                        @else
                            <div class="mt-4 divide-y divide-white/[0.06] text-sm">
                                @foreach ($recentPendingSemesters as $sem)
                                    <div class="flex items-center justify-between gap-3 py-3">
                                        <div>
                                            <div class="font-bold text-white">{{ $sem->user->name }} · Semester {{ $sem->semester_ke }}</div>
                                            <div class="text-xs text-zinc-400">
                                                {{ $sem->user->prodi?->nama ?? '-' }} · {{ $sem->total_sks }} SKS · IPS {{ number_format($sem->ips, 2) }}
                                            </div>
                                        </div>
                                        <x-status-badge status="pending" />
                                    </div>
                                @endforeach

                                @foreach ($recentPendingContributions as $ktr)
                                    <div class="flex items-center justify-between gap-3 py-3">
                                        <div>
                                            <div class="font-bold text-white">{{ $ktr->judul }}</div>
                                            <div class="text-xs text-zinc-400">
                                                {{ $ktr->user->name }} · {{ ucfirst($ktr->kategori) }} ({{ ucfirst($ktr->tingkat) }})
                                            </div>
                                        </div>
                                        <x-status-badge status="pending" />
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="gpa-card gpa-spotlight-card p-6 lg:col-span-5">
                        <h3 class="text-sm font-extrabold uppercase tracking-wider text-zinc-300">Aksi Cepat Admin</h3>
                        <div class="mt-4 flex flex-col gap-2.5">
                            <a href="{{ route('admin.verifikasi.index') }}"
                               class="gpa-spotlight-card flex items-center justify-between rounded-2xl border border-white/10 bg-white/[0.04] px-4 py-3.5 text-sm font-semibold text-white transition hover:border-[#9EFF4D]/40">
                                <span>Panel Verifikasi Semester & Kontribusi</span>
                                <span class="font-bold text-[#9EFF4D]">→</span>
                            </a>
                            @if (auth()->user()->isSuperAdmin())
                                <a href="{{ route('admin.universities.index') }}"
                                   class="gpa-spotlight-card flex items-center justify-between rounded-2xl border border-white/10 bg-white/[0.04] px-4 py-3.5 text-sm font-semibold text-white transition hover:border-[#9EFF4D]/40">
                                    <span>Kelola Master Universitas</span>
                                    <span class="font-bold text-[#9EFF4D]">→</span>
                                </a>
                            @endif
                            <a href="{{ route('admin.faculties.index') }}"
                               class="gpa-spotlight-card flex items-center justify-between rounded-2xl border border-white/10 bg-white/[0.04] px-4 py-3.5 text-sm font-semibold text-white transition hover:border-[#9EFF4D]/40">
                                <span>Kelola Master Fakultas</span>
                                <span class="font-bold text-[#9EFF4D]">→</span>
                            </a>
                            <a href="{{ route('admin.prodis.index') }}"
                               class="gpa-spotlight-card flex items-center justify-between rounded-2xl border border-white/10 bg-white/[0.04] px-4 py-3.5 text-sm font-semibold text-white transition hover:border-[#9EFF4D]/40">
                                <span>Kelola Master Program Studi</span>
                                <span class="font-bold text-[#9EFF4D]">→</span>
                            </a>
                            @if (Route::has('leaderboard.index'))
                                <a href="{{ route('leaderboard.index') }}"
                                   class="gpa-spotlight-card flex items-center justify-between rounded-2xl border border-white/10 bg-white/[0.04] px-4 py-3.5 text-sm font-semibold text-white transition hover:border-[#9EFF4D]/40">
                                    <span>Pantau Leaderboard Publik</span>
                                    <span class="font-bold text-[#9EFF4D]">→</span>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @else
                <!-- Mahasiswa: Hero Score Card + 4 Components -->
                <x-score-card :score="$score" :approved-semesters="$semesterCounts['approved']" />

                <!-- Mahasiswa: Peringkat Prodi + Target Naik Tier -->
                <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
                    <div class="gpa-card gpa-spotlight-card flex flex-col justify-between p-6 lg:col-span-5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold uppercase tracking-widest text-zinc-400">Peringkat di Prodi</span>
                            @if ($prodiRank['percentile'])
                                <span class="rounded-full border border-[#9EFF4D]/30 bg-[#9EFF4D]/15 px-2.5 py-0.5 text-[11px] font-extrabold text-[#9EFF4D]">
                                    Top {{ $prodiRank['percentile'] }}%
                                </span>
                            @endif
                        </div>

                        @if ($prodiRank['rank'])
                            <div class="mt-3 flex items-baseline gap-2">
                                <span class="text-4xl font-extrabold tabular-nums text-[#9EFF4D]">#{{ $prodiRank['rank'] }}</span>
                                <span class="text-sm font-semibold text-zinc-400">
                                    dari {{ $prodiRank['total_students'] }} mahasiswa · {{ $user->prodi?->nama }}
                                </span>
                            </div>
                            <p class="mt-2 text-xs text-zinc-400">
                                @if ($prodiRank['rank'] === 1)
                                    Kamu berada di posisi puncak prodi saat ini! Pertahankan konsistensi & kontribusimu.
                                @else
                                    Butuh <strong class="text-white">+{{ number_format($prodiRank['gap_to_above'], 2) }} poin</strong> lagi untuk menyalip posisi #{{ $prodiRank['rank'] - 1 }}.
                                @endif
                                @if (! $prodiRank['is_public'])
                                    <span class="text-amber-300"> (Mode Privat — tidak tampil ke publik)</span>
                                @endif
                            </p>
                        @else
                            <p class="mt-3 text-sm font-bold text-amber-300">Prodi belum dipilih</p>
                            <p class="mt-1 text-xs text-zinc-400">
                                Atur program studi di profil agar peringkatmu dihitung dan muncul di leaderboard.
                            </p>
                        @endif
                    </div>

                    <div class="gpa-card gpa-spotlight-card flex flex-col justify-between p-6 lg:col-span-7">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-bold uppercase tracking-widest text-zinc-400">Target Naik Tier</span>
                            @if ($nextTier['is_max'])
                                <span class="rounded-full border border-[#9EFF4D]/35 bg-[#9EFF4D]/15 px-3 py-0.5 text-[11px] font-extrabold text-[#9EFF4D]">
                                    Tier Maksimal Tercapai
                                </span>
                            @else
                                <span class="text-xs font-bold text-zinc-300">
                                    Menuju <strong class="text-[#9EFF4D]">{{ $nextTier['next'] }}</strong> ({{ number_format($nextTier['target'], 2) }})
                                </span>
                            @endif
                        </div>

                        <div class="mt-3">
                            @if ($nextTier['is_max'])
                                <p class="text-lg font-extrabold text-white">
                                    Selamat! Kamu sudah berada di tier <span class="text-[#9EFF4D]">Diamond</span>.
                                </p>
                                <p class="mt-1 text-xs text-zinc-400">
                                    Skor saat ini {{ number_format($score['total'], 2) }} / 100.00. Terus jaga kestabilan IPS dan prestasi.
                                </p>
                            @else
                                <div class="flex flex-wrap items-baseline justify-between gap-2">
                                    <p class="text-2xl font-extrabold tabular-nums text-white">
                                        +{{ number_format($nextTier['gap'], 2) }}
                                        <span class="text-xs font-semibold text-zinc-400">poin lagi ke {{ $nextTier['next'] }}</span>
                                    </p>
                                    <span class="text-xs font-bold tabular-nums text-[#9EFF4D]">{{ number_format($nextTier['progress'], 1) }}%</span>
                                </div>
                                <div class="gpa-bar-track mt-3">
                                    <div class="gpa-bar-fill" style="width: {{ $nextTier['progress'] }}%;"></div>
                                </div>
                                <div class="mt-2 flex justify-between text-[11px] font-semibold text-zinc-500">
                                    <span>{{ $nextTier['current'] }} ({{ number_format($nextTier['floor'], 0) }})</span>
                                    <span>{{ $nextTier['next'] }} ({{ number_format($nextTier['target'], 0) }})</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Mahasiswa: Bagikan & Ekspor Rank ke Sosial Media -->
                <div class="gpa-card gpa-spotlight-card border-[#9EFF4D]/30 p-6 print:hidden"
                     x-data="{
                        card: @js($shareCard),
                        exporting: false,
                        copiedCaption: false,
                        copiedLink: false,
                        roundRect(ctx, x, y, w, h, r) {
                            ctx.beginPath();
                            ctx.moveTo(x + r, y);
                            ctx.arcTo(x + w, y, x + w, y + h, r);
                            ctx.arcTo(x + w, y + h, x, y + h, r);
                            ctx.arcTo(x, y + h, x, y, r);
                            ctx.arcTo(x, y, x + w, y, r);
                            ctx.closePath();
                        },
                        tierColors(tier) {
                            const map = {
                                Diamond: { bg: 'rgba(56, 189, 248, 0.16)', border: 'rgba(56, 189, 248, 0.55)', text: '#7DD3FC' },
                                Gold: { bg: 'rgba(250, 204, 21, 0.16)', border: 'rgba(250, 204, 21, 0.55)', text: '#FDE047' },
                                Silver: { bg: 'rgba(228, 228, 231, 0.14)', border: 'rgba(228, 228, 231, 0.45)', text: '#E4E4E7' },
                                Bronze: { bg: 'rgba(251, 146, 60, 0.16)', border: 'rgba(251, 146, 60, 0.5)', text: '#FDBA74' },
                            };
                            return map[tier] || map.Bronze;
                        },
                        loadImage(url) {
                            return new Promise((resolve) => {
                                if (!url) return resolve(null);
                                const img = new Image();
                                img.crossOrigin = 'anonymous';
                                img.onload = () => resolve(img);
                                img.onerror = () => resolve(null);
                                img.src = url;
                            });
                        },
                        drawLogoBadge(ctx, img, cx, cy, radius) {
                            ctx.save();
                            ctx.beginPath();
                            ctx.arc(cx, cy, radius, 0, Math.PI * 2);
                            ctx.fillStyle = '#0B0D0B';
                            ctx.fill();
                            ctx.lineWidth = 3;
                            ctx.strokeStyle = 'rgba(158, 255, 77, 0.5)';
                            ctx.stroke();

                            if (img) {
                                ctx.beginPath();
                                ctx.arc(cx, cy, radius - 5, 0, Math.PI * 2);
                                ctx.clip();
                                const pad = radius * 0.16;
                                const box = (radius - pad) * 2;
                                const scale = Math.min(box / (img.naturalWidth || 128), box / (img.naturalHeight || 128));
                                const dw = (img.naturalWidth || 128) * scale;
                                const dh = (img.naturalHeight || 128) * scale;
                                ctx.drawImage(img, cx - dw / 2, cy - dh / 2, dw, dh);
                            } else {
                                ctx.fillStyle = '#9EFF4D';
                                ctx.font = '900 ' + Math.round(radius * 0.58) + 'px system-ui, -apple-system, sans-serif';
                                ctx.textAlign = 'center';
                                ctx.textBaseline = 'middle';
                                ctx.fillText((this.card.universityShort || 'GPA').slice(0, 4), cx, cy + 2);
                            }
                            ctx.restore();
                        },
                        async exportRankPng(format) {
                            this.exporting = true;
                            try {
                                const isStory916 = format === 'story';
                                const isFeed45 = format === 'feed';
                                const isVertical = isStory916 || isFeed45;
                                const W = isVertical ? 1080 : 1200;
                                const H = isStory916 ? 1920 : (isFeed45 ? 1350 : 630);
                                const canvas = document.createElement('canvas');
                                canvas.width = W;
                                canvas.height = H;
                                const ctx = canvas.getContext('2d');
                                const logoImg = await this.loadImage(this.card.universityLogoUrl);

                                // Background
                                ctx.fillStyle = '#060706';
                                ctx.fillRect(0, 0, W, H);

                                const glowTop = ctx.createRadialGradient(W * 0.85, H * 0.12, 20, W * 0.85, H * 0.12, W * 0.65);
                                glowTop.addColorStop(0, 'rgba(158, 255, 77, 0.24)');
                                glowTop.addColorStop(1, 'rgba(6, 7, 6, 0)');
                                ctx.fillStyle = glowTop;
                                ctx.fillRect(0, 0, W, H);

                                const glowBot = ctx.createRadialGradient(W * 0.15, H * 0.88, 20, W * 0.15, H * 0.88, W * 0.55);
                                glowBot.addColorStop(0, 'rgba(158, 255, 77, 0.12)');
                                glowBot.addColorStop(1, 'rgba(6, 7, 6, 0)');
                                ctx.fillStyle = glowBot;
                                ctx.fillRect(0, 0, W, H);

                                const padX = isVertical ? 64 : 42;
                                const padTop = isStory916 ? 180 : (isFeed45 ? 64 : 40);
                                const padBot = isStory916 ? 170 : (isFeed45 ? 64 : 40);
                                const cardW = W - padX * 2;
                                const cardH = H - padTop - padBot;

                                this.roundRect(ctx, padX, padTop, cardW, cardH, 40);
                                ctx.fillStyle = '#111311';
                                ctx.fill();
                                ctx.lineWidth = 2.5;
                                ctx.strokeStyle = 'rgba(158, 255, 77, 0.38)';
                                ctx.stroke();

                                const x0 = padX + (isVertical ? 56 : 44);
                                const w0 = cardW - (isVertical ? 112 : 88);
                                const tc = this.tierColors(this.card.tier);

                                // Brand & University Header
                                const logoR = isStory916 ? 50 : (isFeed45 ? 42 : 34);
                                const headerY = padTop + (isVertical ? 64 : 42);
                                this.drawLogoBadge(ctx, logoImg, x0 + logoR, headerY + logoR, logoR);

                                const textX = x0 + logoR * 2 + (isVertical ? 26 : 20);
                                ctx.fillStyle = '#9EFF4D';
                                ctx.font = '800 ' + (isVertical ? 22 : 16) + 'px system-ui, -apple-system, sans-serif';
                                ctx.fillText('GPA RANK · VERIFIED ACHIEVEMENT', textX, headerY + (isVertical ? 30 : 22));

                                ctx.fillStyle = '#FFFFFF';
                                ctx.font = '700 ' + (isVertical ? 26 : 19) + 'px system-ui, -apple-system, sans-serif';
                                const uniTitle = (this.card.universityName || 'Universitas Terdaftar').slice(0, isVertical ? 34 : 42);
                                ctx.fillText(uniTitle, textX, headerY + (isVertical ? 66 : 48));

                                if (isVertical && this.card.facultyName) {
                                    ctx.fillStyle = '#A1A1AA';
                                    ctx.font = '600 22px system-ui, -apple-system, sans-serif';
                                    ctx.fillText((this.card.facultyName + ' · ' + this.card.prodiName).slice(0, 44), textX, headerY + 98);
                                }

                                // Tier badge top-right
                                const tierLabel = 'TIER ' + this.card.tier.toUpperCase();
                                ctx.font = '800 ' + (isVertical ? 22 : 16) + 'px system-ui, -apple-system, sans-serif';
                                const pillW = ctx.measureText(tierLabel).width + (isVertical ? 44 : 32);
                                const pillH = isVertical ? 48 : 36;
                                this.roundRect(ctx, x0 + w0 - pillW, headerY + (isVertical ? 4 : 6), pillW, pillH, pillH / 2);
                                ctx.fillStyle = tc.bg;
                                ctx.fill();
                                ctx.lineWidth = 1.5;
                                ctx.strokeStyle = tc.border;
                                ctx.stroke();
                                ctx.fillStyle = tc.text;
                                ctx.textAlign = 'center';
                                ctx.fillText(tierLabel, x0 + w0 - pillW / 2, headerY + (isVertical ? 35 : 29));
                                ctx.textAlign = 'left';

                                // Student Identity
                                const nameY = headerY + logoR * 2 + (isStory916 ? 88 : (isFeed45 ? 58 : 44));
                                ctx.fillStyle = '#FFFFFF';
                                ctx.font = '900 ' + (isStory916 ? 60 : (isFeed45 ? 52 : 38)) + 'px system-ui, -apple-system, sans-serif';
                                ctx.fillText(this.card.name.slice(0, 26), x0, nameY);

                                ctx.fillStyle = '#A1A1AA';
                                ctx.font = '600 ' + (isVertical ? 26 : 19) + 'px system-ui, -apple-system, sans-serif';
                                const subIdentity = isVertical
                                    ? (this.card.prodiName + ' · ' + this.card.angkatan)
                                    : ((this.card.facultyName ? this.card.facultyName + ' · ' : '') + this.card.prodiName + ' · ' + this.card.angkatan);
                                ctx.fillText(subIdentity.slice(0, isVertical ? 46 : 62), x0, nameY + (isVertical ? 44 : 32));

                                // Hero Rank + Score Panel
                                const hy = nameY + (isStory916 ? 88 : (isFeed45 ? 74 : 52));
                                const hh = isStory916 ? 310 : (isFeed45 ? 240 : 148);
                                this.roundRect(ctx, x0, hy, w0, hh, 30);
                                ctx.fillStyle = 'rgba(255,255,255,0.04)';
                                ctx.fill();
                                ctx.lineWidth = 1.5;
                                ctx.strokeStyle = 'rgba(158, 255, 77, 0.22)';
                                ctx.stroke();

                                // Vertical divider in hero panel
                                ctx.beginPath();
                                ctx.moveTo(x0 + w0 / 2, hy + 28);
                                ctx.lineTo(x0 + w0 / 2, hy + hh - 28);
                                ctx.strokeStyle = 'rgba(255,255,255,0.08)';
                                ctx.stroke();

                                ctx.fillStyle = '#A1A1AA';
                                ctx.font = '700 ' + (isVertical ? 22 : 15) + 'px system-ui, -apple-system, sans-serif';
                                ctx.fillText('PERINGKAT PRODI', x0 + 36, hy + (isStory916 ? 62 : (isFeed45 ? 50 : 38)));

                                ctx.fillStyle = '#9EFF4D';
                                ctx.font = '900 ' + (isStory916 ? 124 : (isFeed45 ? 96 : 64)) + 'px system-ui, -apple-system, sans-serif';
                                ctx.fillText(this.card.rank ? ('#' + this.card.rank) : '—', x0 + 36, hy + (isStory916 ? 198 : (isFeed45 ? 156 : 104)));

                                ctx.fillStyle = '#D4D4D8';
                                ctx.font = '600 ' + (isVertical ? 24 : 16) + 'px system-ui, -apple-system, sans-serif';
                                const subRank = this.card.rank
                                    ? ('dari ' + this.card.totalStudents + ' mhs · Top ' + this.card.percentile + '%')
                                    : 'Atur prodi untuk peringkat';
                                ctx.fillText(subRank, x0 + 36, hy + (isStory916 ? 260 : (isFeed45 ? 206 : 132)));

                                ctx.textAlign = 'right';
                                ctx.fillStyle = '#A1A1AA';
                                ctx.font = '700 ' + (isVertical ? 22 : 15) + 'px system-ui, -apple-system, sans-serif';
                                ctx.fillText('SKOR KOMPOSIT', x0 + w0 - 36, hy + (isStory916 ? 62 : (isFeed45 ? 50 : 38)));

                                ctx.fillStyle = '#FFFFFF';
                                ctx.font = '900 ' + (isStory916 ? 124 : (isFeed45 ? 96 : 64)) + 'px system-ui, -apple-system, sans-serif';
                                ctx.fillText(this.card.total.toFixed(2), x0 + w0 - 36, hy + (isStory916 ? 198 : (isFeed45 ? 156 : 104)));

                                ctx.fillStyle = '#9EFF4D';
                                ctx.font = '700 ' + (isVertical ? 24 : 16) + 'px system-ui, -apple-system, sans-serif';
                                ctx.fillText('IPK ' + this.card.ipk.toFixed(2) + ' · ' + this.card.approvedSemesters + ' Sem Approved', x0 + w0 - 36, hy + (isStory916 ? 260 : (isFeed45 ? 206 : 132)));
                                ctx.textAlign = 'left';

                                // 4 Pillars
                                const comps = [
                                    { label: 'Akademik (40%)', val: this.card.akademik },
                                    { label: 'Progres (25%)', val: this.card.progres },
                                    { label: 'Konsistensi (15%)', val: this.card.konsistensi },
                                    { label: 'Kontribusi (20%)', val: this.card.kontribusi },
                                ];

                                if (isVertical) {
                                    const sectionTitleY = hy + hh + (isStory916 ? 84 : 52);
                                    if (isStory916) {
                                        ctx.fillStyle = '#A1A1AA';
                                        ctx.font = '800 22px system-ui, -apple-system, sans-serif';
                                        ctx.fillText('RINCIAN 4 PILAR PRESTASI', x0, sectionTitleY);
                                    }
                                    let cy = isStory916 ? sectionTitleY + 62 : sectionTitleY;
                                    const rowGap = isStory916 ? 136 : 96;
                                    const barH = isStory916 ? 24 : 18;
                                    for (const c of comps) {
                                        ctx.fillStyle = '#E4E4E7';
                                        ctx.font = '700 ' + (isStory916 ? 30 : 25) + 'px system-ui, -apple-system, sans-serif';
                                        ctx.fillText(c.label, x0, cy);
                                        ctx.textAlign = 'right';
                                        ctx.fillStyle = '#9EFF4D';
                                        ctx.fillText(c.val.toFixed(2), x0 + w0, cy);
                                        ctx.textAlign = 'left';

                                        this.roundRect(ctx, x0, cy + 18, w0, barH, barH / 2);
                                        ctx.fillStyle = 'rgba(255,255,255,0.08)';
                                        ctx.fill();
                                        this.roundRect(ctx, x0, cy + 18, Math.max(barH, (Math.min(100, c.val) / 100) * w0), barH, barH / 2);
                                        ctx.fillStyle = '#9EFF4D';
                                        ctx.fill();
                                        cy += rowGap;
                                    }
                                } else {
                                    const colW = (w0 - 72) / 4;
                                    const cy = hy + hh + 28;
                                    comps.forEach((c, i) => {
                                        const bx = x0 + i * (colW + 24);
                                        this.roundRect(ctx, bx, cy, colW, 112, 20);
                                        ctx.fillStyle = 'rgba(255,255,255,0.03)';
                                        ctx.fill();
                                        ctx.fillStyle = '#A1A1AA';
                                        ctx.font = '700 15px system-ui, -apple-system, sans-serif';
                                        ctx.fillText(c.label, bx + 18, cy + 32);
                                        ctx.fillStyle = '#FFFFFF';
                                        ctx.font = '800 30px system-ui, -apple-system, sans-serif';
                                        ctx.fillText(c.val.toFixed(1), bx + 18, cy + 72);
                                        this.roundRect(ctx, bx + 18, cy + 86, colW - 36, 8, 4);
                                        ctx.fillStyle = 'rgba(255,255,255,0.10)';
                                        ctx.fill();
                                        this.roundRect(ctx, bx + 18, cy + 86, Math.max(8, (Math.min(100, c.val) / 100) * (colW - 36)), 8, 4);
                                        ctx.fillStyle = '#9EFF4D';
                                        ctx.fill();
                                    });
                                }

                                // Footer
                                const footY = padTop + cardH - (isStory916 ? 56 : (isFeed45 ? 38 : 22));
                                ctx.fillStyle = '#71717A';
                                ctx.font = '600 ' + (isVertical ? 22 : 15) + 'px system-ui, -apple-system, sans-serif';
                                ctx.fillText('✓ Terverifikasi Admin berdasarkan KHS & Bukti · GPA Rank', x0, footY);

                                const link = document.createElement('a');
                                link.download = 'gpa-rank-' + this.card.slug + '-' + format + '.png';
                                link.href = canvas.toDataURL('image/png');
                                link.click();
                            } finally {
                                this.exporting = false;
                            }
                        },
                        async copyToClipboard(text, flag) {
                            try {
                                await navigator.clipboard.writeText(text);
                                this[flag] = true;
                                setTimeout(() => this[flag] = false, 2200);
                            } catch (e) {}
                        }
                     }">
                    <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                        <div class="flex items-start gap-3.5">
                            @if ($shareCard['universityLogoUrl'])
                                <img src="{{ $shareCard['universityLogoUrl'] }}"
                                     alt="Logo {{ $shareCard['universityName'] }}"
                                     class="h-12 w-12 shrink-0 rounded-full border border-[#9EFF4D]/35 bg-[#0B0C0B] object-contain p-1">
                            @endif
                            <div>
                                <span class="text-xs font-bold uppercase tracking-widest text-[#9EFF4D]">Bagikan & Ekspor Rank ke Sosial Media</span>
                                <p class="mt-1 text-xs text-zinc-400">
                                    Unduh kartu peringkat lengkap dengan <strong class="text-zinc-200">logo universitas, rank, tier, IPK, dan 4 pilar</strong> dalam format PNG siap unggah ke Instagram Story, Feed, X, atau LinkedIn.
                                    @if (! $shareCard['canPublicShare'])
                                        <span class="text-amber-300">Aktifkan mode publik & pilih prodi di Profil agar tautan kartu publik bisa dibuka temanmu.</span>
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                            <button type="button" @click="exportRankPng('story')" :disabled="exporting"
                                    class="rounded-full bg-[#9EFF4D] px-4 py-2 font-extrabold uppercase tracking-wider text-[#060606] shadow-lime-sm transition hover:bg-[#B8FF78] disabled:opacity-60">
                                <span x-text="exporting ? 'Memproses...' : 'PNG IG Story (9:16)'"></span>
                            </button>
                            <button type="button" @click="exportRankPng('feed')" :disabled="exporting"
                                    class="rounded-full border border-[#9EFF4D]/45 bg-[#9EFF4D]/15 px-4 py-2 font-extrabold uppercase tracking-wider text-[#9EFF4D] transition hover:bg-[#9EFF4D] hover:text-[#060606] disabled:opacity-60">
                                PNG IG Feed (4:5)
                            </button>
                            <button type="button" @click="exportRankPng('landscape')" :disabled="exporting"
                                    class="rounded-full border border-[#9EFF4D]/35 bg-[#9EFF4D]/10 px-4 py-2 font-extrabold uppercase tracking-wider text-[#9EFF4D] transition hover:bg-[#9EFF4D] hover:text-[#060606] disabled:opacity-60">
                                PNG LinkedIn / X
                            </button>
                            <a href="https://wa.me/?text={{ urlencode($shareCard['shareText'].' '.$shareCard['shareUrl']) }}"
                               target="_blank" rel="noopener"
                               class="rounded-full border border-emerald-400/30 bg-emerald-500/10 px-3.5 py-2 text-emerald-300 transition hover:bg-emerald-500/20">
                                WhatsApp
                            </a>
                            <a href="https://twitter.com/intent/tweet?text={{ urlencode($shareCard['shareText']) }}&url={{ urlencode($shareCard['shareUrl']) }}"
                               target="_blank" rel="noopener"
                               class="rounded-full border border-white/15 bg-white/5 px-3.5 py-2 text-white transition hover:border-white/35">
                                X
                            </a>
                            <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode($shareCard['shareUrl']) }}"
                               target="_blank" rel="noopener"
                               class="rounded-full border border-sky-400/30 bg-sky-500/10 px-3.5 py-2 text-sky-300 transition hover:bg-sky-500/20">
                                LinkedIn
                            </a>
                            <button type="button" @click="copyToClipboard(card.shareText + ' ' + card.shareUrl, 'copiedCaption')"
                                    class="rounded-full border border-white/15 bg-white/5 px-3.5 py-2 text-zinc-200 transition hover:border-[#9EFF4D]/40 hover:text-[#9EFF4D]">
                                <span x-text="copiedCaption ? '✓ Tersalin!' : 'Salin Caption'"></span>
                            </button>
                            @if ($shareCard['publicShareUrl'])
                                <a href="{{ $shareCard['publicShareUrl'] }}"
                                   class="rounded-full border border-[#9EFF4D]/35 bg-white/5 px-3.5 py-2 text-[#9EFF4D] transition hover:bg-[#9EFF4D]/15">
                                    Kartu Publik →
                                </a>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Mahasiswa: Interactive Smooth Curve Chart (Tren IPS & Skor Komposit) -->
                <x-trend-chart :series="$chartSeries" />

                @if (! empty($prodiRank['averages']))
                    <!-- Perbandingan Komponen vs Rata-Rata Prodi -->
                    <div class="gpa-card gpa-spotlight-card p-6">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="text-xs font-bold uppercase tracking-widest text-zinc-400">Perbandingan vs Rata-Rata Prodi</span>
                                <p class="mt-0.5 text-xs text-zinc-500">
                                    Selisih tiap komponen skormu dibanding rata-rata {{ $prodiRank['total_students'] }} mahasiswa di {{ $user->prodi?->nama }}.
                                </p>
                            </div>
                            @php $totalDiff = $prodiRank['averages']['total']['diff']; @endphp
                            <span class="rounded-full border px-3 py-1 text-xs font-extrabold tabular-nums {{ $totalDiff >= 0 ? 'border-[#9EFF4D]/35 bg-[#9EFF4D]/15 text-[#9EFF4D]' : 'border-rose-400/35 bg-rose-400/10 text-rose-300' }}">
                                Total: {{ $totalDiff >= 0 ? '+' : '' }}{{ number_format($totalDiff, 2) }} vs rata-rata ({{ number_format($prodiRank['averages']['total']['avg'], 2) }})
                            </span>
                        </div>

                        <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                            @foreach (['akademik' => 'Akademik', 'progres' => 'Progres', 'konsistensi' => 'Konsistensi', 'kontribusi' => 'Kontribusi'] as $key => $label)
                                @php
                                    $item = $prodiRank['averages'][$key];
                                    $isPositive = $item['diff'] >= 0;
                                @endphp
                                <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-4">
                                    <div class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">{{ $label }}</div>
                                    <div class="mt-2 flex items-baseline justify-between gap-1">
                                        <span class="text-xl font-extrabold tabular-nums text-white">{{ number_format($score[$key], 1) }}</span>
                                        <span class="text-xs font-extrabold tabular-nums {{ $isPositive ? 'text-[#9EFF4D]' : 'text-rose-400' }}">
                                            {{ $isPositive ? '+' : '' }}{{ number_format($item['diff'], 1) }}
                                        </span>
                                    </div>
                                    <div class="mt-1 text-[11px] text-zinc-500">Rata-rata prodi: {{ number_format($item['avg'], 1) }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Mahasiswa: Rekomendasi Cerdas + Simulator What-If Skor -->
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <div class="gpa-card gpa-spotlight-card p-6 lg:col-span-6">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold uppercase tracking-widest text-zinc-400">Rekomendasi Aksi Cerdas</span>
                            <span class="text-[11px] font-semibold text-zinc-500">Prioritas skor tertinggi</span>
                        </div>

                        <div class="mt-4 space-y-3">
                            @foreach ($recommendations as $rec)
                                <div class="flex flex-col justify-between gap-3 rounded-2xl border border-white/10 bg-white/[0.03] p-4 sm:flex-row sm:items-center">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h4 class="text-sm font-bold text-white">{{ $rec['title'] }}</h4>
                                            <span class="rounded-full border border-[#9EFF4D]/25 bg-[#9EFF4D]/10 px-2 py-0.5 text-[10px] font-extrabold text-[#9EFF4D]">
                                                {{ $rec['impact'] }}
                                            </span>
                                        </div>
                                        <p class="mt-1 text-xs leading-relaxed text-zinc-400">{{ $rec['description'] }}</p>
                                    </div>
                                    <a href="{{ $rec['url'] }}"
                                       class="shrink-0 rounded-full border border-white/15 bg-white/5 px-3.5 py-1.5 text-center text-xs font-bold text-white transition hover:border-[#9EFF4D] hover:text-[#9EFF4D]">
                                        {{ $rec['cta'] }} →
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="gpa-card gpa-spotlight-card p-6 lg:col-span-6"
                         x-data="{
                            seed: @js($simulatorSeed),
                            addSemester: true,
                            nextIps: 3.75,
                            nextSks: 20,
                            addKampus: 0,
                            addNasional: 1,
                            addInternasional: 0,
                            get result() {
                                let sks = Number(this.seed.totalSks) || 0;
                                let bobot = Number(this.seed.totalBobot) || 0;
                                let ipsList = [...(this.seed.ipsList || [])];
                                let semCount = Number(this.seed.approvedSemesters) || 0;

                                if (this.addSemester) {
                                    const s = Math.max(1, Math.min(24, Number(this.nextSks) || 0));
                                    const i = Math.max(0, Math.min(4, Number(this.nextIps) || 0));
                                    sks += s;
                                    bobot += i * s;
                                    ipsList.push(i);
                                    semCount += 1;
                                }

                                const ipk = sks > 0 ? (bobot / sks) : 0;
                                const ak = Math.round(((ipk / 4.0) * 100.0) * 100) / 100;
                                const pr = Math.round((Math.min(semCount / 8, 1.0) * 100.0) * 100) / 100;

                                let ko = 0;
                                if (ipsList.length === 1) {
                                    ko = 50;
                                } else if (ipsList.length >= 2) {
                                    const mean = ipsList.reduce((a, b) => a + b, 0) / ipsList.length;
                                    const variance = ipsList.reduce((a, b) => a + Math.pow(b - mean, 2), 0) / ipsList.length;
                                    const sd = Math.sqrt(variance);
                                    ko = Math.round(Math.max(0, Math.min(100, 100 - sd * 100)) * 100) / 100;
                                }

                                const extraPoin = (Number(this.addKampus) || 0) * 10
                                    + (Number(this.addNasional) || 0) * 25
                                    + (Number(this.addInternasional) || 0) * 50;
                                const kt = Math.round(Math.min(100, (Number(this.seed.approvedContribRaw) || 0) + extraPoin) * 100) / 100;

                                const total = Math.round((0.40 * ak + 0.25 * pr + 0.15 * ko + 0.20 * kt) * 100) / 100;
                                const delta = Math.round((total - (Number(this.seed.currentTotal) || 0)) * 100) / 100;
                                let tier = 'Bronze';
                                if (total >= 85) tier = 'Diamond';
                                else if (total >= 70) tier = 'Gold';
                                else if (total >= 50) tier = 'Silver';

                                return { ak, pr, ko, kt, total, delta, tier };
                            }
                         }">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="text-xs font-bold uppercase tracking-widest text-zinc-400">Simulator What-If Skor</span>
                                <p class="mt-0.5 text-xs text-zinc-500">Simulasi lokal (tidak mengubah data database).</p>
                            </div>
                            <div class="text-right">
                                <span class="text-2xl font-extrabold tabular-nums text-[#9EFF4D]" x-text="result.total.toFixed(2)"></span>
                                <span class="ms-1.5 rounded-full border border-[#9EFF4D]/30 bg-[#9EFF4D]/15 px-2.5 py-0.5 text-[11px] font-extrabold text-[#9EFF4D]"
                                      x-text="result.tier"></span>
                                <div class="text-[11px] font-bold tabular-nums"
                                     :class="result.delta >= 0 ? 'text-[#9EFF4D]' : 'text-rose-400'"
                                     x-text="(result.delta >= 0 ? '+' : '') + result.delta.toFixed(2) + ' dari skor sekarang'"></div>
                            </div>
                        </div>

                        <div class="mt-4 space-y-4 text-xs">
                            <label class="flex items-center gap-2 font-semibold text-zinc-200">
                                <input type="checkbox" x-model="addSemester"
                                       class="rounded border-white/20 bg-[#0B0C0B] text-[#9EFF4D] focus:ring-[#9EFF4D]">
                                <span>Simulasikan 1 semester berikutnya (approved)</span>
                            </label>

                            <div x-show="addSemester" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div class="rounded-2xl border border-white/10 bg-[#0B0C0B] p-3">
                                    <div class="flex justify-between font-bold text-zinc-300">
                                        <span>Target IPS</span>
                                        <span class="tabular-nums text-[#9EFF4D]" x-text="Number(nextIps).toFixed(2)"></span>
                                    </div>
                                    <input type="range" min="1.50" max="4.00" step="0.05" x-model="nextIps"
                                           class="mt-2 w-full accent-[#9EFF4D]">
                                </div>
                                <div class="rounded-2xl border border-white/10 bg-[#0B0C0B] p-3">
                                    <div class="flex justify-between font-bold text-zinc-300">
                                        <span>Jumlah SKS</span>
                                        <span class="tabular-nums text-white" x-text="nextSks + ' SKS'"></span>
                                    </div>
                                    <input type="range" min="12" max="24" step="1" x-model="nextSks"
                                           class="mt-2 w-full accent-[#9EFF4D]">
                                </div>
                            </div>

                            <div class="grid grid-cols-3 gap-2.5">
                                <div class="rounded-2xl border border-white/10 bg-[#0B0C0B] p-3">
                                    <label class="block text-[11px] font-bold text-zinc-400">Kampus (+10)</label>
                                    <input type="number" min="0" max="10" x-model="addKampus"
                                           class="mt-1.5 w-full rounded-xl border border-white/15 bg-black/40 px-2.5 py-1.5 text-sm font-bold text-white focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                                </div>
                                <div class="rounded-2xl border border-white/10 bg-[#0B0C0B] p-3">
                                    <label class="block text-[11px] font-bold text-teal-300">Nasional (+25)</label>
                                    <input type="number" min="0" max="4" x-model="addNasional"
                                           class="mt-1.5 w-full rounded-xl border border-white/15 bg-black/40 px-2.5 py-1.5 text-sm font-bold text-white focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                                </div>
                                <div class="rounded-2xl border border-white/10 bg-[#0B0C0B] p-3">
                                    <label class="block text-[11px] font-bold text-[#9EFF4D]">Inter (+50)</label>
                                    <input type="number" min="0" max="2" x-model="addInternasional"
                                           class="mt-1.5 w-full rounded-xl border border-white/15 bg-black/40 px-2.5 py-1.5 text-sm font-bold text-white focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                                </div>
                            </div>

                            <div class="grid grid-cols-4 gap-2 rounded-2xl border border-white/10 bg-white/[0.03] p-3 text-center">
                                <div>
                                    <div class="text-[10px] font-bold uppercase text-zinc-500">Akademik</div>
                                    <div class="mt-0.5 font-extrabold tabular-nums text-white" x-text="result.ak.toFixed(1)"></div>
                                </div>
                                <div>
                                    <div class="text-[10px] font-bold uppercase text-zinc-500">Progres</div>
                                    <div class="mt-0.5 font-extrabold tabular-nums text-white" x-text="result.pr.toFixed(1)"></div>
                                </div>
                                <div>
                                    <div class="text-[10px] font-bold uppercase text-zinc-500">Konsistensi</div>
                                    <div class="mt-0.5 font-extrabold tabular-nums text-white" x-text="result.ko.toFixed(1)"></div>
                                </div>
                                <div>
                                    <div class="text-[10px] font-bold uppercase text-zinc-500">Kontribusi</div>
                                    <div class="mt-0.5 font-extrabold tabular-nums text-[#9EFF4D]" x-text="result.kt.toFixed(1)"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Mahasiswa: Verification Status + Quick Actions -->
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <div class="gpa-card gpa-spotlight-card p-6 lg:col-span-7">
                        <span class="text-xs font-bold uppercase tracking-widest text-zinc-400">Status Verifikasi</span>

                        <div class="mt-4 divide-y divide-white/[0.07]">
                            <div class="flex flex-wrap items-center justify-between gap-3 py-3.5 text-sm">
                                <span class="font-bold text-white">Semester</span>
                                <div class="flex flex-wrap gap-2 text-xs font-bold">
                                    <span class="rounded-full border border-[#9EFF4D]/25 bg-[#9EFF4D]/15 px-2.5 py-1 text-[#9EFF4D]">{{ $semesterCounts['approved'] }} Approved</span>
                                    <span class="rounded-full border border-yellow-400/25 bg-yellow-400/15 px-2.5 py-1 text-yellow-300">{{ $semesterCounts['pending'] }} Pending</span>
                                    <span class="rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-zinc-300">{{ $semesterCounts['draft'] }} Draft</span>
                                    @if ($semesterCounts['rejected'] > 0)
                                        <span class="rounded-full border border-rose-400/25 bg-rose-400/15 px-2.5 py-1 text-rose-300">{{ $semesterCounts['rejected'] }} Rejected</span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 py-3.5 text-sm">
                                <span class="font-bold text-white">Kontribusi</span>
                                <div class="flex flex-wrap gap-2 text-xs font-bold">
                                    <span class="rounded-full border border-[#9EFF4D]/25 bg-[#9EFF4D]/15 px-2.5 py-1 text-[#9EFF4D]">{{ $contributionCounts['approved'] }} Approved</span>
                                    <span class="rounded-full border border-yellow-400/25 bg-yellow-400/15 px-2.5 py-1 text-yellow-300">{{ $contributionCounts['pending'] }} Pending</span>
                                    @if ($contributionCounts['rejected'] > 0)
                                        <span class="rounded-full border border-rose-400/25 bg-rose-400/15 px-2.5 py-1 text-rose-300">{{ $contributionCounts['rejected'] }} Rejected</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        @if ($rejectedSemesters->isNotEmpty() || $rejectedContributions->isNotEmpty())
                            <div class="mt-4 space-y-2.5">
                                @foreach ($rejectedSemesters as $rejSem)
                                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-400/30 bg-amber-400/10 px-4 py-3 text-xs text-amber-200">
                                        <span>
                                            <strong>⚠ Semester {{ $rejSem->semester_ke }} ditolak:</strong>
                                            {{ $rejSem->catatan_verifikator ?? 'Silakan periksa kembali data nilai dan KHS Anda.' }}
                                        </span>
                                        <a href="{{ route('semesters.show', $rejSem) }}" class="font-bold text-[#9EFF4D] hover:underline">
                                            Perbaiki →
                                        </a>
                                    </div>
                                @endforeach

                                @foreach ($rejectedContributions as $rejKtr)
                                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-rose-400/30 bg-rose-400/10 px-4 py-3 text-xs text-rose-200">
                                        <span>
                                            <strong>⚠ Kontribusi "{{ $rejKtr->judul }}" ditolak:</strong>
                                            {{ $rejKtr->catatan_verifikator ?? 'Silakan perbaiki data atau bukti kontribusi Anda.' }}
                                        </span>
                                        <a href="{{ route('contributions.edit', $rejKtr) }}" class="font-bold text-[#9EFF4D] hover:underline">
                                            Perbaiki →
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="gpa-card gpa-spotlight-card p-6 lg:col-span-5">
                        <span class="text-xs font-bold uppercase tracking-widest text-zinc-400">Aksi Cepat</span>
                        <div class="mt-4 flex flex-col gap-2.5">
                            @if (Route::has('semesters.index'))
                                <a href="{{ route('semesters.index') }}"
                                   class="gpa-spotlight-card flex items-center justify-between rounded-2xl border border-white/10 bg-white/[0.04] px-4 py-3.5 text-sm font-semibold text-white transition hover:border-[#9EFF4D]/40">
                                    <span>Kelola Semester & Nilai</span>
                                    <span class="font-bold text-[#9EFF4D]">→</span>
                                </a>
                            @endif

                            <a href="{{ route('contributions.index') }}"
                               class="gpa-spotlight-card flex items-center justify-between rounded-2xl border border-white/10 bg-white/[0.04] px-4 py-3.5 text-sm font-semibold text-white transition hover:border-[#9EFF4D]/40">
                                <span>Kelola Kontribusi & Prestasi</span>
                                <span class="font-bold text-[#9EFF4D]">→</span>
                            </a>

                            @if (Route::has('leaderboard.index'))
                                <a href="{{ route('leaderboard.index') }}"
                                   class="gpa-spotlight-card flex items-center justify-between rounded-2xl border border-white/10 bg-white/[0.04] px-4 py-3.5 text-sm font-semibold text-white transition hover:border-[#9EFF4D]/40">
                                    <span>Lihat Leaderboard Prodi</span>
                                    <span class="font-bold text-[#9EFF4D]">→</span>
                                </a>
                            @endif

                            <a href="{{ route('profile.edit') }}"
                               class="gpa-spotlight-card flex items-center justify-between rounded-2xl border border-white/10 bg-white/[0.04] px-4 py-3.5 text-sm font-semibold text-white transition hover:border-[#9EFF4D]/40">
                                <span>Atur Prodi & Privasi Profil</span>
                                <span class="font-bold text-[#9EFF4D]">→</span>
                            </a>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
