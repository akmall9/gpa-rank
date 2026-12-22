<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-xl font-extrabold tracking-tight text-white">Masuk ke Akun</h1>
        <p class="mt-1 text-xs text-zinc-400">Pantau skor komposit, kelola semester, dan cek status verifikasi Anda.</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="mt-1.5 block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="nama@student.ums.ac.id" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="mt-1.5 block w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password"
                            placeholder="••••••••" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="mt-4 flex items-center justify-between gap-2">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-white/20 bg-[#0B0C0B] text-[#9EFF4D] shadow-sm focus:ring-[#9EFF4D]/40" name="remember">
                <span class="ms-2 text-xs font-medium text-zinc-400">{{ __('Ingat saya') }}</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-xs font-semibold text-zinc-400 transition hover:text-[#9EFF4D] focus:outline-none" href="{{ route('password.request') }}">
                    {{ __('Lupa password?') }}
                </a>
            @endif
        </div>

        <div class="mt-6 flex items-center justify-between gap-4">
            @if (Route::has('register'))
                <a class="text-xs font-semibold text-zinc-400 transition hover:text-[#9EFF4D]" href="{{ route('register') }}">
                    Belum punya akun? <span class="underline">Daftar</span>
                </a>
            @endif

            <x-primary-button class="ms-auto">
                {{ __('Masuk') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
