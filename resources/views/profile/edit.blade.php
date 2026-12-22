<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-extrabold tracking-tight text-white">{{ __('Profil & Privasi') }}</h2>
            <p class="mt-1 text-xs text-zinc-400">Kelola informasi akun, program studi, angkatan, opsi tampil di leaderboard, serta keamanan password.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="gpa-card gpa-spotlight-card p-6 sm:p-8">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div class="gpa-card gpa-spotlight-card p-6 sm:p-8">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="gpa-card gpa-spotlight-card border-rose-500/20 p-6 sm:p-8">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
