<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-xl font-extrabold tracking-tight text-white">Daftar Akun Mahasiswa</h1>
        <p class="mt-1 text-xs text-zinc-400">Mulai bangun skor komposit akademik dan kontribusi terverifikasi.</p>
    </div>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Nama Lengkap')" />
            <x-text-input id="name" class="mt-1.5 block w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" placeholder="Nama lengkap Anda" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="mt-1.5 block w-full" type="email" name="email" :value="old('email')" required autocomplete="username" placeholder="nama@student.ums.ac.id" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Program Studi (dikelompokkan per Universitas & Fakultas) -->
        @php
            $groupedProdis = $prodis->groupBy(function ($p) {
                if ($p->faculty && $p->faculty->university) {
                    $uni = $p->faculty->university->singkatan ?: $p->faculty->university->nama;
                    return "{$uni} — {$p->faculty->nama}";
                }
                return $p->faculty ? $p->faculty->nama : 'Program Studi Lainnya';
            });
        @endphp
        <div class="mt-4">
            <x-input-label for="prodi_id" value="Universitas / Fakultas / Program Studi (Opsional)" />
            <select id="prodi_id" name="prodi_id"
                    class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] text-white shadow-sm focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                <option value="">-- Pilih Program Studi --</option>
                @foreach ($groupedProdis as $groupLabel => $groupItems)
                    <optgroup label="{{ $groupLabel }}">
                        @foreach ($groupItems as $prodi)
                            <option value="{{ $prodi->id }}" @selected((string) old('prodi_id') === (string) $prodi->id)>
                                {{ $prodi->nama }}
                            </option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('prodi_id')" class="mt-2" />
        </div>

        <!-- Angkatan -->
        <div class="mt-4">
            <x-input-label for="angkatan" value="Angkatan (Opsional)" />
            <x-text-input id="angkatan" class="mt-1.5 block w-full" type="number" min="2000" max="2100" name="angkatan" :value="old('angkatan')" placeholder="mis. 2024" />
            <x-input-error :messages="$errors->get('angkatan')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="mt-1.5 block w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password"
                            placeholder="Minimal 8 karakter" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Konfirmasi Password')" />

            <x-text-input id="password_confirmation" class="mt-1.5 block w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password"
                            placeholder="Ulangi password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="mt-6 flex items-center justify-between gap-4">
            <a class="text-xs font-semibold text-zinc-400 transition hover:text-[#9EFF4D] focus:outline-none" href="{{ route('login') }}">
                Sudah punya akun? <span class="underline">Masuk</span>
            </a>

            <x-primary-button>
                {{ __('Daftar') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
