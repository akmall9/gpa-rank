<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'GPA Rank') }}</title>

        <!-- Favicon -->
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
        <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
        <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
        <link rel="manifest" href="{{ asset('site.webmanifest') }}">
        <meta name="theme-color" content="#060606">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-[#060606] text-white selection:bg-[#9EFF4D] selection:text-[#060606]">
        <div id="gpa-cursor-spotlight" aria-hidden="true"></div>

        <div class="gpa-canvas relative flex min-h-screen flex-col items-center justify-center px-4 py-10">
            <div class="relative z-10 flex flex-col items-center gap-3">
                <a href="/" class="inline-flex items-center gap-3 group">
                    <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[#9EFF4D] text-[#060606] shadow-lime-sm transition group-hover:scale-105">
                        <x-application-logo class="h-6 w-6" />
                    </span>
                    <span class="text-2xl font-extrabold tracking-tight text-white">GPA Rank</span>
                </a>
                <p class="text-xs font-medium tracking-wide text-zinc-400">
                    Sistem Peringkat Prestasi Mahasiswa Berbasis Skor Komposit
                </p>
            </div>

            <div class="gpa-card gpa-spotlight-card relative z-10 mt-6 w-full max-w-md px-6 py-7 shadow-2xl">
                {{ $slot }}
            </div>

            <div class="relative z-10 mt-6 flex items-center gap-4 text-xs text-zinc-500">
                <a href="/" class="transition hover:text-[#9EFF4D]">← Kembali ke Beranda</a>
                @if (Route::has('leaderboard.index'))
                    <span>·</span>
                    <a href="{{ route('leaderboard.index') }}" class="transition hover:text-[#9EFF4D]">Lihat Leaderboard</a>
                @endif
            </div>
        </div>
    </body>
</html>
