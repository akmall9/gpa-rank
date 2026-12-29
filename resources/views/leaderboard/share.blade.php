<x-public-layout title="Kartu Peringkat {{ $student->name }} — GPA Rank">
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-extrabold tracking-tight text-white">Kartu Peringkat & Bagikan ke Sosmed</h2>
                <p class="mt-1 text-xs text-zinc-400">
                    Ekspor kartu peringkat berlogo universitas sebagai PNG (IG Story 9:16, IG Feed 4:5, LinkedIn/X) atau bagikan tautan langsung.
                </p>
            </div>
            <a href="{{ route('leaderboard.index', ['prodi_id' => $student->prodi_id]) }}"
               class="text-xs font-semibold text-zinc-400 transition hover:text-[#9EFF4D]">
                ← Kembali ke Leaderboard
            </a>
        </div>
    </x-slot>

    @php
        $university = $student->prodi?->faculty?->university;
        $faculty = $student->prodi?->faculty;

        $cardPayload = [
            'name' => $student->name,
            'prodi' => $student->prodi->full_label,
            'prodiName' => $student->prodi->nama,
            'facultyName' => $faculty?->nama,
            'universityName' => $university?->nama,
            'universityShort' => $university?->singkatan ?? $university?->monogram,
            'universityLogoUrl' => $university?->logo_url,
            'angkatan' => $student->angkatan ? 'Angkatan '.$student->angkatan : 'Mahasiswa Aktif',
            'rank' => $rank,
            'totalStudents' => $totalStudents,
            'percentile' => $percentile,
            'total' => (float) $score['total'],
            'tier' => (string) $score['tier'],
            'akademik' => (float) $score['akademik'],
            'progres' => (float) $score['progres'],
            'konsistensi' => (float) $score['konsistensi'],
            'kontribusi' => (float) $score['kontribusi'],
            'ipk' => (float) $ipkApproved,
            'approvedSemesters' => (int) $approvedSemestersCount,
            'shareUrl' => $shareUrl,
            'shareText' => $shareText,
            'slug' => \Illuminate\Support\Str::slug($student->name),
        ];
    @endphp

    <div class="py-8"
         x-data="{
            data: @js($cardPayload),
            copiedLink: false,
            copiedCaption: false,
            exporting: false,
            tierColors(tier) {
                const map = {
                    Diamond: { bg: '#083344', border: '#22d3ee', text: '#67e8f9', glow: 'rgba(34,211,238,0.22)' },
                    Gold: { bg: '#422006', border: '#facc15', text: '#fde047', glow: 'rgba(250,204,21,0.22)' },
                    Silver: { bg: '#27272a', border: '#d4d4d8', text: '#f4f4f5', glow: 'rgba(212,212,216,0.18)' },
                    Bronze: { bg: '#431407', border: '#fb923c', text: '#fdba74', glow: 'rgba(251,146,60,0.20)' }
                };
                return map[tier] || map.Bronze;
            },
            roundRect(ctx, x, y, w, h, r) {
                ctx.beginPath();
                ctx.moveTo(x + r, y);
                ctx.arcTo(x + w, y, x + w, y + h, r);
                ctx.arcTo(x + w, y + h, x, y + h, r);
                ctx.arcTo(x, y + h, x, y, r);
                ctx.arcTo(x, y, x + w, y, r);
                ctx.closePath();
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
                    ctx.fillText((this.data.universityShort || 'GPA').slice(0, 4), cx, cy + 2);
                }
                ctx.restore();
            },
            async renderCanvas(format) {
                const isStory916 = format === 'story';
                const isFeed45 = format === 'feed';
                const isVertical = isStory916 || isFeed45;
                const W = isVertical ? 1080 : 1200;
                const H = isStory916 ? 1920 : (isFeed45 ? 1350 : 630);
                const canvas = document.createElement('canvas');
                canvas.width = W;
                canvas.height = H;
                const ctx = canvas.getContext('2d');
                const tc = this.tierColors(this.data.tier);
                const logoImg = await this.loadImage(this.data.universityLogoUrl);

                // Background
                ctx.fillStyle = '#060706';
                ctx.fillRect(0, 0, W, H);

                const g1 = ctx.createRadialGradient(W * 0.85, H * 0.12, 20, W * 0.85, H * 0.12, W * 0.65);
                g1.addColorStop(0, 'rgba(158, 255, 77, 0.24)');
                g1.addColorStop(1, 'rgba(6, 7, 6, 0)');
                ctx.fillStyle = g1;
                ctx.fillRect(0, 0, W, H);

                const g2 = ctx.createRadialGradient(W * 0.15, H * 0.88, 20, W * 0.15, H * 0.88, W * 0.50);
                g2.addColorStop(0, tc.glow);
                g2.addColorStop(1, 'rgba(6, 7, 6, 0)');
                ctx.fillStyle = g2;
                ctx.fillRect(0, 0, W, H);

                // Card Frame (with IG Story safe zone)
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

                const innerX = padX + (isVertical ? 56 : 44);
                const innerW = cardW - (isVertical ? 112 : 88);

                // Header with Official University Logo
                const logoR = isStory916 ? 50 : (isFeed45 ? 42 : 34);
                const headerY = padTop + (isVertical ? 64 : 42);
                this.drawLogoBadge(ctx, logoImg, innerX + logoR, headerY + logoR, logoR);

                const textX = innerX + logoR * 2 + (isVertical ? 26 : 20);
                ctx.fillStyle = '#9EFF4D';
                ctx.font = '800 ' + (isVertical ? 22 : 16) + 'px system-ui, -apple-system, sans-serif';
                ctx.fillText('GPA RANK · VERIFIED ACHIEVEMENT', textX, headerY + (isVertical ? 30 : 22));

                ctx.fillStyle = '#FFFFFF';
                ctx.font = '700 ' + (isVertical ? 26 : 19) + 'px system-ui, -apple-system, sans-serif';
                ctx.fillText((this.data.universityName || 'GPA Rank Campus').slice(0, isVertical ? 34 : 42), textX, headerY + (isVertical ? 66 : 48));

                if (isVertical && this.data.facultyName) {
                    ctx.fillStyle = '#A1A1AA';
                    ctx.font = '600 22px system-ui, -apple-system, sans-serif';
                    ctx.fillText((this.data.facultyName + ' · ' + this.data.prodiName).slice(0, 44), textX, headerY + 98);
                }

                // Tier Pill
                const tierLabel = 'TIER ' + this.data.tier.toUpperCase();
                ctx.font = '800 ' + (isVertical ? 22 : 16) + 'px system-ui, -apple-system, sans-serif';
                const pillW = ctx.measureText(tierLabel).width + (isVertical ? 44 : 32);
                const pillH = isVertical ? 48 : 36;
                const pillX = innerX + innerW - pillW;
                const pillY = headerY + (isVertical ? 4 : 6);
                this.roundRect(ctx, pillX, pillY, pillW, pillH, pillH / 2);
                ctx.fillStyle = tc.bg;
                ctx.fill();
                ctx.lineWidth = 2;
                ctx.strokeStyle = tc.border;
                ctx.stroke();
                ctx.fillStyle = tc.text;
                ctx.textAlign = 'center';
                ctx.fillText(tierLabel, pillX + pillW / 2, pillY + (isVertical ? 31 : 23));
                ctx.textAlign = 'left';

                // Name & Prodi
                const nameY = headerY + logoR * 2 + (isStory916 ? 88 : (isFeed45 ? 58 : 44));
                ctx.fillStyle = '#FFFFFF';
                ctx.font = '900 ' + (isStory916 ? 60 : (isFeed45 ? 52 : 38)) + 'px system-ui, -apple-system, sans-serif';
                ctx.fillText(this.data.name.slice(0, 26), innerX, nameY);

                ctx.fillStyle = '#A1A1AA';
                ctx.font = '600 ' + (isVertical ? 26 : 19) + 'px system-ui, -apple-system, sans-serif';
                const subLine = isVertical
                    ? (this.data.prodiName + ' · ' + this.data.angkatan)
                    : (this.data.prodi + ' · ' + this.data.angkatan);
                ctx.fillText(subLine.slice(0, isVertical ? 46 : 62), innerX, nameY + (isVertical ? 44 : 32));

                // Rank & Total Score Highlight
                const heroY = nameY + (isStory916 ? 88 : (isFeed45 ? 74 : 52));
                const heroH = isStory916 ? 310 : (isFeed45 ? 240 : 148);
                this.roundRect(ctx, innerX, heroY, innerW, heroH, 30);
                ctx.fillStyle = 'rgba(255,255,255,0.04)';
                ctx.fill();
                ctx.lineWidth = 1.5;
                ctx.strokeStyle = 'rgba(158, 255, 77, 0.22)';
                ctx.stroke();

                ctx.beginPath();
                ctx.moveTo(innerX + innerW / 2, heroY + 28);
                ctx.lineTo(innerX + innerW / 2, heroY + heroH - 28);
                ctx.strokeStyle = 'rgba(255,255,255,0.08)';
                ctx.stroke();

                // Left: Rank
                ctx.fillStyle = '#A1A1AA';
                ctx.font = '700 ' + (isVertical ? 22 : 15) + 'px system-ui, -apple-system, sans-serif';
                ctx.fillText('PERINGKAT PRODI', innerX + 36, heroY + (isStory916 ? 62 : (isFeed45 ? 50 : 38)));

                ctx.fillStyle = '#9EFF4D';
                ctx.font = '900 ' + (isStory916 ? 124 : (isFeed45 ? 96 : 64)) + 'px system-ui, -apple-system, sans-serif';
                ctx.fillText('#' + this.data.rank, innerX + 36, heroY + (isStory916 ? 198 : (isFeed45 ? 156 : 104)));

                ctx.fillStyle = '#D4D4D8';
                ctx.font = '600 ' + (isVertical ? 24 : 16) + 'px system-ui, -apple-system, sans-serif';
                ctx.fillText('dari ' + this.data.totalStudents + ' mahasiswa · Top ' + this.data.percentile + '%', innerX + 36, heroY + (isStory916 ? 260 : (isFeed45 ? 206 : 132)));

                // Right: Composite Score
                ctx.textAlign = 'right';
                ctx.fillStyle = '#A1A1AA';
                ctx.font = '700 ' + (isVertical ? 22 : 15) + 'px system-ui, -apple-system, sans-serif';
                ctx.fillText('SKOR KOMPOSIT', innerX + innerW - 36, heroY + (isStory916 ? 62 : (isFeed45 ? 50 : 38)));

                ctx.fillStyle = '#FFFFFF';
                ctx.font = '900 ' + (isStory916 ? 124 : (isFeed45 ? 96 : 64)) + 'px system-ui, -apple-system, sans-serif';
                ctx.fillText(this.data.total.toFixed(2), innerX + innerW - 36, heroY + (isStory916 ? 198 : (isFeed45 ? 156 : 104)));

                ctx.fillStyle = '#9EFF4D';
                ctx.font = '700 ' + (isVertical ? 24 : 16) + 'px system-ui, -apple-system, sans-serif';
                ctx.fillText('IPK ' + this.data.ipk.toFixed(2) + ' · ' + this.data.approvedSemesters + ' Sem Approved', innerX + innerW - 36, heroY + (isStory916 ? 260 : (isFeed45 ? 206 : 132)));
                ctx.textAlign = 'left';

                // 4 Components
                const comps = [
                    { label: 'Akademik (40%)', val: this.data.akademik },
                    { label: 'Progres (25%)', val: this.data.progres },
                    { label: 'Konsistensi (15%)', val: this.data.konsistensi },
                    { label: 'Kontribusi (20%)', val: this.data.kontribusi },
                ];

                if (isVertical) {
                    const sectionTitleY = heroY + heroH + (isStory916 ? 84 : 52);
                    if (isStory916) {
                        ctx.fillStyle = '#A1A1AA';
                        ctx.font = '800 22px system-ui, -apple-system, sans-serif';
                        ctx.fillText('RINCIAN 4 PILAR PRESTASI', innerX, sectionTitleY);
                    }
                    let cy = isStory916 ? sectionTitleY + 62 : sectionTitleY;
                    const rowGap = isStory916 ? 136 : 96;
                    const barH = isStory916 ? 24 : 18;
                    for (const c of comps) {
                        ctx.fillStyle = '#E4E4E7';
                        ctx.font = '700 ' + (isStory916 ? 30 : 25) + 'px system-ui, -apple-system, sans-serif';
                        ctx.fillText(c.label, innerX, cy);
                        ctx.textAlign = 'right';
                        ctx.fillStyle = '#9EFF4D';
                        ctx.fillText(c.val.toFixed(2), innerX + innerW, cy);
                        ctx.textAlign = 'left';

                        this.roundRect(ctx, innerX, cy + 18, innerW, barH, barH / 2);
                        ctx.fillStyle = 'rgba(255,255,255,0.08)';
                        ctx.fill();

                        const fillW = Math.max(barH, (Math.min(100, c.val) / 100) * innerW);
                        this.roundRect(ctx, innerX, cy + 18, fillW, barH, barH / 2);
                        ctx.fillStyle = '#9EFF4D';
                        ctx.fill();

                        cy += rowGap;
                    }
                } else {
                    const colW = (innerW - 24 * 3) / 4;
                    const cy = heroY + heroH + 28;
                    comps.forEach((c, i) => {
                        const bx = innerX + i * (colW + 24);
                        this.roundRect(ctx, bx, cy, colW, 112, 20);
                        ctx.fillStyle = 'rgba(255,255,255,0.03)';
                        ctx.fill();
                        ctx.lineWidth = 1;
                        ctx.strokeStyle = 'rgba(255,255,255,0.09)';
                        ctx.stroke();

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
                ctx.fillText('✓ Terverifikasi Admin berdasarkan KHS & Bukti Prestasi · GPA Rank', innerX, footY);

                return canvas;
            },
            async downloadPng(format) {
                this.exporting = true;
                try {
                    const canvas = await this.renderCanvas(format);
                    const link = document.createElement('a');
                    link.download = 'gpa-rank-' + this.data.slug + '-' + format + '.png';
                    link.href = canvas.toDataURL('image/png');
                    link.click();
                } finally {
                    this.exporting = false;
                }
            },
            async copyText(text, flag) {
                try {
                    await navigator.clipboard.writeText(text);
                    this[flag] = true;
                    setTimeout(() => this[flag] = false, 2200);
                } catch (e) {}
            },
            async nativeShare() {
                if (!navigator.share) return;
                try {
                    await navigator.share({
                        title: 'GPA Rank — ' + this.data.name,
                        text: this.data.shareText,
                        url: this.data.shareUrl
                    });
                } catch (e) {}
            }
         }">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- Preview Kartu Peringkat -->
                <div class="lg:col-span-7">
                    <div class="gpa-card gpa-spotlight-card overflow-hidden border-[#9EFF4D]/40 p-6 sm:p-8"
                         style="background: radial-gradient(circle at 92% 8%, rgba(158, 255, 77, 0.20), transparent 50%), #111211;">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                @if ($university)
                                    <img src="{{ $university->logo_url }}"
                                         alt="Logo {{ $university->nama }}"
                                         class="h-12 w-12 shrink-0 rounded-full border border-[#9EFF4D]/40 bg-[#0B0C0B] object-contain p-1">
                                @endif
                                <div>
                                    <span class="block text-[11px] font-extrabold uppercase tracking-widest text-[#9EFF4D]">
                                        GPA Rank · Verified Card
                                    </span>
                                    @if ($university)
                                        <span class="text-xs font-bold text-white">{{ $university->nama }}</span>
                                    @endif
                                </div>
                            </div>
                            <x-tier-badge :tier="$score['tier']" size="md" />
                        </div>

                        <div class="mt-5">
                            <h3 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">{{ $student->name }}</h3>
                            <p class="mt-1 text-xs font-semibold text-zinc-400">
                                {{ $student->prodi->full_label }}
                                @if ($student->angkatan)
                                    · Angkatan {{ $student->angkatan }}
                                @endif
                            </p>
                        </div>

                        <div class="mt-6 grid grid-cols-2 gap-4 rounded-2xl border border-white/10 bg-white/[0.04] p-5">
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Peringkat Prodi</div>
                                <div class="mt-1 text-4xl font-extrabold tabular-nums text-[#9EFF4D]">#{{ $rank }}</div>
                                <div class="mt-1 text-xs text-zinc-300">
                                    dari {{ $totalStudents }} mahasiswa · <strong class="text-white">Top {{ $percentile }}%</strong>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Skor Komposit</div>
                                <div class="mt-1 text-4xl font-extrabold tabular-nums text-white">{{ number_format($score['total'], 2) }}</div>
                                <div class="mt-1 text-xs font-semibold text-[#9EFF4D]">
                                    IPK {{ number_format($ipkApproved, 2) }} · {{ $approvedSemestersCount }} Sem Approved
                                </div>
                            </div>
                        </div>

                        <div class="mt-6 space-y-3">
                            @foreach ([
                                ['label' => 'Akademik (40%)', 'val' => $score['akademik']],
                                ['label' => 'Progres (25%)', 'val' => $score['progres']],
                                ['label' => 'Konsistensi (15%)', 'val' => $score['konsistensi']],
                                ['label' => 'Kontribusi (20%)', 'val' => $score['kontribusi']],
                            ] as $comp)
                                <div>
                                    <div class="flex justify-between text-xs font-bold">
                                        <span class="text-zinc-300">{{ $comp['label'] }}</span>
                                        <span class="tabular-nums text-[#9EFF4D]">{{ number_format($comp['val'], 2) }}</span>
                                    </div>
                                    <div class="gpa-bar-track mt-1.5">
                                        <div class="gpa-bar-fill" style="width: {{ min(100, $comp['val']) }}%;"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <p class="mt-6 border-t border-white/10 pt-4 text-[11px] text-zinc-500">
                            ✓ Diverifikasi admin berdasarkan KHS & bukti prestasi resmi · GPA Rank
                        </p>
                    </div>
                </div>

                <!-- Panel Ekspor Gambar & Share Sosial Media -->
                <div class="space-y-4 lg:col-span-5">
                    <div class="gpa-card gpa-spotlight-card p-6">
                        <h3 class="text-sm font-extrabold uppercase tracking-wider text-white">Ekspor Gambar PNG</h3>
                        <p class="mt-1 text-xs text-zinc-400">
                            Unduh kartu peringkat lengkap dengan logo universitas, rank, tier, IPK, dan 4 pilar siap posting ke sosial media.
                        </p>

                        <div class="mt-4 space-y-2.5">
                            <button type="button" @click="downloadPng('story')" :disabled="exporting"
                                    class="gpa-magnetic inline-flex w-full items-center justify-center rounded-full bg-[#9EFF4D] px-5 py-3 text-xs font-extrabold uppercase tracking-wider text-[#060606] shadow-lime-sm transition hover:bg-[#B8FF78] disabled:opacity-60">
                                <span x-text="exporting ? 'Memproses PNG...' : 'Unduh PNG · Instagram Story (9:16 · 1080×1920)'"></span>
                            </button>
                            <button type="button" @click="downloadPng('feed')" :disabled="exporting"
                                    class="inline-flex w-full items-center justify-center rounded-full border border-[#9EFF4D]/45 bg-[#9EFF4D]/15 px-5 py-3 text-xs font-extrabold uppercase tracking-wider text-[#9EFF4D] transition hover:bg-[#9EFF4D] hover:text-[#060606] disabled:opacity-60">
                                Unduh PNG · Instagram Feed (4:5 · 1080×1350)
                            </button>
                            <button type="button" @click="downloadPng('landscape')" :disabled="exporting"
                                    class="inline-flex w-full items-center justify-center rounded-full border border-[#9EFF4D]/30 bg-[#9EFF4D]/10 px-5 py-3 text-xs font-extrabold uppercase tracking-wider text-[#9EFF4D] transition hover:bg-[#9EFF4D] hover:text-[#060606] disabled:opacity-60">
                                Unduh PNG · LinkedIn / X (1200×630)
                            </button>
                        </div>
                    </div>

                    <div class="gpa-card gpa-spotlight-card p-6">
                        <h3 class="text-sm font-extrabold uppercase tracking-wider text-white">Bagikan ke Sosial Media</h3>
                        <p class="mt-1 text-xs text-zinc-400">Bagikan langsung tautan kartu peringkat publik ini.</p>

                        <div class="mt-4 grid grid-cols-2 gap-2.5 text-xs font-bold">
                            <a href="https://wa.me/?text={{ urlencode($shareText.' '.$shareUrl) }}"
                               target="_blank" rel="noopener"
                               class="flex items-center justify-center rounded-2xl border border-emerald-400/30 bg-emerald-500/10 px-4 py-2.5 text-emerald-300 transition hover:bg-emerald-500/20">
                                WhatsApp
                            </a>
                            <a href="https://twitter.com/intent/tweet?text={{ urlencode($shareText) }}&url={{ urlencode($shareUrl) }}"
                               target="_blank" rel="noopener"
                               class="flex items-center justify-center rounded-2xl border border-white/15 bg-white/5 px-4 py-2.5 text-white transition hover:border-white/35">
                                X / Twitter
                            </a>
                            <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode($shareUrl) }}"
                               target="_blank" rel="noopener"
                               class="flex items-center justify-center rounded-2xl border border-sky-400/30 bg-sky-500/10 px-4 py-2.5 text-sky-300 transition hover:bg-sky-500/20">
                                LinkedIn
                            </a>
                            <button type="button" @click="copyText(data.shareUrl, 'copiedLink')"
                                    class="flex items-center justify-center rounded-2xl border border-white/15 bg-white/5 px-4 py-2.5 text-zinc-200 transition hover:border-[#9EFF4D]/40 hover:text-[#9EFF4D]">
                                <span x-text="copiedLink ? '✓ Tautan Disalin!' : 'Salin Tautan'"></span>
                            </button>
                        </div>

                        <div class="mt-3 space-y-2">
                            <button type="button" @click="copyText(data.shareText + ' ' + data.shareUrl, 'copiedCaption')"
                                    class="w-full rounded-2xl border border-white/10 bg-[#0B0C0B] px-4 py-2.5 text-xs font-bold text-zinc-300 transition hover:border-[#9EFF4D]/40 hover:text-white">
                                <span x-text="copiedCaption ? '✓ Caption Siap Tempel!' : 'Salin Caption Siap Posting'"></span>
                            </button>
                            <button type="button" x-show="typeof navigator.share === 'function'" x-cloak @click="nativeShare()"
                                    class="w-full rounded-2xl border border-[#9EFF4D]/30 bg-[#9EFF4D]/10 px-4 py-2.5 text-xs font-bold text-[#9EFF4D] transition hover:bg-[#9EFF4D]/20">
                                Bagikan Lewat Perangkat (Native Share)
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-public-layout>
