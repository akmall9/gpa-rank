import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

function initGpaMouseTracking() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    const spotlight = document.getElementById('gpa-cursor-spotlight');
    const owl = document.getElementById('owl-mascot');
    const owlGlow = document.getElementById('mascot-glow');
    const glassStack = document.getElementById('glass-stack');
    const pupilL = document.getElementById('owl-pupil-left');
    const pupilR = document.getElementById('owl-pupil-right');

    let targetX = window.innerWidth * 0.5;
    let targetY = window.innerHeight * 0.4;
    let spotX = targetX;
    let spotY = targetY;
    let activePointer = false;

    window.addEventListener(
        'pointermove',
        (e) => {
            targetX = e.clientX;
            targetY = e.clientY;

            if (spotlight && !activePointer) {
                activePointer = true;
                spotlight.classList.add('is-visible');
            }

            const card = e.target?.closest?.('.gpa-spotlight-card');
            if (card) {
                const rect = card.getBoundingClientRect();
                card.style.setProperty('--mx', `${e.clientX - rect.left}px`);
                card.style.setProperty('--my', `${e.clientY - rect.top}px`);
            }

            if (owl && owl.offsetParent !== null) {
                const rect = owl.getBoundingClientRect();
                const cx = rect.left + rect.width / 2;
                const cy = rect.top + rect.height / 2;
                const nx = Math.max(-1, Math.min(1, (e.clientX - cx) / (window.innerWidth * 0.45)));
                const ny = Math.max(-1, Math.min(1, (e.clientY - cy) / (window.innerHeight * 0.45)));

                owl.style.transform = `rotateY(${nx * 8}deg) rotateX(${-ny * 7}deg) translate3d(${nx * 7}px, ${ny * 6}px, 0)`;

                if (owlGlow) {
                    owlGlow.style.transform = `translate3d(${nx * 18}px, ${ny * 14}px, 0)`;
                }

                if (glassStack && window.innerWidth >= 1024) {
                    glassStack.style.transform = `translate3d(${-nx * 11}px, ${-ny * 8}px, 0)`;
                }

                const scaleX = rect.width / 320;
                const scaleY = rect.height / 340;
                const eyes = [
                    { el: pupilL, ex: rect.left + 122 * scaleX, ey: rect.top + 158 * scaleY },
                    { el: pupilR, ex: rect.left + 198 * scaleX, ey: rect.top + 158 * scaleY },
                ];

                eyes.forEach(({ el, ex, ey }) => {
                    if (!el) return;
                    const dx = e.clientX - ex;
                    const dy = e.clientY - ey;
                    const angle = Math.atan2(dy, dx);
                    const dist = Math.min(10, Math.hypot(dx, dy) / 22);
                    el.setAttribute(
                        'transform',
                        `translate(${(Math.cos(angle) * dist).toFixed(2)}, ${(Math.sin(angle) * dist).toFixed(2)})`
                    );
                });
            }
        },
        { passive: true }
    );

    document.addEventListener('pointerleave', () => {
        activePointer = false;
        spotlight?.classList.remove('is-visible');
        if (owl) owl.style.transform = '';
        if (owlGlow) owlGlow.style.transform = '';
        if (glassStack) glassStack.style.transform = '';
        pupilL?.setAttribute('transform', 'translate(0, 0)');
        pupilR?.setAttribute('transform', 'translate(0, 0)');
    });

    document.querySelectorAll('.gpa-magnetic').forEach((btn) => {
        btn.addEventListener('pointermove', (e) => {
            const rect = btn.getBoundingClientRect();
            const dx = e.clientX - (rect.left + rect.width / 2);
            const dy = e.clientY - (rect.top + rect.height / 2);
            btn.style.transform = `translate3d(${(dx * 0.16).toFixed(1)}px, ${(dy * 0.2).toFixed(1)}px, 0)`;
        });
        btn.addEventListener('pointerleave', () => {
            btn.style.transform = '';
        });
    });

    if (spotlight) {
        const tick = () => {
            spotX += (targetX - spotX) * 0.11;
            spotY += (targetY - spotY) * 0.11;
            spotlight.style.transform = `translate3d(${spotX.toFixed(1)}px, ${spotY.toFixed(1)}px, 0)`;
            requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    }
}

