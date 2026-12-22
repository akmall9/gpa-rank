<nav x-data="{ open: false }" class="relative z-30 border-b border-white/10 bg-[#060606]/75 backdrop-blur-xl">
    <!-- Primary Navigation Menu -->
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 items-center justify-between gap-4">
            <!-- Brand -->
            <div class="flex shrink-0 items-center">
                <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2.5 group">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#9EFF4D] text-[#060606] shadow-lime-sm transition group-hover:scale-105">
                        <x-application-logo class="h-5 w-5" />
                    </span>
                    <span class="text-lg font-extrabold tracking-tight text-white">GPA Rank</span>
                </a>
            </div>

            <!-- Centered Floating Pill Navigation Links -->
            <div class="hidden sm:flex sm:items-center">
                <div class="gpa-pill-nav">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('Dashboard') }}
                    </x-nav-link>

                    @if (Route::has('leaderboard.index'))
                        <x-nav-link :href="route('leaderboard.index')" :active="request()->routeIs('leaderboard.*')">
                            {{ __('Leaderboard') }}
                        </x-nav-link>
                    @endif

                    @if (Auth::user()->role === \App\Models\User::ROLE_MAHASISWA)
                        @if (Route::has('semesters.index'))
                            <x-nav-link :href="route('semesters.index')" :active="request()->routeIs('semesters.*')">
                                {{ __('Semester & Nilai') }}
                            </x-nav-link>
                        @endif

                        @if (Route::has('contributions.index'))
                            <x-nav-link :href="route('contributions.index')" :active="request()->routeIs('contributions.*')">
                                {{ __('Kontribusi') }}
                            </x-nav-link>
                        @endif
                    @endif

                    @if (Auth::user()->role === \App\Models\User::ROLE_ADMIN)
                        @if (Route::has('admin.verifikasi.index'))
                            <x-nav-link :href="route('admin.verifikasi.index')" :active="request()->routeIs('admin.verifikasi.*')">
                                {{ __('Verifikasi') }}
                            </x-nav-link>
                        @endif

                        @if (Route::has('admin.prodis.index'))
                            <x-nav-link :href="route('admin.prodis.index')" :active="request()->routeIs('admin.prodis.*')">
                                {{ __('Prodi') }}
                            </x-nav-link>
                        @endif
                    @endif
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center gap-2.5 rounded-full border border-white/10 bg-white/5 py-1.5 pe-3.5 ps-1.5 text-sm font-semibold text-white transition hover:border-[#9EFF4D]/40 hover:bg-white/10 focus:outline-none">
                            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-[#9EFF4D] text-[11px] font-extrabold text-[#060606]">
                                {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                            </span>
                            <span class="max-w-[140px] truncate">{{ Auth::user()->name }}</span>
                            <span class="rounded-full border border-white/10 bg-white/5 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider {{ Auth::user()->role === \App\Models\User::ROLE_ADMIN ? 'text-[#9EFF4D]' : 'text-zinc-400' }}">
                                {{ Auth::user()->role }}
                            </span>

                            <svg class="h-4 w-4 text-zinc-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profil') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Keluar') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center rounded-xl border border-white/10 bg-white/5 p-2 text-zinc-300 transition hover:border-[#9EFF4D]/40 hover:text-[#9EFF4D] focus:outline-none">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden border-t border-white/10 bg-[#0B0C0B] sm:hidden">
        <div class="space-y-1 px-3 pb-3 pt-2">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>

            @if (Route::has('leaderboard.index'))
                <x-responsive-nav-link :href="route('leaderboard.index')" :active="request()->routeIs('leaderboard.*')">
                    {{ __('Leaderboard') }}
                </x-responsive-nav-link>
            @endif

            @if (Auth::user()->role === \App\Models\User::ROLE_MAHASISWA)
                @if (Route::has('semesters.index'))
                    <x-responsive-nav-link :href="route('semesters.index')" :active="request()->routeIs('semesters.*')">
                        {{ __('Semester & Nilai') }}
                    </x-responsive-nav-link>
                @endif

                @if (Route::has('contributions.index'))
                    <x-responsive-nav-link :href="route('contributions.index')" :active="request()->routeIs('contributions.*')">
                        {{ __('Kontribusi') }}
                    </x-responsive-nav-link>
                @endif
            @endif

            @if (Auth::user()->role === \App\Models\User::ROLE_ADMIN)
                @if (Route::has('admin.verifikasi.index'))
                    <x-responsive-nav-link :href="route('admin.verifikasi.index')" :active="request()->routeIs('admin.verifikasi.*')">
                        {{ __('Verifikasi') }}
                    </x-responsive-nav-link>
                @endif

                @if (Route::has('admin.prodis.index'))
                    <x-responsive-nav-link :href="route('admin.prodis.index')" :active="request()->routeIs('admin.prodis.*')">
                        {{ __('Prodi') }}
                    </x-responsive-nav-link>
                @endif
            @endif
        </div>

        <!-- Responsive Settings Options -->
        <div class="border-t border-white/10 pb-3 pt-4">
            <div class="flex items-center justify-between px-4">
                <div>
                    <div class="text-base font-bold text-white">{{ Auth::user()->name }}</div>
                    <div class="text-xs font-medium text-zinc-400">{{ Auth::user()->email }}</div>
                </div>
                <span class="rounded-full border border-[#9EFF4D]/30 bg-[#9EFF4D]/10 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#9EFF4D]">
                    {{ Auth::user()->role }}
                </span>
            </div>

            <div class="mt-3 space-y-1 px-3">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profil') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Keluar') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
