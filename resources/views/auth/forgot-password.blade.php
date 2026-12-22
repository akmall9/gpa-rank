<x-guest-layout>
    <div class="mb-5">
        <h1 class="text-xl font-extrabold tracking-tight text-white">Lupa Password</h1>
        <p class="mt-1.5 text-xs leading-relaxed text-zinc-400">
            Masukkan alamat email yang terdaftar dan kami akan mengirimkan tautan untuk mengatur ulang password Anda.
        </p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="mt-1.5 block w-full" type="email" name="email" :value="old('email')" required autofocus placeholder="nama@student.ums.ac.id" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-6 flex items-center justify-between gap-4">
            <a class="text-xs font-semibold text-zinc-400 transition hover:text-[#9EFF4D]" href="{{ route('login') }}">
                ← Kembali ke Masuk
            </a>

            <x-primary-button>
                {{ __('Kirim Tautan Reset') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
