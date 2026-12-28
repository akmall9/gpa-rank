<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <h2 class="text-xl font-extrabold tracking-tight text-white">Detail Kontribusi</h2>
                <x-status-badge :status="$contribution->status" />
            </div>
            <a href="{{ route('contributions.index') }}" class="text-xs font-semibold text-zinc-400 transition hover:text-[#9EFF4D]">
                ← Kembali ke Daftar
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if ($contribution->status === \App\Models\Contribution::STATUS_REJECTED && $contribution->catatan_verifikator)
                <div class="rounded-2xl border border-rose-500/35 bg-rose-500/10 p-5 text-sm text-rose-200">
                    <div class="text-xs font-bold uppercase tracking-wider text-rose-300">Catatan Verifikator (Perlu Perbaikan)</div>
                    <p class="mt-1.5">{{ $contribution->catatan_verifikator }}</p>
                </div>
            @endif

            <div class="gpa-card gpa-spotlight-card p-6 sm:p-8">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-white/10 pb-5">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-widest text-zinc-400">{{ ucfirst($contribution->kategori) }}</span>
                        <h3 class="mt-1 text-2xl font-extrabold tracking-tight text-white">{{ $contribution->judul }}</h3>
                    </div>
                    <div class="rounded-2xl border border-[#9EFF4D]/30 bg-[#9EFF4D]/10 px-4 py-2 text-right">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-zinc-300">Estimasi Poin</div>
                        <div class="text-2xl font-extrabold tabular-nums text-[#9EFF4D]">+{{ $poin }}</div>
                    </div>
                </div>

                <dl class="mt-6 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                    <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-4">
                        <dt class="text-xs font-semibold text-zinc-400">Tingkat</dt>
                        <dd class="mt-1 font-bold capitalize text-white">{{ $contribution->tingkat }}</dd>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-4">
                        <dt class="text-xs font-semibold text-zinc-400">Dokumen Bukti (Private)</dt>
                        <dd class="mt-1 flex flex-wrap items-center gap-3">
                            <a href="{{ route('contributions.bukti.download', [$contribution, 'inline' => 1]) }}"
                               target="_blank" rel="noopener"
                               class="font-bold text-white underline hover:text-[#9EFF4D]">
                                Lihat di Browser
                            </a>
                            <a href="{{ route('contributions.bukti.download', $contribution) }}"
                               class="font-bold text-[#9EFF4D] underline hover:text-[#B8FF78]">
                                Unduh File Bukti →
                            </a>
                        </dd>
                    </div>
                </dl>

                @if ($isImage)
                    <div class="mt-6 overflow-hidden rounded-2xl border border-white/10 bg-[#0B0C0B] p-3">
                        <p class="mb-2 text-[11px] font-bold uppercase tracking-wider text-zinc-400">Pratinjau Bukti (Private)</p>
                        <img src="{{ route('contributions.bukti.download', [$contribution, 'inline' => 1]) }}"
                             alt="Bukti {{ $contribution->judul }}"
                             class="max-h-96 w-full rounded-xl object-contain">
                    </div>
                @elseif ($isPdf)
                    <div class="mt-6" x-data="{ showPreview: false }">
                        <button type="button" @click="showPreview = !showPreview"
                                class="rounded-full border border-white/15 bg-white/5 px-4 py-1.5 text-xs font-bold text-zinc-200 transition hover:border-[#9EFF4D]/40 hover:text-[#9EFF4D]">
                            <span x-text="showPreview ? 'Tutup Pratinjau PDF' : 'Tampilkan Pratinjau PDF'"></span>
                        </button>
                        <div x-show="showPreview" x-cloak class="mt-3 overflow-hidden rounded-2xl border border-white/10 bg-[#0B0C0B]">
                            <iframe src="{{ route('contributions.bukti.download', [$contribution, 'inline' => 1]) }}"
                                    class="h-96 w-full" title="Pratinjau PDF Bukti"></iframe>
                        </div>
                    </div>
                @endif

                @if ($contribution->catatan_verifikator && $contribution->status === \App\Models\Contribution::STATUS_APPROVED)
                    <div class="mt-5 rounded-2xl border border-[#9EFF4D]/25 bg-[#9EFF4D]/10 p-4 text-xs text-[#D9FF9E]">
                        <span class="font-bold uppercase tracking-wider">Catatan Admin:</span>
                        {{ $contribution->catatan_verifikator }}
                    </div>
                @endif

                <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-white/10 pt-5">
                    <div class="text-xs text-zinc-500">
                        Diperbarui {{ $contribution->updated_at->diffForHumans() }}
                    </div>

                    @if ($canEdit)
                        <div class="flex items-center gap-3">
                            <a href="{{ route('contributions.edit', $contribution) }}"
                               class="inline-flex items-center rounded-full border border-white/15 bg-white/5 px-4 py-2 text-xs font-bold text-white transition hover:border-[#9EFF4D]/40 hover:text-[#9EFF4D]">
                                Edit Kontribusi
                            </a>
                            <form action="{{ route('contributions.destroy', $contribution) }}" method="POST"
                                  onsubmit="return confirm('Yakin ingin menghapus kontribusi ini?');">
                                @csrf
                                @method('DELETE')
                                <x-danger-button>Hapus</x-danger-button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
