<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-extrabold tracking-tight text-white">Tambah Kontribusi</h2>
                <p class="mt-1 text-xs text-zinc-400">Unggah bukti sertifikat/SK/publikasi (PDF, JPG, PNG, maks. 2 MB) ke storage private.</p>
            </div>
            <a href="{{ route('contributions.index') }}" class="text-xs font-semibold text-zinc-400 transition hover:text-[#9EFF4D]">
                ← Kembali
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
            <div class="gpa-card gpa-spotlight-card p-6 sm:p-8">
                <form action="{{ route('contributions.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                    @csrf

                    <div>
                        <x-input-label for="judul" value="Judul Kontribusi" />
                        <x-text-input id="judul" name="judul" type="text" maxlength="150"
                                      class="mt-1.5 block w-full" :value="old('judul')" required autofocus
                                      placeholder="mis. Juara 2 Gemastik XVI Bidang Keamanan Siber" />
                        <x-input-error class="mt-2" :messages="$errors->get('judul')" />
                    </div>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <x-input-label for="kategori" value="Kategori" />
                            <select id="kategori" name="kategori" required
                                    class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] text-white shadow-sm focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                                @foreach (\App\Http\Requests\ContributionRequest::VALID_KATEGORI as $kat)
                                    <option value="{{ $kat }}" @selected(old('kategori') === $kat)>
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
                                    <option value="{{ $tkt }}" @selected(old('tingkat') === $tkt)>
                                        {{ ucfirst($tkt) }} (+{{ \App\Services\ScoreService::CONTRIBUTION_POINTS[$tkt] ?? 0 }} poin)
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('tingkat')" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="bukti" value="File Bukti (PDF, JPG, JPEG, PNG — maks. 2 MB)" />
                        <input id="bukti" name="bukti" type="file" accept=".pdf,.jpg,.jpeg,.png" required
                               class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] text-sm text-zinc-300 file:mr-4 file:rounded-full file:border-0 file:bg-[#9EFF4D] file:px-4 file:py-2 file:text-xs file:font-extrabold file:text-[#060606] hover:file:bg-[#B8FF78]">
                        <x-input-error class="mt-2" :messages="$errors->get('bukti')" />
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2">
                        <a href="{{ route('contributions.index') }}" class="text-xs font-semibold text-zinc-400 hover:text-white">
                            Batal
                        </a>
                        <x-primary-button>Simpan & Ajukan Verifikasi</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
