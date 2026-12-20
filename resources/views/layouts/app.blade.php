<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Arena — Manajemen Turnamen')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-950 antialiased">
    <div class="bg-arena-950 text-xs font-semibold text-blue-100">
        <div class="mx-auto flex max-w-[1440px] items-center justify-between gap-4 px-4 py-2 sm:px-6 lg:px-8">
            <span class="uppercase tracking-[.16em]">Pusat pertandingan sepak bola & futsal</span>
            <span class="hidden items-center gap-2 text-blue-200 sm:flex">
                <span class="size-2 rounded-full bg-cyan-300"></span>
                {{ now()->format('d.m.Y') }}
                <span class="text-blue-400">/</span>
                ARENA SPORTS
            </span>
        </div>
    </div>

    <header class="sticky top-0 z-30 border-b border-blue-100 bg-white shadow-sm">
        <div class="mx-auto flex max-w-[1440px] items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-3 text-lg font-black tracking-tight text-arena-950">
                <span class="flex size-11 items-center justify-center rounded-xl bg-arena-700 text-white shadow-lg shadow-blue-900/20">
                    <svg viewBox="0 0 24 24" fill="none" class="size-6" aria-hidden="true"><path d="m12 2.8 6.2 3.6v7.2L12 17.2l-6.2-3.6V6.4L12 2.8Z" stroke="currentColor" stroke-width="1.7"/><path d="m5.9 6.5 4.2 2.4v4.8l-4.1 2.4M18.1 6.5l-4.2 2.4v4.8l4.1 2.4M10.1 8.9h3.8M10.1 13.7h3.8M12 17.2v4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                </span>
                <span>ARENA<span class="text-arena-600">.ID</span></span>
            </a>

            <p class="hidden text-xs font-bold uppercase tracking-[.18em] text-slate-400 lg:block">Sepak bola <span class="px-2 text-arena-500">•</span> Futsal <span class="px-2 text-arena-500">•</span> Komunitas</p>

            <div class="flex shrink-0 items-center gap-2">
                @auth
                    <span class="hidden text-right sm:block">
                        <span class="block text-xs font-bold uppercase tracking-wide text-slate-400">{{ auth()->user()->role === 'admin' ? 'Administrator' : (auth()->user()->role === 'broadcaster' ? 'Broadcaster' : (auth()->user()->role === 'coach' ? 'Coach' : 'Regular User')) }}</span>
                        <span class="block max-w-36 truncate text-sm font-bold text-slate-800">{{ auth()->user()->name }}</span>
                    </span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-bold text-slate-700 transition hover:border-arena-300 hover:bg-arena-50 hover:text-arena-800">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="rounded-lg px-3 py-2 text-sm font-bold text-slate-700 transition hover:bg-arena-50 hover:text-arena-800">Masuk</a>
                    <a href="{{ route('register') }}" class="rounded-lg bg-arena-700 px-3 py-2 text-sm font-bold text-white shadow-md shadow-blue-800/20 transition hover:bg-arena-800">Daftar Akun</a>
                @endauth
            </div>
        </div>

        <div class="bg-arena-950">
            <nav aria-label="Navigasi utama" class="mx-auto flex max-w-[1440px] flex-col gap-2 px-4 py-2 sm:px-6 md:flex-row md:items-center md:justify-between lg:px-8">
                <div class="-mx-1 flex min-w-0 items-center gap-1 overflow-x-auto px-1">
                    <a href="{{ route('home') }}" @class(['inline-flex h-12 shrink-0 items-center border-b-[3px] px-3 text-sm font-bold transition', 'border-cyan-300 text-white' => request()->routeIs('home'), 'border-transparent text-blue-100 hover:border-blue-300 hover:text-white' => !request()->routeIs('home')]) @if(request()->routeIs('home')) aria-current="page" @endif>Beranda</a>
                    <a href="{{ route('tournaments.index') }}" @class(['inline-flex h-12 shrink-0 items-center border-b-[3px] px-3 text-sm font-bold transition', 'border-cyan-300 text-white' => request()->routeIs('tournaments.*'), 'border-transparent text-blue-100 hover:border-blue-300 hover:text-white' => !request()->routeIs('tournaments.*')]) @if(request()->routeIs('tournaments.*')) aria-current="page" @endif>Turnamen</a>
                    <a href="{{ route('livescore.index') }}" @class(['inline-flex h-12 shrink-0 items-center border-b-[3px] px-3 text-sm font-bold transition', 'border-cyan-300 text-white' => request()->routeIs('livescore.*', 'matches.show'), 'border-transparent text-blue-100 hover:border-blue-300 hover:text-white' => !request()->routeIs('livescore.*', 'matches.show')]) @if(request()->routeIs('livescore.*', 'matches.show')) aria-current="page" @endif>Livescore</a>
                    <a href="{{ route('teams.index') }}" @class(['inline-flex h-12 shrink-0 items-center border-b-[3px] px-3 text-sm font-bold transition', 'border-cyan-300 text-white' => request()->routeIs('teams.*'), 'border-transparent text-blue-100 hover:border-blue-300 hover:text-white' => !request()->routeIs('teams.*')]) @if(request()->routeIs('teams.*')) aria-current="page" @endif>Direktori Tim</a>
                    @auth
                        @if(auth()->user()->role !== 'user')
                            <a href="{{ route('dashboard') }}" @class(['inline-flex h-12 shrink-0 items-center border-b-[3px] px-3 text-sm font-bold transition', 'border-cyan-300 text-white' => request()->routeIs('dashboard', 'coach.*', 'admin.*', 'broadcaster.*'), 'border-transparent text-blue-100 hover:border-blue-300 hover:text-white' => !request()->routeIs('dashboard', 'coach.*', 'admin.*', 'broadcaster.*')]) @if(request()->routeIs('dashboard', 'coach.*', 'admin.*', 'broadcaster.*')) aria-current="page" @endif>Dashboard</a>
                        @endif
                    @endauth
                </div>

                <form action="{{ route('search') }}" method="GET" role="search" class="flex w-full shrink-0 md:w-64">
                    <label class="sr-only" for="site-search">Cari tim, pemain, atau coach</label>
                    <input id="site-search" type="search" name="q" value="{{ request('q') }}" maxlength="100" placeholder="Cari tim atau pemain" class="min-w-0 flex-1 rounded-l-lg border border-white/15 bg-white/10 px-3 py-2 text-sm font-medium text-white outline-none transition placeholder:font-normal placeholder:text-blue-200 focus:border-cyan-300 focus:bg-white/15 focus:ring-2 focus:ring-cyan-300/30">
                    <button class="rounded-r-lg bg-arena-600 px-3 py-2 text-sm font-bold text-white transition hover:bg-arena-500" aria-label="Cari">
                        <svg viewBox="0 0 24 24" fill="none" class="size-5" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8" stroke="currentColor" stroke-width="2"/><path d="m16 16 4.2 4.2" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    </button>
                </form>
            </nav>
        </div>
    </header>

    @php($isPanelUser = auth()->check() && in_array(auth()->user()->role, ['admin', 'coach', 'broadcaster'], true))
    <main class="mx-auto max-w-[1440px] px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
        <div @class(['grid gap-6 lg:grid-cols-[260px_minmax(0,1fr)] lg:gap-8' => $isPanelUser])>
            @if($isPanelUser)
                <aside class="min-w-0">
                    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:sticky lg:top-36">
                        <div class="hidden border-b border-slate-100 bg-gradient-to-br from-arena-950 to-arena-800 p-5 text-white lg:block">
                            <p class="text-[11px] font-bold uppercase tracking-[.2em] text-blue-200">{{ auth()->user()->role === 'admin' ? 'Arena Control' : (auth()->user()->role === 'broadcaster' ? 'Event Control' : 'Club Control') }}</p>
                            <h2 class="mt-2 text-xl font-black">{{ auth()->user()->role === 'admin' ? 'Panel Admin' : (auth()->user()->role === 'broadcaster' ? 'Panel Broadcaster' : 'Panel Coach') }}</h2>
                            <p class="mt-1 truncate text-sm text-blue-100">{{ auth()->user()->name }}</p>
                        </div>

                        <nav aria-label="{{ auth()->user()->role === 'admin' ? 'Navigasi Panel Admin' : (auth()->user()->role === 'broadcaster' ? 'Navigasi Panel Broadcaster' : 'Navigasi Panel Coach') }}" class="flex gap-1 overflow-x-auto p-2 lg:flex-col lg:p-3">
                            @if(auth()->user()->role === 'admin')
                                <a href="{{ route('admin.dashboard') }}" @class(['flex shrink-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-bold transition lg:w-full', 'bg-arena-700 text-white shadow-sm' => request()->routeIs('admin.dashboard'), 'text-slate-600 hover:bg-arena-50 hover:text-arena-800' => !request()->routeIs('admin.dashboard')]) @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                                    <span class="flex size-8 items-center justify-center rounded-lg bg-white/15 text-[11px] font-black">01</span>Ringkasan
                                </a>
                                <a href="{{ route('admin.licenses.index') }}" @class(['flex shrink-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-bold transition lg:w-full', 'bg-arena-700 text-white shadow-sm' => request()->routeIs('admin.licenses.*'), 'text-slate-600 hover:bg-arena-50 hover:text-arena-800' => !request()->routeIs('admin.licenses.*')]) @if(request()->routeIs('admin.licenses.*')) aria-current="page" @endif>
                                    <span class="flex size-8 items-center justify-center rounded-lg bg-black/5 text-[11px] font-black">02</span>Verifikasi Lisensi
                                </a>
                                <a href="{{ route('admin.tournaments.index') }}" @class(['flex shrink-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-bold transition lg:w-full', 'bg-arena-700 text-white shadow-sm' => request()->routeIs('admin.tournaments.*', 'admin.registrations.*'), 'text-slate-600 hover:bg-arena-50 hover:text-arena-800' => !request()->routeIs('admin.tournaments.*', 'admin.registrations.*')]) @if(request()->routeIs('admin.tournaments.*', 'admin.registrations.*')) aria-current="page" @endif>
                                    <span class="flex size-8 items-center justify-center rounded-lg bg-black/5 text-[11px] font-black">03</span>Turnamen
                                </a>
                                <a href="{{ route('admin.matches.index') }}" @class(['flex shrink-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-bold transition lg:w-full', 'bg-arena-700 text-white shadow-sm' => request()->routeIs('admin.matches.*'), 'text-slate-600 hover:bg-arena-50 hover:text-arena-800' => !request()->routeIs('admin.matches.*')]) @if(request()->routeIs('admin.matches.*')) aria-current="page" @endif>
                                    <span class="flex size-8 items-center justify-center rounded-lg bg-black/5 text-[11px] font-black">04</span>Match Center
                                </a>
                            @elseif(auth()->user()->role === 'broadcaster')
                                <a href="{{ route('broadcaster.dashboard') }}" @class(['flex shrink-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-bold transition lg:w-full', 'bg-arena-700 text-white shadow-sm' => request()->routeIs('broadcaster.dashboard'), 'text-slate-600 hover:bg-arena-50 hover:text-arena-800' => !request()->routeIs('broadcaster.dashboard')]) @if(request()->routeIs('broadcaster.dashboard')) aria-current="page" @endif>
                                    <span class="flex size-8 items-center justify-center rounded-lg bg-white/15 text-[11px] font-black">01</span>Kompetisi Saya
                                </a>
                                <a href="{{ route('broadcaster.tournaments.create') }}" @class(['flex shrink-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-bold transition lg:w-full', 'bg-arena-700 text-white shadow-sm' => request()->routeIs('broadcaster.tournaments.*'), 'text-slate-600 hover:bg-arena-50 hover:text-arena-800' => !request()->routeIs('broadcaster.tournaments.*')]) @if(request()->routeIs('broadcaster.tournaments.*')) aria-current="page" @endif>
                                    <span class="flex size-8 items-center justify-center rounded-lg bg-black/5 text-[11px] font-black">02</span>Ajukan Kompetisi
                                </a>
                                <a href="{{ route('broadcaster.matches.index') }}" @class(['flex shrink-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-bold transition lg:w-full', 'bg-arena-700 text-white shadow-sm' => request()->routeIs('broadcaster.matches.*'), 'text-slate-600 hover:bg-arena-50 hover:text-arena-800' => !request()->routeIs('broadcaster.matches.*')]) @if(request()->routeIs('broadcaster.matches.*')) aria-current="page" @endif>
                                    <span class="flex size-8 items-center justify-center rounded-lg bg-black/5 text-[11px] font-black">03</span>Match Center
                                </a>
                            @else
                                <a href="{{ route('coach.dashboard') }}" @class(['flex shrink-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-bold transition lg:w-full', 'bg-arena-700 text-white shadow-sm' => request()->routeIs('coach.dashboard'), 'text-slate-600 hover:bg-arena-50 hover:text-arena-800' => !request()->routeIs('coach.dashboard')]) @if(request()->routeIs('coach.dashboard')) aria-current="page" @endif>
                                    <span class="flex size-8 items-center justify-center rounded-lg bg-white/15 text-[11px] font-black">01</span>Tim & Lisensi
                                </a>
                                <a href="{{ route('coach.players.create') }}" @class(['flex shrink-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-bold transition lg:w-full', 'bg-arena-700 text-white shadow-sm' => request()->routeIs('coach.players.*'), 'text-slate-600 hover:bg-arena-50 hover:text-arena-800' => !request()->routeIs('coach.players.*')]) @if(request()->routeIs('coach.players.*')) aria-current="page" @endif>
                                    <span class="flex size-8 items-center justify-center rounded-lg bg-black/5 text-[11px] font-black">02</span>Pemain
                                </a>
                                <a href="{{ route('tournaments.index') }}" @class(['flex shrink-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-bold transition lg:w-full', 'bg-arena-700 text-white shadow-sm' => request()->routeIs('tournaments.*'), 'text-slate-600 hover:bg-arena-50 hover:text-arena-800' => !request()->routeIs('tournaments.*')]) @if(request()->routeIs('tournaments.*')) aria-current="page" @endif>
                                    <span class="flex size-8 items-center justify-center rounded-lg bg-black/5 text-[11px] font-black">03</span>Cari Turnamen
                                </a>
                            @endif
                        </nav>

                        <div class="hidden border-t border-slate-100 p-4 lg:block">
                            <p class="text-xs font-bold uppercase tracking-wide text-arena-700">{{ auth()->user()->role === 'admin' ? 'Matchday control' : (auth()->user()->role === 'broadcaster' ? 'Event workspace' : 'Club workspace') }}</p>
                            <p class="mt-1 text-xs leading-5 text-slate-500">{{ auth()->user()->role === 'admin' ? 'Kelola kompetisi, peserta, dan pertandingan dari satu tempat.' : (auth()->user()->role === 'broadcaster' ? 'Ajukan kompetisi, setujui peserta, dan perbarui skor pertandingan Anda.' : 'Kelola profil klub, lisensi, dan pemain dalam satu tempat.') }}</p>
                        </div>
                    </div>
                </aside>
            @endif

            <div class="min-w-0">
                @if(session('status'))
                    <div class="mb-5 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">{{ session('status') }}</div>
                @endif
                @if($errors->any())
                    <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                        <p class="font-bold">Periksa kembali data yang dikirim.</p>
                        <ul class="mt-1 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif
                @yield('content')
            </div>
        </div>
    </main>

    <footer class="mt-12 border-t border-blue-100 bg-arena-950 py-8 text-center text-sm text-blue-100">
        <p class="font-black tracking-widest">ARENA.ID</p>
        <p class="mt-2 text-blue-200">Sistem Manajemen & Pencatatan Turnamen Futsal dan Sepak Bola</p>
    </footer>
</body>
</html>
