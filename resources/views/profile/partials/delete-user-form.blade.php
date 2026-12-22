<section class="space-y-5">
    <header>
        <h2 class="text-lg font-extrabold tracking-tight text-rose-400">
            {{ __('Hapus Akun') }}
        </h2>

        <p class="mt-1 text-xs leading-relaxed text-zinc-400">
            {{ __('Setelah akun dihapus, seluruh data semester, nilai mata kuliah, dan kontribusi akan terhapus permanen. Pastikan Anda sudah menyimpan dokumen penting sebelum melanjutkan.') }}
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >{{ __('Hapus Akun') }}</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-extrabold text-white">
                {{ __('Yakin ingin menghapus akun Anda?') }}
            </h2>

            <p class="mt-1.5 text-xs leading-relaxed text-zinc-400">
                {{ __('Seluruh data Anda akan dihapus secara permanen. Masukkan password untuk mengonfirmasi penghapusan akun.') }}
            </p>

            <div class="mt-5">
                <x-input-label for="password" value="{{ __('Password') }}" class="sr-only" />

                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 block w-full sm:w-3/4"
                    placeholder="{{ __('Masukkan password Anda') }}"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')">
                    {{ __('Batal') }}
                </x-secondary-button>

                <x-danger-button>
                    {{ __('Hapus Akun') }}
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
