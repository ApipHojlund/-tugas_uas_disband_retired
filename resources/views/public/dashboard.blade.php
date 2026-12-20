@extends('layouts.app')
@section('title', 'Livescore — Arena')
@section('content')
<div class="mb-8 flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-xs font-black uppercase tracking-[.2em] text-arena-600">Pusat pertandingan</p>
        <h1 class="mt-1 text-4xl font-black tracking-tight text-slate-950">Livescore</h1>
        <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Skor langsung, menit pertandingan, jadwal berikutnya, dan hasil kompetisi terbaru.</p>
    </div>
    <a href="{{ route('tournaments.index') }}" class="rounded-lg border border-blue-200 bg-white px-4 py-2 text-sm font-bold text-arena-800 hover:bg-blue-50">Jelajahi turnamen</a>
</div>

<section class="rounded-3xl bg-arena-950 p-5 text-white sm:p-7" data-live-scores-url="{{ route('live-scores') }}">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div><p class="text-xs font-black uppercase tracking-[.18em] text-cyan-300">Sedang berlangsung</p><h2 class="mt-1 text-2xl font-black">Pertandingan live</h2></div>
        <p data-live-status aria-live="polite" class="text-xs text-blue-200">Livescore diperbarui otomatis.</p>
    </div>
    @forelse($liveMatches as $match)
        <a href="{{ route('matches.show', $match) }}" data-live-match-id="{{ $match->id }}" class="mb-3 block rounded-2xl border border-white/10 bg-white p-4 text-slate-950 transition hover:-translate-y-0.5 hover:shadow-lg last:mb-0 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-bold uppercase tracking-wide text-slate-500">
                <span>{{ $match->tournament->name }} · {{ $match->round ?: 'Pertandingan' }}</span>
                <span class="inline-flex items-center gap-2 text-rose-700"><span class="size-2 animate-pulse rounded-full bg-rose-600"></span><span data-live-minute>{{ $match->events_max_minute ?? 0 }}′ · LIVE</span></span>
            </div>
            <div class="mt-4 grid grid-cols-[1fr_auto_1fr] items-center gap-3">
                <span class="text-right font-black sm:text-lg">{{ $match->homeTeam->name }}</span>
                <span class="rounded-xl bg-blue-50 px-4 py-2 text-2xl font-black tabular-nums text-arena-950"><span data-live-home-score>{{ $match->home_score }}</span> : <span data-live-away-score>{{ $match->away_score }}</span></span>
                <span class="font-black sm:text-lg">{{ $match->awayTeam->name }}</span>
            </div>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach($match->events->sortByDesc('minute')->take(3) as $event)
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-600">{{ $event->minute }}′ · {{ $event->event_type === 'goal' ? '⚽ '.$event->player?->name : str_replace('_', ' ', $event->event_type) }}</span>
                @endforeach
            </div>
        </a>
    @empty
        <p class="rounded-xl bg-white/10 p-4 text-sm text-blue-100">Belum ada pertandingan yang sedang berlangsung.</p>
    @endforelse
</section>

<div class="mt-9 grid gap-8 lg:grid-cols-2">
    <section>
        <div class="mb-4"><p class="text-xs font-black uppercase tracking-[.18em] text-arena-600">Segera dimulai</p><h2 class="mt-1 text-2xl font-black">Jadwal pertandingan</h2></div>
        <div class="overflow-hidden rounded-2xl border border-blue-100 bg-white">
            @forelse($upcomingMatches as $match)
                <a href="{{ route('matches.show', $match) }}" class="grid gap-2 border-b border-blue-50 p-4 last:border-0 hover:bg-blue-50/60 sm:grid-cols-[1fr_auto] sm:items-center">
                    <div><p class="font-bold">{{ $match->homeTeam->name }} <span class="font-normal text-slate-400">vs</span> {{ $match->awayTeam->name }}</p><p class="mt-1 text-xs text-slate-500">{{ $match->tournament->name }} · {{ $match->venue ?: 'Lokasi TBD' }}</p></div>
                    <span class="text-sm font-bold text-arena-700">{{ $match->scheduled_at->format('d M · H:i') }}</span>
                </a>
            @empty
                <p class="p-5 text-sm text-slate-500">Belum ada jadwal mendatang.</p>
            @endforelse
        </div>
    </section>
    <section>
        <div class="mb-4"><p class="text-xs font-black uppercase tracking-[.18em] text-arena-600">Peluit akhir</p><h2 class="mt-1 text-2xl font-black">Hasil terbaru</h2></div>
        <div class="overflow-hidden rounded-2xl border border-blue-100 bg-white">
            @forelse($recentMatches as $match)
                <a href="{{ route('matches.show', $match) }}" class="grid grid-cols-[1fr_auto] items-center gap-3 border-b border-blue-50 p-4 last:border-0 hover:bg-blue-50/60">
                    <div><p class="font-bold">{{ $match->homeTeam->name }} <span class="text-slate-400">vs</span> {{ $match->awayTeam->name }}</p><p class="mt-1 text-xs text-slate-500">{{ $match->tournament->name }}</p></div>
                    <span class="text-xl font-black tabular-nums text-arena-800">{{ $match->home_score }} - {{ $match->away_score }}</span>
                </a>
            @empty
                <p class="p-5 text-sm text-slate-500">Belum ada hasil pertandingan.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
