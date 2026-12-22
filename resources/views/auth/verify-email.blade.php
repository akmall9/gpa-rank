<x-guest-layout>
    <div class="mb-5">
        <h1 class="text-xl font-extrabold tracking-tight text-white">Verifikasi Email</h1>
        <p class="mt-1.5 text-xs leading-relaxed text-zinc-400">
            Terima kasih telah mendaftar! Sebelum melanjutkan, verifikasi alamat email Anda melalui tautan yang baru saja kami kirimkan. Jika belum menerima email, Anda dapat meminta pengiriman ulang di bawah ini.
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 rounded-2xl border border-[#9EFF4D]/30 bg-[#9EFF4D]/10 px-4 py-3 text-xs font-semibold text-[#9EFF4D]">
            Tautan verifikasi baru telah dikirim ke alamat email yang Anda daftarkan.
        </div>
    @endif

    <div class="mt-6 flex items-center justify-between gap-4">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <div>
                <x-primary-button>
                    {{ __('Kirim Ulang Email') }}
                </x-primary-button>
            </div>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="text-xs font-semibold text-zinc-400 underline transition hover:text-[#9EFF4D] focus:outline-none">
                {{ __('Keluar') }}
            </button>
        </form>
    </div>
</x-guest-layout>
