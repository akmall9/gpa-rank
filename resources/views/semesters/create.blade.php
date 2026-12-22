<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-xl font-extrabold tracking-tight text-white">Tambah Semester</h2>
            <a href="{{ route('semesters.index') }}" class="text-xs font-semibold text-zinc-400 transition hover:text-[#9EFF4D]">
                ← Kembali ke Daftar Semester
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-xl px-4 sm:px-6 lg:px-8">
            <div class="gpa-card gpa-spotlight-card p-6 sm:p-8">
                <form action="{{ route('semesters.store') }}" method="POST" class="space-y-6">
                    @csrf

                    <div>
                        <x-input-label for="semester_ke" value="Semester ke-" />
                        <x-text-input
                            id="semester_ke"
                            name="semester_ke"
                            type="number"
                            min="1"
                            max="14"
                            class="mt-1.5 block w-full"
                            :value="old('semester_ke')"
                            required
                            autofocus
                            placeholder="1 – 14"
                        />
                        <p class="mt-1.5 text-xs text-zinc-400">Masukkan angka 1 sampai 14. Setiap nomor semester hanya boleh ditambahkan satu kali.</p>
                        <x-input-error class="mt-2" :messages="$errors->get('semester_ke')" />
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('semesters.index') }}" class="text-xs font-semibold text-zinc-400 hover:text-white">
                            Batal
                        </a>
                        <x-primary-button>Simpan Semester</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
