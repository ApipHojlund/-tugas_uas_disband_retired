@extends('layouts.app')
@section('title', 'Pencarian — Arena')
@section('content')
<section class="rounded-3xl bg-arena-950 px-7 py-8 text-white sm:px-9">
    <p class="text-xs font-black uppercase tracking-[.2em] text-cyan-300">Jelajahi Arena</p>
    <h1 class="mt-2 text-3xl font-black sm:text-4xl">Cari tim, pemain, dan coach</h1>
    <p class="mt-2 text-sm text-blue-100">Hasil menampilkan tim dan profil publik coach yang cocok dengan nama pencarian.</p>
    <form action="{{ route('search') }}" method="GET" role="search" class="mt-5 flex max-w-2xl gap-2">
        <label class="sr-only" for="results-search">Nama tim, pemain, atau coach</label>
        <input id="results-search" type="search" name="q" value="{{ $query }}" maxlength="100" placeholder="Contoh: Atlas, Rafi, atau Coach Bandung" class="min-w-0 flex-1 rounded-xl border border-white/30 bg-white px-4 py-3 text-slate-900 outline-none placeholder:text-slate-400 focus:ring-4 focus:ring-cyan-300/40">
        <button class="rounded-xl bg-cyan-300 px-5 py-3 font-black text-arena-950 transition hover:bg-white">Cari</button>
    </form>
</section>

@if($query === '')
    <div class="mt-6 rounded-2xl border border-blue-100 bg-white p-6 text-slate-600 shadow-sm">
        <p class="font-bold text-slate-900">Masukkan nama tim, pemain, atau coach untuk mulai mencari.</p>
        <p class="mt-1 text-sm">Pencarian akan mencocokkan sebagian nama.</p>
    </div>
@else
    <p class="mt-6 text-sm text-slate-500">Hasil pencarian untuk <strong class="text-slate-900">“{{ $query }}”</strong></p>
    <div class="mt-4 grid gap-6 lg:grid-cols-3">
        <section class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-sm">
            <div class="flex items-center justify-between bg-blue-50 px-5 py-4">
                <h2 class="font-black text-arena-950">Tim</h2><span class="rounded-full bg-white px-2.5 py-1 text-xs font-bold text-arena-700">{{ $teams->count() }}</span>
            </div>
            <div class="divide-y divide-blue-50 px-5">
                @forelse($teams as $team)
                    <article class="py-4">
                        <h3 class="font-bold text-slate-900">{{ $team->name }}</h3>
                        <div class="mt-1 flex items-center justify-between gap-2 text-xs text-slate-500">
                            <span class="uppercase">{{ $team->sport_type === 'football' ? 'Sepak bola' : 'Futsal' }}</span>
                            <span class="rounded-full px-2 py-1 font-bold {{ $team->license_status === 'licensed' ? 'bg-arena-100 text-arena-800' : 'bg-amber-100 text-amber-800' }}">{{ $team->license_status === 'licensed' ? 'Licensed' : 'Unlicensed' }}</span>
                        </div>
                    </article>
                @empty
                    <p class="py-5 text-sm text-slate-500">Tidak ada tim dengan nama “{{ $query }}”.</p>
                @endforelse
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-sm">
            <div class="flex items-center justify-between bg-blue-50 px-5 py-4">
                <h2 class="font-black text-arena-950">Pemain</h2><span class="rounded-full bg-white px-2.5 py-1 text-xs font-bold text-arena-700">{{ $players->count() }}</span>
            </div>
            <div class="divide-y divide-blue-50 px-5">
                @forelse($players as $player)
                    <article class="py-4">
                        <h3 class="font-bold text-slate-900">#{{ $player->jersey_number }} {{ $player->name }}</h3>
                        <p class="mt-1 text-xs text-slate-500">{{ $player->position }} · {{ $player->team->name }}</p>
                    </article>
                @empty
                    <p class="py-5 text-sm text-slate-500">Tidak ada pemain dengan nama “{{ $query }}”.</p>
                @endforelse
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-sm">
            <div class="flex items-center justify-between bg-blue-50 px-5 py-4">
                <h2 class="font-black text-arena-950">Pengguna / Coach</h2><span class="rounded-full bg-white px-2.5 py-1 text-xs font-bold text-arena-700">{{ $users->count() }}</span>
            </div>
            <div class="divide-y divide-blue-50 px-5">
                @forelse($users as $user)
                    <article class="py-4">
                        <h3 class="font-bold text-slate-900">{{ $user->name }}</h3>
                        <p class="mt-1 text-xs text-slate-500">{{ $user->team?->name ?? 'Coach — belum memiliki tim' }}</p>
                    </article>
                @empty
                    <p class="py-5 text-sm text-slate-500">Tidak ada pengguna dengan nama “{{ $query }}”.</p>
                @endforelse
            </div>
        </section>
    </div>
@endif
@endsection
