<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-extrabold tracking-tight text-white">Edit Kontribusi</h2>
                <p class="mt-1 text-xs text-zinc-400">Jika sebelumnya ditolak, menyimpan perubahan akan mengajukan ulang ke antrean verifikasi admin.</p>
            </div>
            <a href="{{ route('contributions.show', $contribution) }}" class="text-xs font-semibold text-zinc-400 transition hover:text-[#9EFF4D]">
                ← Kembali ke Detail
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-2xl space-y-5 px-4 sm:px-6 lg:px-8">
            @if ($contribution->status === \App\Models\Contribution::STATUS_REJECTED && $contribution->catatan_verifikator)
                <div class="rounded-2xl border border-rose-500/35 bg-rose-500/10 p-4 text-sm text-rose-200">
                    <div class="text-xs font-bold uppercase tracking-wider text-rose-300">Catatan Verifikator</div>
                    <p class="mt-1">{{ $contribution->catatan_verifikator }}</p>
                </div>
            @endif

            <div class="gpa-card gpa-spotlight-card p-6 sm:p-8">
                <form action="{{ route('contributions.update', $contribution) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <x-input-label for="judul" value="Judul Kontribusi" />
                        <x-text-input id="judul" name="judul" type="text" maxlength="150"
                                      class="mt-1.5 block w-full" :value="old('judul', $contribution->judul)" required autofocus />
                        <x-input-error class="mt-2" :messages="$errors->get('judul')" />
                    </div>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <x-input-label for="kategori" value="Kategori" />
                            <select id="kategori" name="kategori" required
                                    class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] text-white shadow-sm focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                                @foreach (\App\Http\Requests\ContributionRequest::VALID_KATEGORI as $kat)
                                    <option value="{{ $kat }}" @selected(old('kategori', $contribution->kategori) === $kat)>
                                        {{ ucfirst($kat) }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('kategori')" />
                        </div>

                        <div>
                            <x-input-label for="tingkat" value="Tingkat" />
                            <select id="tingkat" name="tingkat" required
                                    class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] text-white shadow-sm focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                                @foreach (\App\Http\Requests\ContributionRequest::VALID_TINGKAT as $tkt)
                                    <option value="{{ $tkt }}" @selected(old('tingkat', $contribution->tingkat) === $tkt)>
                                        {{ ucfirst($tkt) }} (+{{ \App\Services\ScoreService::CONTRIBUTION_POINTS[$tkt] ?? 0 }} poin)
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('tingkat')" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="bukti" value="Ganti File Bukti (Opsional — PDF, JPG, JPEG, PNG, maks. 2 MB)" />
                        <input id="bukti" name="bukti" type="file" accept=".pdf,.jpg,.jpeg,.png"
                               class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] text-sm text-zinc-300 file:mr-4 file:rounded-full file:border-0 file:bg-[#9EFF4D] file:px-4 file:py-2 file:text-xs file:font-extrabold file:text-[#060606] hover:file:bg-[#B8FF78]">
                        <p class="mt-2 text-xs text-zinc-400">
                            Biarkan kosong untuk mempertahankan file bukti saat ini.
                            <a href="{{ route('contributions.bukti.download', $contribution) }}" class="text-[#9EFF4D] underline">Unduh bukti saat ini</a>
                        </p>
                        <x-input-error class="mt-2" :messages="$errors->get('bukti')" />
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2">
                        <a href="{{ route('contributions.show', $contribution) }}" class="text-xs font-semibold text-zinc-400 hover:text-white">
                            Batal
                        </a>
                        <x-primary-button>Simpan Perubahan</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
