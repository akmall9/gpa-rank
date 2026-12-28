<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-xl font-extrabold tracking-tight text-white">Edit Universitas</h2>
            <a href="{{ route('admin.universities.index') }}" class="text-xs font-semibold text-zinc-400 transition hover:text-[#9EFF4D]">
                ← Kembali
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-xl px-4 sm:px-6 lg:px-8">
            <div class="gpa-card gpa-spotlight-card p-6 sm:p-8">
                <form action="{{ route('admin.universities.update', $university) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div class="flex items-center gap-4 rounded-2xl border border-white/10 bg-white/[0.03] p-4">
                        <img src="{{ $university->logo_url }}"
                             alt="Logo {{ $university->nama }}"
                             class="h-14 w-14 shrink-0 rounded-full border border-white/15 bg-[#0B0C0B] object-contain p-1">
                        <div>
                            <div class="text-xs font-bold text-white">Logo Aktif Saat Ini</div>
                            <p class="mt-0.5 text-[11px] text-zinc-400">
                                {{ $university->logo_path ? 'Menggunakan file logo resmi yang diunggah admin.' : 'Menggunakan emblem bawaan otomatis.' }}
                            </p>
                        </div>
                    </div>

                    <div>
                        <x-input-label for="nama" value="Nama Universitas" />
                        <x-text-input id="nama" name="nama" type="text" maxlength="150"
                                      class="mt-1.5 block w-full" :value="old('nama', $university->nama)" required autofocus />
                        <x-input-error class="mt-2" :messages="$errors->get('nama')" />
                    </div>

                    <div>
                        <x-input-label for="singkatan" value="Singkatan (Opsional)" />
                        <x-text-input id="singkatan" name="singkatan" type="text" maxlength="30"
                                      class="mt-1.5 block w-full" :value="old('singkatan', $university->singkatan)" />
                        <x-input-error class="mt-2" :messages="$errors->get('singkatan')" />
                    </div>

                    <div>
                        <x-input-label for="logo" value="Unggah Logo Resmi Baru (Opsional)" />
                        <input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp"
                               class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] px-3.5 py-2.5 text-xs text-zinc-300 file:mr-3 file:rounded-full file:border-0 file:bg-[#9EFF4D] file:px-3.5 file:py-1.5 file:text-xs file:font-extrabold file:text-[#060606] hover:file:bg-[#B8FF78]">
                        <p class="mt-1.5 text-[11px] text-zinc-400">
                            Format PNG (transparan direkomendasikan), JPG, atau WEBP maks 2 MB. Logo ini tampil di Dashboard, Leaderboard, dan hasil ekspor PNG Story.
                        </p>
                        <x-input-error class="mt-2" :messages="$errors->get('logo')" />

                        @if ($university->logo_path)
                            <label class="mt-3 inline-flex items-center gap-2 text-xs font-semibold text-rose-300">
                                <input type="checkbox" name="remove_logo" value="1"
                                       class="rounded border-white/20 bg-[#0B0C0B] text-rose-500 focus:ring-rose-500/40">
                                <span>Hapus logo kustom dan kembali ke emblem bawaan</span>
                            </label>
                        @endif
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('admin.universities.index') }}" class="text-xs font-semibold text-zinc-400 hover:text-white">
                            Batal
                        </a>
                        <x-primary-button>Perbarui Universitas</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
