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
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-5 py-2">
            <span class="uppercase tracking-[.18em]">Pusat pertandingan sepak bola & futsal</span>
            <span class="hidden text-blue-200 sm:inline">{{ now()->format('d.m.Y') }} <span class="px-1 text-blue-400">/</span> ARENA</span>
        </div>
    </div>
    <header class="sticky top-0 z-30 border-b border-blue-100 bg-white/95 shadow-sm backdrop-blur">
        <nav class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-6 gap-y-3 px-5 py-4">
            <a href="{{ route('home') }}" class="flex items-center gap-3 text-lg font-black tracking-tight text-arena-950">
                <span class="flex size-10 items-center justify-center rounded-xl bg-arena-700 text-white shadow-lg shadow-blue-900/20">
                    <svg viewBox="0 0 24 24" fill="none" class="size-6" aria-hidden="true"><path d="m12 2.8 6.2 3.6v7.2L12 17.2l-6.2-3.6V6.4L12 2.8Z" stroke="currentColor" stroke-width="1.7"/><path d="m5.9 6.5 4.2 2.4v4.8l-4.1 2.4M18.1 6.5l-4.2 2.4v4.8l4.1 2.4M10.1 8.9h3.8M10.1 13.7h3.8M12 17.2v4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                </span>
                <span>ARENA<span class="text-arena-600">.ID</span></span>
            </a>
            <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm font-bold">
                <a href="{{ route('home') }}" class="border-b-2 border-transparent py-2 transition hover:border-arena-500 hover:text-arena-700">Beranda</a>
                <a href="{{ route('tournaments.index') }}" class="border-b-2 border-transparent py-2 transition hover:border-arena-500 hover:text-arena-700">Turnamen</a>
                <a href="{{ route('teams.index') }}" class="border-b-2 border-transparent py-2 transition hover:border-arena-500 hover:text-arena-700">Direktori Tim</a>
                @auth
                    <a href="{{ route('dashboard') }}" class="text-arena-700 hover:text-arena-950">Dashboard</a>
                    <span class="hidden text-slate-500 lg:inline">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button class="rounded-lg bg-arena-950 px-3 py-2 text-white transition hover:bg-arena-800">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="hover:text-arena-700">Masuk</a>
                    <a href="{{ route('register') }}" class="rounded-lg bg-arena-700 px-3 py-2 text-white shadow-md shadow-blue-800/20 transition hover:bg-arena-800">Daftar Coach</a>
                @endauth
            </div>
        </nav>
    </header>
    @auth
        <div class="mx-auto max-w-7xl px-5 pt-4 text-xs font-semibold uppercase tracking-wide text-slate-500">
            {{ match (auth()->user()->role) { 'admin' => 'Panel Admin', 'organizer' => 'Panel Penyelenggara', 'broadcaster' => 'Panel Broadcaster', default => 'Panel Coach' } }}
            <span class="mx-2">/</span>
            @if(auth()->user()->role === 'admin')
                <a class="mr-3 hover:text-arena-700" href="{{ route('admin.dashboard') }}">Ringkasan</a>
                <a class="mr-3 hover:text-arena-700" href="{{ route('admin.licenses.index') }}">Verifikasi Lisensi</a>
                <a class="mr-3 hover:text-arena-700" href="{{ route('admin.tournaments.index') }}">Turnamen</a>
                <a class="hover:text-arena-700" href="{{ route('admin.matches.index') }}">Match Center</a>
            @elseif(auth()->user()->role === 'coach')
                <a class="mr-3 hover:text-arena-700" href="{{ route('coach.dashboard') }}">Tim & Pemain</a>
                <a class="hover:text-arena-700" href="{{ route('tournaments.index') }}">Cari Turnamen</a>
            @else
                <a class="hover:text-arena-700" href="{{ route('tournaments.index') }}">Kompetisi</a>
            @endif
        </div>
    @endauth
    <main class="mx-auto max-w-7xl px-5 py-8">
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
    </main>
    <footer class="mt-12 border-t border-blue-100 bg-arena-950 py-8 text-center text-sm text-blue-100">
        <p class="font-black tracking-widest">ARENA.ID</p>
        <p class="mt-2 text-blue-200">Sistem Manajemen & Pencatatan Turnamen Futsal dan Sepak Bola</p>
    </footer>
</body>
</html>
