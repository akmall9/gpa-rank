<section>
    <header>
        <h2 class="text-lg font-extrabold tracking-tight text-white">
            {{ __('Informasi Profil') }}
        </h2>

        <p class="mt-1 text-xs text-zinc-400">
            {{ __('Perbarui nama, email, program studi, angkatan, dan preferensi privasi leaderboard Anda.') }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-5">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" :value="__('Nama Lengkap')" />
            <x-text-input id="name" name="name" type="text" class="mt-1.5 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" name="email" type="email" class="mt-1.5 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="mt-2 text-xs text-zinc-300">
                        {{ __('Alamat email Anda belum terverifikasi.') }}

                        <button form="send-verification" class="font-semibold text-[#9EFF4D] underline hover:text-[#B8FF78] focus:outline-none">
                            {{ __('Kirim ulang email verifikasi.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 text-xs font-semibold text-[#9EFF4D]">
                            {{ __('Tautan verifikasi baru telah dikirim ke email Anda.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        @php
            $groupedProdis = $prodis->groupBy(function ($p) {
                if ($p->faculty && $p->faculty->university) {
                    $uni = $p->faculty->university->singkatan ?: $p->faculty->university->nama;
                    return "{$uni} — {$p->faculty->nama}";
                }
                return $p->faculty ? $p->faculty->nama : 'Program Studi Lainnya';
            });
        @endphp
        <div>
            <x-input-label for="prodi_id" value="Universitas / Fakultas / Program Studi" />
            <select id="prodi_id" name="prodi_id"
                    class="mt-1.5 block w-full rounded-2xl border border-white/15 bg-[#0B0C0B] text-white shadow-sm focus:border-[#9EFF4D] focus:ring-[#9EFF4D]/40">
                <option value="">-- Pilih Program Studi --</option>
                @foreach ($groupedProdis as $groupLabel => $groupItems)
                    <optgroup label="{{ $groupLabel }}">
                        @foreach ($groupItems as $prodi)
                            <option value="{{ $prodi->id }}" @selected((string) old('prodi_id', $user->prodi_id) === (string) $prodi->id)>
                                {{ $prodi->nama }}
                            </option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
            <x-input-error class="mt-2" :messages="$errors->get('prodi_id')" />
        </div>

        <div>
            <x-input-label for="angkatan" value="Angkatan" />
            <x-text-input id="angkatan" name="angkatan" type="number" min="2000" max="2100"
                          class="mt-1.5 block w-full" :value="old('angkatan', $user->angkatan)"
                          placeholder="mis. 2024" />
            <x-input-error class="mt-2" :messages="$errors->get('angkatan')" />
        </div>

        <div class="flex items-start gap-3 rounded-2xl border border-white/10 bg-white/[0.03] p-4">
            <input type="hidden" name="tampil_publik" value="0">
            <input id="tampil_publik" name="tampil_publik" type="checkbox" value="1"
                   class="mt-0.5 rounded border-white/20 bg-[#0B0C0B] text-[#9EFF4D] shadow-sm focus:ring-[#9EFF4D]/40"
                   @checked((bool) old('tampil_publik', $user->tampil_publik))>
            <label for="tampil_publik" class="text-xs text-zinc-300">
                <span class="font-bold text-white">Tampilkan profil saya di Leaderboard publik</span>
                <span class="mt-0.5 block text-zinc-400">Nonaktifkan jika kamu tidak ingin nama dan skormu tampil pada peringkat per prodi.</span>
            </label>
        </div>
        <x-input-error class="mt-2" :messages="$errors->get('tampil_publik')" />

        @if ($user->role === \App\Models\User::ROLE_MAHASISWA)
            @if ($user->tampil_publik && $user->prodi_id)
                <div class="rounded-2xl border border-[#9EFF4D]/30 bg-[#9EFF4D]/10 px-4 py-3 text-xs text-[#D9FF9E]">
                    ✓ Status Leaderboard: <strong>Tampil Publik</strong> pada <strong>{{ $user->prodi?->full_label }}</strong>.
                </div>
            @elseif ($user->tampil_publik && ! $user->prodi_id)
                <div class="rounded-2xl border border-amber-400/35 bg-amber-400/10 px-4 py-3 text-xs text-amber-200">
                    ⚠ Mode publik aktif, tetapi <strong>Program Studi belum dipilih</strong>. Pilih program studi agar muncul di Leaderboard.
                </div>
            @else
                <div class="rounded-2xl border border-white/15 bg-white/[0.03] px-4 py-3 text-xs text-zinc-400">
                    🔒 Status Leaderboard: <strong>Mode Privat</strong> (nama dan skormu disembunyikan dari publik).
                </div>
            @endif
        @endif

        <div class="flex items-center gap-4 pt-1">
            <x-primary-button>{{ __('Simpan') }}</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-xs font-bold text-[#9EFF4D]"
                >{{ __('Tersimpan.') }}</p>
            @endif
        </div>
    </form>
</section>
