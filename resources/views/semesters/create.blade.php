<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Tambah Semester') }}
            </h2>
            <a href="{{ route('semesters.index') }}" class="text-sm text-gray-600 hover:text-gray-900 underline">
                &larr; Kembali ke daftar semester
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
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
                            class="mt-1 block w-full"
                            :value="old('semester_ke')"
                            required
                            autofocus
                        />
                        <p class="mt-1 text-xs text-gray-500">Masukkan angka 1 sampai 14. Setiap nomor semester hanya boleh ditambahkan satu kali.</p>
                        <x-input-error class="mt-2" :messages="$errors->get('semester_ke')" />
                    </div>

                    <div class="flex items-center gap-3">
                        <x-primary-button>Simpan Semester</x-primary-button>
                        <a href="{{ route('semesters.index') }}" class="text-sm text-gray-600 hover:text-gray-900">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
