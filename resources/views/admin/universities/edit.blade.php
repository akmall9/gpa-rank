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
                <form action="{{ route('admin.universities.update', $university) }}" method="POST" class="space-y-5">
                    @csrf
                    @method('PUT')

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