function buildSmoothCurvePath(coords) {
    if (coords.length < 2) return '';
    let d = `M ${coords[0].x.toFixed(1)} ${coords[0].y.toFixed(1)}`;
    for (let i = 0; i < coords.length - 1; i++) {
        const p0 = coords[Math.max(0, i - 1)];
        const p1 = coords[i];
        const p2 = coords[i + 1];
        const p3 = coords[Math.min(coords.length - 1, i + 2)];
        const cp1x = p1.x + (p2.x - p0.x) / 6;
        const cp1y = p1.y + (p2.y - p0.y) / 6;
        const cp2x = p2.x - (p3.x - p1.x) / 6;
        const cp2y = p2.y - (p3.y - p1.y) / 6;
        d += ` C ${cp1x.toFixed(1)} ${cp1y.toFixed(1)}, ${cp2x.toFixed(1)} ${cp2y.toFixed(1)}, ${p2.x.toFixed(1)} ${p2.y.toFixed(1)}`;
    }
    return d;
}

window.gpaInitTrendChart = function (container) {
    if (!container) return;
    const raw = container.dataset.series;
    if (!raw) return;

    const seriesMap = JSON.parse(raw);
    const modes = Object.keys(seriesMap);
    let currentMode = modes[0];

    const titleEl = container.querySelector('[data-chart-title]');
    const kpiEl = container.querySelector('[data-chart-kpis]');
    const wrapEl = container.querySelector('[data-chart-wrap]');
    const svg = container.querySelector('[data-chart-svg]');
    const tip = container.querySelector('[data-chart-tooltip]');
    const buttons = container.querySelectorAll('[data-chart-mode]');
    const gradId = container.id || `gpa-chart-${Math.random().toString(36).slice(2, 8)}`;

    function render(mode) {
        currentMode = mode;
        const cfg = seriesMap[mode];
        if (!cfg || !cfg.points || cfg.points.length === 0) return;

        buttons.forEach((b) => {
            const active = b.dataset.chartMode === mode;
            b.classList.toggle('bg-[#9EFF4D]', active);
            b.classList.toggle('text-[#060606]', active);
            b.classList.toggle('font-bold', active);
            b.classList.toggle('text-white/75', !active);
        });

        if (titleEl) titleEl.textContent = cfg.title;

        const vals = cfg.points.map((p) => Number(p.val));
        const peak = Math.max(...vals);
        const avg = vals.reduce((a, b) => a + b, 0) / vals.length;
        const latest = vals[vals.length - 1];
        const totalDelta = latest - vals[0];
        const deltaSign = totalDelta > 0 ? '+' : '';

        if (kpiEl) {
            kpiEl.innerHTML = `
                <div class="flex items-baseline gap-2 rounded-2xl border border-white/10 bg-white/[0.03] px-3.5 py-2">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Terbaru</span>
                    <span class="text-sm font-extrabold tabular-nums text-white">${latest.toFixed(2)}</span>
                </div>
                <div class="flex items-baseline gap-2 rounded-2xl border border-white/10 bg-white/[0.03] px-3.5 py-2">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Tertinggi</span>
                    <span class="text-sm font-extrabold tabular-nums text-white">${peak.toFixed(2)}</span>
                </div>
                <div class="flex items-baseline gap-2 rounded-2xl border border-white/10 bg-white/[0.03] px-3.5 py-2">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Rata-rata</span>
                    <span class="text-sm font-extrabold tabular-nums text-white">${avg.toFixed(2)}</span>
                </div>
                <div class="flex items-baseline gap-2 rounded-2xl border border-[#9EFF4D]/25 bg-[#9EFF4D]/10 px-3.5 py-2">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-300">Perubahan</span>
                    <span class="text-sm font-extrabold tabular-nums text-[#9EFF4D]">${totalDelta >= 0 ? '▲' : '▼'} ${deltaSign}${totalDelta.toFixed(2)}</span>
                </div>
            `;
        }

        const W = Math.max(300, Math.round(wrapEl.clientWidth || 720));
        const H = 256;
        const padL = 44;
        const padR = 24;
        const padT = 36;
        const padB = 34;
        const plotW = W - padL - padR;
        const plotH = H - padT - padB;

        svg.setAttribute('viewBox', `0 0 ${W} ${H}`);

        const coords = cfg.points.map((pt, idx) => {
            const x = cfg.points.length === 1 ? padL + plotW / 2 : padL + (idx / (cfg.points.length - 1)) * plotW;
            const ratio = (Number(pt.val) - cfg.min) / (cfg.max - cfg.min || 1);
            const y = padT + (1 - Math.max(0, Math.min(1, ratio))) * plotH;
            const prev = idx > 0 ? Number(cfg.points[idx - 1].val) : Number(pt.val);
            return { ...pt, val: Number(pt.val), idx, x, y, delta: +(Number(pt.val) - prev).toFixed(2) };
        });

        const linePath = coords.length >= 2 ? buildSmoothCurvePath(coords) : '';
        const areaPath = linePath
            ? `${linePath} L ${coords[coords.length - 1].x.toFixed(1)} ${(padT + plotH).toFixed(1)} L ${coords[0].x.toFixed(1)} ${(padT + plotH).toFixed(1)} Z`
            : '';

        const gridHtml = (cfg.ticks || [])
            .map((t) => {
                const ratio = (t - cfg.min) / (cfg.max - cfg.min || 1);
                const y = padT + (1 - ratio) * plotH;
                const txt = cfg.decimals === 0 ? String(t) : Number(t).toFixed(cfg.decimals ?? 1);
                return `
                    <line x1="${padL}" y1="${y.toFixed(1)}" x2="${W - padR}" y2="${y.toFixed(1)}" stroke="rgba(255,255,255,0.06)" stroke-width="1" />
                    <text x="${padL - 10}" y="${(y + 4).toFixed(1)}" text-anchor="end" fill="#7F897F" font-size="11.5" font-weight="600">${txt}</text>
                `;
            })
            .join('');

        let refHtml = '';
        if (cfg.target) {
            const refRatio = (cfg.target.val - cfg.min) / (cfg.max - cfg.min || 1);
            const refY = padT + (1 - Math.max(0, Math.min(1, refRatio))) * plotH;
            refHtml = `
                <line x1="${padL}" y1="${refY.toFixed(1)}" x2="${W - padR}" y2="${refY.toFixed(1)}" stroke="rgba(94,234,212,0.45)" stroke-dasharray="5 5" stroke-width="1.25" />
                <text x="${W - padR}" y="${(refY - 6).toFixed(1)}" text-anchor="end" fill="#5EEAD4" font-size="10.5" font-weight="700">${cfg.target.label}</text>
            `;
        }

        const last = coords[coords.length - 1];
        const xLabelsHtml = coords
            .map(
                (c, i) => `
                <text data-x-idx="${i}" x="${c.x.toFixed(1)}" y="${H - 8}" text-anchor="middle"
                      fill="${i === coords.length - 1 ? '#9EFF4D' : '#7F897F'}"
                      font-size="11.5" font-weight="${i === coords.length - 1 ? '800' : '600'}">${c.label}</text>
            `
            )
            .join('');

        const dotsHtml = coords
            .map(
                (c, i) => `
                <circle data-dot-idx="${i}" cx="${c.x.toFixed(1)}" cy="${c.y.toFixed(1)}"
                        r="${i === coords.length - 1 ? 6 : 4.5}"
                        fill="${i === coords.length - 1 ? '#9EFF4D' : '#0B0D0B'}"
                        stroke="${i === coords.length - 1 ? '#060606' : '#9EFF4D'}"
                        stroke-width="${i === coords.length - 1 ? 3 : 2.5}"
                        style="pointer-events:none;" />
            `
            )
            .join('');

        svg.innerHTML = `
            <defs>
                <linearGradient id="${gradId}-area" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#9EFF4D" stop-opacity="0.34" />
                    <stop offset="65%" stop-color="#9EFF4D" stop-opacity="0.06" />
                    <stop offset="100%" stop-color="#9EFF4D" stop-opacity="0.0" />
                </linearGradient>
                <linearGradient id="${gradId}-stroke" x1="0" y1="0" x2="1" y2="0">
                    <stop offset="0%" stop-color="#6FE022" />
                    <stop offset="55%" stop-color="#9EFF4D" />
                    <stop offset="100%" stop-color="#D7FF99" />
                </linearGradient>
            </defs>
            ${gridHtml}
            ${refHtml}
            ${areaPath ? `<path class="gpa-chart-area" d="${areaPath}" fill="url(#${gradId}-area)" />` : ''}
            <line data-crosshair x1="${last.x.toFixed(1)}" y1="${padT}" x2="${last.x.toFixed(1)}" y2="${(padT + plotH).toFixed(1)}"
                  stroke="rgba(158,255,77,0.35)" stroke-width="1.5" stroke-dasharray="4 4" />
            ${linePath ? `<path data-main-line d="${linePath}" fill="none" stroke="url(#${gradId}-stroke)" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" style="filter:drop-shadow(0 0 12px rgba(158,255,77,0.55));" />` : ''}
            <circle data-halo cx="${last.x.toFixed(1)}" cy="${last.y.toFixed(1)}" r="15"
                    fill="rgba(158,255,77,0.16)" stroke="rgba(158,255,77,0.35)" stroke-width="1" />
            ${xLabelsHtml}
            ${dotsHtml}
        `;

        const mainLine = svg.querySelector('[data-main-line]');
        if (mainLine && mainLine.getTotalLength && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            const len = mainLine.getTotalLength();
            mainLine.style.strokeDasharray = len;
            mainLine.style.strokeDashoffset = len;
            mainLine.getBoundingClientRect();
            mainLine.style.transition = 'stroke-dashoffset 0.75s cubic-bezier(0.22, 1, 0.36, 1)';
            mainLine.style.strokeDashoffset = '0';
        }

        const crosshair = svg.querySelector('[data-crosshair]');
        const halo = svg.querySelector('[data-halo]');

        function activate(idx) {
            const c = coords[idx];
            crosshair?.setAttribute('x1', c.x.toFixed(1));
            crosshair?.setAttribute('x2', c.x.toFixed(1));
            halo?.setAttribute('cx', c.x.toFixed(1));
            halo?.setAttribute('cy', c.y.toFixed(1));

            svg.querySelectorAll('[data-dot-idx]').forEach((d) => {
                const isAct = Number(d.dataset.dotIdx) === idx;
                d.setAttribute('r', isAct ? '6' : '4.5');
                d.setAttribute('fill', isAct ? '#9EFF4D' : '#0B0D0B');
                d.setAttribute('stroke', isAct ? '#060606' : '#9EFF4D');
                d.setAttribute('stroke-width', isAct ? '3' : '2.5');
            });

            svg.querySelectorAll('[data-x-idx]').forEach((lbl) => {
                const isAct = Number(lbl.dataset.xIdx) === idx;
                lbl.setAttribute('fill', isAct ? '#9EFF4D' : '#7F897F');
                lbl.setAttribute('font-weight', isAct ? '800' : '600');
            });

            if (tip) {
                let deltaCls = 'bg-white/10 text-zinc-300';
                let deltaTxt = 'Awal';
                if (idx > 0) {
                    if (c.delta > 0) {
                        deltaCls = 'bg-[#9EFF4D]/15 text-[#9EFF4D]';
                        deltaTxt = `▲ +${c.delta.toFixed(2)}`;
                    } else if (c.delta < 0) {
                        deltaCls = 'bg-rose-400/15 text-rose-300';
                        deltaTxt = `▼ ${c.delta.toFixed(2)}`;
                    } else {
                        deltaTxt = '0.00';
                    }
                }

                tip.innerHTML = `
                    <div class="flex items-center justify-between gap-3 text-[11px] font-bold text-zinc-400">
                        <span>${c.label} · ${cfg.unit || ''}</span>
                        <span class="text-[#9EFF4D]">● ${c.badge || 'Approved'}</span>
                    </div>
                    <div class="mt-1 flex items-baseline gap-2">
                        <span class="text-xl font-extrabold tabular-nums tracking-tight text-white">${c.val.toFixed(2)}</span>
                        <span class="rounded-full px-2 py-0.5 text-[11px] font-bold tabular-nums ${deltaCls}">${deltaTxt}</span>
                    </div>
                    ${c.sub ? `<div class="mt-1 text-[11px] text-zinc-400">${c.sub}</div>` : ''}
                `;

                const tipW = tip.offsetWidth || 184;
                const tipH = tip.offsetHeight || 82;
                let tx = c.x - tipW / 2;
                tx = Math.max(padL, Math.min(W - padR - tipW, tx));
                let ty = c.y - tipH - 18;
                if (ty < 4) ty = c.y + 20;
                tip.style.transform = `translate3d(${tx.toFixed(1)}px, ${ty.toFixed(1)}px, 0)`;
            }
        }

        activate(coords.length - 1);

        svg.onpointermove = (e) => {
            const rect = svg.getBoundingClientRect();
            const mx = e.clientX - rect.left;
            let closest = 0;
            let minDist = Infinity;
            coords.forEach((c, i) => {
                const dist = Math.abs(mx - c.x);
                if (dist < minDist) {
                    minDist = dist;
                    closest = i;
                }
            });
            activate(closest);
        };
    }

    buttons.forEach((b) => {
        b.addEventListener('click', () => render(b.dataset.chartMode));
    });

    render(currentMode);

    if (typeof ResizeObserver !== 'undefined') {
        const ro = new ResizeObserver(() => render(currentMode));
        ro.observe(wrapEl);
    }
};

document.addEventListener('DOMContentLoaded', () => {
    initGpaMouseTracking();
    document.querySelectorAll('[data-gpa-trend-chart]').forEach((el) => window.gpaInitTrendChart(el));
});

Alpine.start();
