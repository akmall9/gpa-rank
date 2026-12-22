<x-public-layout title="Leaderboard Prestasi — {{ config('app.name', 'GPA Rank') }}">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="mb-7">
            <span class="text-xs font-bold uppercase tracking-widest text-zinc-400">Peringkat Per Program Studi</span>
            <h1 class="mt-1 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                Leaderboard <span class="gpa-glow-word">Prestasi</span>
            </h1>
            <p class="mt-1.5 text-sm text-zinc-400">
                Peringkat disusun adil per program studi berdasarkan skor komposit terverifikasi admin.
            </p>
        </div>

        @include('leaderboard.partials.content')
    </div>
</x-public-layout>
