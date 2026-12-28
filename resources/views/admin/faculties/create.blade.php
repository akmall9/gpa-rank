<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-xl font-extrabold tracking-tight text-white">Tambah Fakultas</h2>
            <a href="{{ route('admin.faculties.index') }}" class="text-xs font-semibold text-zinc-400 transition hover:text-[#9EFF4D]">
                ← Kembali
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-xl px-4 sm:px-6 lg:px-8">
            <div class="gpa-card gpa-spotlight-card p-6 sm:p-8">
                <form action="{{ route('admin.faculties.store') }}" method="POST" class="space-y-5">
                    @csrf

                    <div>
                        <x-input-label for="university_id" value="Universitas" />
                        <select id="university_id" name="university_id" required
                                class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] text-white shadow-sm focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                            @foreach ($universities as $uni)
                                <option value="{{ $uni->id }}" @selected((string) old('university_id') === (string) $uni->id)>
                                    {{ $uni->label }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error class="mt-2" :messages="$errors->get('university_id')" />
                    </div>

                    <div>
                        <x-input-label for="nama" value="Nama Fakultas" />
                        <x-text-input id="nama" name="nama" type="text" maxlength="150"
                                      class="mt-1.5 block w-full" :value="old('nama')" required autofocus
                                      placeholder="mis. Fakultas Komunikasi dan Informatika" />
                        <x-input-error class="mt-2" :messages="$errors->get('nama')" />
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('admin.faculties.index') }}" class="text-xs font-semibold text-zinc-400 hover:text-white">
                            Batal
                        </a>
                        <x-primary-button>Simpan Fakultas</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
