@auth
    <x-app-layout>
        <x-slot name="header">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Leaderboard Prestasi Mahasiswa') }}
            </h2>
        </x-slot>

        <div class="py-8">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                @include('leaderboard.partials.content')
            </div>
        </div>
    </x-app-layout>
@else
    <!DOCTYPE html>
    <html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <meta name="csrf-token" content="{{ csrf_token() }}">

            <title>Leaderboard — {{ config('app.name', 'GPA Rank') }}</title>

            <link rel="preconnect" href="https://fonts.bunny.net">
            <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

            @vite(['resources/css/app.css', 'resources/js/app.js'])
        </head>
        <body class="font-sans antialiased bg-gray-100 text-gray-900">
            <div class="min-h-screen">
                <nav class="bg-white border-b border-gray-100">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <div class="flex justify-between h-16 items-center">
                            <div class="flex items-center space-x-8">
                                <a href="{{ url('/') }}" class="flex items-center gap-2 font-bold text-gray-800">
                                    <x-application-logo class="block h-8 w-auto fill-current text-gray-800" />
                                    <span>GPA Rank</span>
                                </a>
                                <a href="{{ route('leaderboard.index') }}"
                                   class="text-sm font-medium text-indigo-600 border-b-2 border-indigo-600 py-5">
                                    Leaderboard
                                </a>
                            </div>
                            <div class="flex items-center space-x-4">
                                <a href="{{ route('login') }}" class="text-sm text-gray-600 hover:text-gray-900 font-medium">
                                    Masuk
                                </a>
                                @if (Route::has('register'))
                                    <a href="{{ route('register') }}"
                                       class="inline-flex items-center px-3 py-2 bg-indigo-600 text-white text-xs font-semibold uppercase tracking-wider rounded-md hover:bg-indigo-700 transition">
                                        Daftar
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </nav>

                <header class="bg-white shadow">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                            Leaderboard Prestasi Mahasiswa
                        </h2>
                    </div>
                </header>

                <main class="py-8">
                    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                        @include('leaderboard.partials.content')
                    </div>
                </main>
            </div>
        </body>
    </html>
@endauth
