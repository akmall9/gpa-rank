{{--
    Layout publik aman untuk guest maupun pengguna login (mis. halaman Leaderboard).
    Penggunaan:
        <x-public-layout> ... </x-public-layout>
    atau dengan @extends('layouts.public') jika memakai @section('content').
--}}
@props(['title' => config('app.name', 'GPA Rank')])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title }}</title>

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

        <div class="gpa-canvas relative flex min-h-screen flex-col">
            @auth
                @include('layouts.navigation')
            @else
                <header class="relative z-20 mx-auto flex w-full max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-5 sm:px-6 lg:px-8">
                    <a href="/" class="inline-flex items-center gap-2.5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#9EFF4D] text-[#060606] shadow-lime-sm">
                            <x-application-logo class="h-5 w-5" />
                        </span>
                        <span class="text-lg font-extrabold tracking-tight text-white">GPA Rank</span>
                    </a>

                    <nav class="gpa-pill-nav order-3 w-full justify-center overflow-x-auto sm:order-2 sm:w-auto">
                        <x-nav-link href="/" :active="request()->is('/')">
                            Beranda
                        </x-nav-link>

                        @if (Route::has('leaderboard.index'))
                            <x-nav-link :href="route('leaderboard.index')" :active="request()->routeIs('leaderboard.*')">
                                Leaderboard
                            </x-nav-link>
                        @endif

                        <a href="/#cara-kerja" class="inline-flex items-center rounded-full px-4 py-2 text-xs font-semibold text-white/75 transition hover:text-white sm:text-sm">
                            Cara Kerja
                        </a>
                    </nav>

                    <div class="order-2 flex items-center gap-3 sm:order-3">
                        @if (Route::has('login'))
                            <a href="{{ route('login') }}" class="text-sm font-semibold text-white/80 transition hover:text-white">
                                Masuk
                            </a>
                        @endif

                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="rounded-full bg-white px-4 py-2 text-xs font-bold text-[#060606] transition hover:bg-[#9EFF4D] sm:text-sm">
                                Daftar
                            </a>
                        @endif
                    </div>
                </header>
            @endauth

            @isset($header)
                <div class="relative z-10 border-b border-white/10 bg-[#060606]/40 backdrop-blur-md">
                    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </div>
            @endisset

            <main class="relative z-10 flex-1">
                {{ $slot ?? '' }}
                @yield('content')
            </main>

            <footer class="relative z-10 mt-16 border-t border-white/10 py-6 text-center text-xs text-zinc-500">
                <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 px-4 sm:flex-row sm:px-6 lg:px-8">
                    <span>© {{ date('Y') }} <strong class="text-zinc-300">GPA Rank</strong> — Peringkat Prestasi Mahasiswa Berbasis Skor Komposit</span>
                    <span>Akademik 40% · Progres 25% · Konsistensi 15% · Kontribusi 20%</span>
                </div>
            </footer>
        </div>
    </body>
</html>
