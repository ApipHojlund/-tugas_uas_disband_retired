@extends('layouts.app')
@section('title', 'Direktori Tim — Arena')
@section('content')
<div class="rounded-3xl bg-arena-950 px-7 py-8 text-white sm:px-9"><p class="text-xs font-black uppercase tracking-[.2em] text-cyan-300">Komunitas</p><h1 class="mt-2 text-3xl font-black sm:text-4xl">Direktori Tim</h1><p class="mt-2 text-sm text-blue-100">Kenali klub dan pemain yang bertanding di Arena.</p></div>
<div class="mt-6 grid gap-4 md:grid-cols-2">
    @forelse($teams as $team)
        <article class="rounded-2xl border border-blue-100 bg-white p-5 shadow-sm">
            <div class="flex items-start justify-between gap-3"><div><p class="text-xs font-bold uppercase text-slate-500">{{ $team->sport_type }}</p><h2 class="text-xl font-black">{{ $team->name }}</h2></div>
                <span class="rounded-full px-3 py-1 text-xs font-bold {{ $team->license_status === 'licensed' ? 'bg-arena-100 text-arena-800' : 'bg-amber-100 text-amber-800' }}">{{ $team->license_status === 'licensed' ? 'Licensed' : 'Unlicensed' }}</span>
            </div>
            <h3 class="mt-5 text-sm font-bold">Pemain ({{ $team->players->count() }})</h3>
            <ul class="mt-2 divide-y divide-slate-100 text-sm">
                @forelse($team->players as $player)
                    <li class="flex justify-between py-2"><span>#{{ $player->jersey_number }} {{ $player->name }}</span><span class="text-slate-500">{{ $player->position }}</span></li>
                @empty <li class="py-2 text-slate-500">Daftar pemain belum tersedia.</li>@endforelse
            </ul>
        </article>
    @empty <p class="rounded-xl border border-blue-100 bg-white p-6 text-slate-500">Belum ada tim.</p>@endforelse
</div>
<div class="mt-6">{{ $teams->links() }}</div>
@endsection
