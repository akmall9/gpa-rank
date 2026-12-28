<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-xl font-extrabold tracking-tight text-white">Edit Program Studi</h2>
            <a href="{{ route('admin.prodis.index') }}" class="text-xs font-semibold text-zinc-400 transition hover:text-[#9EFF4D]">
                ← Kembali
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-xl px-4 sm:px-6 lg:px-8">
            <div class="gpa-card gpa-spotlight-card p-6 sm:p-8">
                <form action="{{ route('admin.prodis.update', $prodi) }}" method="POST" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <x-input-label for="faculty_id" value="Fakultas & Universitas" />
                        <select id="faculty_id" name="faculty_id"
                                class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] text-white shadow-sm focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40"
                                @if (auth()->user()->isCampusAdmin()) required @endif>
                            @if (auth()->user()->isSuperAdmin())
                                <option value="">-- Pilih Fakultas (Opsional) --</option>
                            @endif
                            @foreach ($faculties as $fac)
                                <option value="{{ $fac->id }}" @selected((string) old('faculty_id', $prodi->faculty_id) === (string) $fac->id)>
                                    {{ $fac->university?->singkatan ?? $fac->university?->nama }} — {{ $fac->nama }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error class="mt-2" :messages="$errors->get('faculty_id')" />
                    </div>

                    <div>
                        <x-input-label for="nama" value="Nama Program Studi" />
                        <x-text-input id="nama" name="nama" type="text" maxlength="100"
                                      class="mt-1.5 block w-full" :value="old('nama', $prodi->nama)" required autofocus />
                        <x-input-error class="mt-2" :messages="$errors->get('nama')" />
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('admin.prodis.index') }}" class="text-xs font-semibold text-zinc-400 hover:text-white">
                            Batal
                        </a>
                        <x-primary-button>Perbarui Prodi</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
