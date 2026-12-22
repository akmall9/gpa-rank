<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __("Update your account's profile information and email address.") }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-gray-800">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-green-600">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div>
            <x-input-label for="prodi_id" value="Program Studi" />
            <select id="prodi_id" name="prodi_id"
                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                <option value="">-- Pilih Program Studi --</option>
                @foreach ($prodis as $prodi)
                    <option value="{{ $prodi->id }}" @selected((string) old('prodi_id', $user->prodi_id) === (string) $prodi->id)>
                        {{ $prodi->nama }}
                    </option>
                @endforeach
            </select>
            <x-input-error class="mt-2" :messages="$errors->get('prodi_id')" />
        </div>

        <div>
            <x-input-label for="angkatan" value="Angkatan" />
            <x-text-input id="angkatan" name="angkatan" type="number" min="2000" max="2100"
                          class="mt-1 block w-full" :value="old('angkatan', $user->angkatan)"
                          placeholder="mis. 2024" />
            <x-input-error class="mt-2" :messages="$errors->get('angkatan')" />
        </div>

        <div class="flex items-start gap-3">
            <input type="hidden" name="tampil_publik" value="0">
            <input id="tampil_publik" name="tampil_publik" type="checkbox" value="1"
                   class="mt-1 rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                   @checked((bool) old('tampil_publik', $user->tampil_publik))>
            <label for="tampil_publik" class="text-sm text-gray-700">
                <span class="font-medium text-gray-900">Tampilkan profil saya di Leaderboard publik</span>
                <span class="block text-xs text-gray-500">Nonaktifkan jika kamu tidak ingin nama dan skormu tampil pada peringkat per prodi.</span>
            </label>
        </div>
        <x-input-error class="mt-2" :messages="$errors->get('tampil_publik')" />

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-gray-600"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
