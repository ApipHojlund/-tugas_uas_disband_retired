@extends('layouts.app')
@section('title', 'Beranda — Arena')
@section('content')
<section class="stadium-pattern flex flex-wrap items-end justify-between gap-6 rounded-3xl px-6 py-7 text-white shadow-xl shadow-blue-950/10 sm:px-8">
    <div>
        <p class="text-xs font-black uppercase tracking-[.2em] text-cyan-200">Arena scoreboard · {{ now()->format('d/m/Y') }}</p>
        <h1 class="mt-2 text-3xl font-black tracking-tight sm:text-4xl">Skor, jadwal, dan hasil</h1>
        <p class="mt-2 max-w-2xl text-sm text-blue-100 sm:text-base">Ikuti pertandingan futsal dan sepak bola dari satu tempat.</p>
    </div>
    <div class="flex flex-wrap gap-3 text-sm">
        <div class="rounded-xl border border-white/15 bg-white/10 px-4 py-3"><strong class="text-xl">{{ $liveMatches->count() }}</strong><span class="ml-2 text-blue-100">Live</span></div>
        <div class="rounded-xl border border-white/15 bg-white/10 px-4 py-3"><strong class="text-xl">{{ $upcomingMatches->count() }}</strong><span class="ml-2 text-blue-100">Jadwal</span></div>
        <div class="rounded-xl border border-white/15 bg-white/10 px-4 py-3"><strong class="text-xl">{{ $tournaments->count() }}</strong><span class="ml-2 text-blue-100">Kompetisi</span></div>
    </div>
</section>

<div class="mt-6 grid gap-6 xl:grid-cols-[210px_minmax(0,1fr)_290px]" data-live-scores-url="{{ route('live-scores') }}">
    <aside class="hidden space-y-5 xl:block">
        <section class="rounded-2xl border border-blue-100 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-black uppercase tracking-wider text-slate-500">Jelajahi</h2>
            <nav class="mt-3 grid gap-1 text-sm font-bold">
                <a href="{{ route('tournaments.index') }}" class="rounded-lg bg-blue-50 px-3 py-2.5 text-arena-800">Semua kompetisi</a>
                <a href="{{ route('teams.index') }}" class="rounded-lg px-3 py-2.5 text-slate-600 transition hover:bg-slate-50 hover:text-arena-800">Direktori tim</a>
                <a href="{{ route('livescore.index') }}" class="rounded-lg px-3 py-2.5 text-slate-600 transition hover:bg-slate-50 hover:text-arena-800">Livescore lengkap</a>
            </nav>
        </section>

        <section class="rounded-2xl border border-blue-100 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-sm font-black uppercase tracking-wider text-slate-500">Kompetisi aktif</h2>
                <a href="{{ route('tournaments.index') }}" class="text-xs font-bold text-arena-700">Semua</a>
            </div>
            <div class="mt-3 divide-y divide-slate-100">
                @forelse($tournaments as $tournament)
                    <a href="{{ route('tournaments.show', ['tournament' => $tournament->slug]) }}" class="block py-3 first:pt-0 last:pb-0">
                        <p class="text-sm font-black leading-snug">{{ $tournament->name }}</p>
                        <p class="mt-1 text-xs capitalize text-slate-500">{{ $tournament->sport_type === 'futsal' ? 'Futsal' : 'Sepak bola' }} · {{ $tournament->status === 'ongoing' ? 'Berlangsung' : 'Akan datang' }}</p>
                    </a>
                @empty
                    <p class="py-2 text-sm text-slate-500">Belum ada kompetisi aktif.</p>
                @endforelse
            </div>
        </section>
    </aside>

    <div class="min-w-0 space-y-7">
        <section>
            <div class="mb-3 flex items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-black uppercase tracking-[.18em] text-red-600">Ikuti langsung</p>
                    <h2 class="mt-1 text-2xl font-black tracking-tight">Sedang berlangsung</h2>
                    <p data-live-status aria-live="polite" class="mt-1 text-xs font-medium text-slate-500">Livescore diperbarui otomatis.</p>
                </div>
                <span class="rounded-full bg-red-50 px-3 py-1 text-xs font-black text-red-700">{{ $liveMatches->count() }} LIVE</span>
            </div>
            @forelse($liveMatches as $match)
                <a href="{{ route('matches.show', $match) }}" data-live-match-id="{{ $match->id }}" class="mb-3 block overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-sm transition hover:border-arena-300 hover:shadow-md">
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-3 sm:px-5">
                        <span class="truncate text-xs font-bold text-slate-500">{{ $match->tournament->name }} · {{ $match->round ?: 'Pertandingan' }}</span>
                        <span class="inline-flex shrink-0 items-center gap-2 text-xs font-black uppercase text-red-600"><span class="size-2 animate-pulse rounded-full bg-red-500"></span><span data-live-minute>{{ $match->events_max_minute ?? 0 }}′ · Live</span></span>
                    </div>
                    <div class="grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-center gap-3 px-4 py-5 sm:px-5">
                        <span class="truncate text-right text-sm font-black sm:text-base">{{ $match->homeTeam->name }}</span>
                        <span class="rounded-xl bg-slate-100 px-4 py-2 text-2xl font-black tabular-nums tracking-wider text-slate-950"><span data-live-home-score>{{ $match->home_score }}</span> <span class="text-slate-400">:</span> <span data-live-away-score>{{ $match->away_score }}</span></span>
                        <span class="truncate text-sm font-black sm:text-base">{{ $match->awayTeam->name }}</span>
                    </div>
                    <div class="px-4 pb-4 text-center text-xs font-semibold capitalize text-slate-500 sm:px-5">{{ str_replace('_', ' ', $match->period ?: 'Pertandingan berjalan') }}</div>
                </a>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-6">
                    <p class="font-bold text-slate-800">Belum ada pertandingan live.</p>
                    <p class="mt-1 text-sm text-slate-500">Cek jadwal pertandingan berikutnya.</p>
                </div>
            @endforelse
        </section>

        <section>
            <div class="mb-3 flex items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-black uppercase tracking-[.18em] text-arena-600">Berikutnya</p>
                    <h2 class="mt-1 text-2xl font-black tracking-tight">Jadwal pertandingan</h2>
                </div>
                <a href="{{ route('tournaments.index') }}" class="text-sm font-bold text-arena-700 hover:text-arena-950">Semua kompetisi <span aria-hidden="true">→</span></a>
            </div>
            <div class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-sm">
                @forelse($upcomingMatches as $match)
                    <a href="{{ route('matches.show', $match) }}" class="grid gap-3 border-b border-slate-100 px-4 py-4 transition last:border-0 hover:bg-blue-50/60 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center sm:px-5">
                        <div class="flex min-w-0 items-center gap-3">
                            <div class="grid size-12 shrink-0 place-content-center rounded-xl bg-blue-50 text-center text-arena-800">
                                <span class="text-[10px] font-black uppercase">{{ $match->scheduled_at->format('M') }}</span>
                                <span class="text-lg font-black leading-none">{{ $match->scheduled_at->format('d') }}</span>
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-black">{{ $match->homeTeam->name }} <span class="font-medium text-slate-400">vs</span> {{ $match->awayTeam->name }}</p>
                                <p class="mt-1 truncate text-xs font-semibold text-slate-500">{{ $match->tournament->name }} · {{ $match->venue ?: 'Lokasi belum ditentukan' }}</p>
                            </div>
                        </div>
                        <span class="text-sm font-bold text-arena-700 sm:text-right">{{ $match->scheduled_at->format('H:i') }} WIB</span>
                    </a>
                @empty
                    <p class="p-5 text-sm text-slate-500">Belum ada jadwal pertandingan.</p>
                @endforelse
            </div>
        </section>

        <section>
            <div class="mb-3 flex items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-black uppercase tracking-[.18em] text-slate-500">Pertandingan selesai</p>
                    <h2 class="mt-1 text-2xl font-black tracking-tight">Hasil terbaru</h2>
                </div>
            </div>
            <div class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-sm">
                @forelse($recentResults as $match)
                    <a href="{{ route('matches.show', $match) }}" class="grid gap-3 border-b border-slate-100 px-4 py-4 transition last:border-0 hover:bg-slate-50 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center sm:px-5">
                        <div class="min-w-0">
                            <p class="truncate text-xs font-bold text-slate-500">{{ $match->tournament->name }} · {{ $match->scheduled_at->format('d/m/Y') }}</p>
                            <p class="mt-1 truncate text-sm font-black">{{ $match->homeTeam->name }} <span class="font-medium text-slate-400">vs</span> {{ $match->awayTeam->name }}</p>
                        </div>
                        <span class="text-lg font-black tabular-nums text-arena-900 sm:text-right">{{ $match->home_score }} - {{ $match->away_score }}</span>
                    </a>
                @empty
                    <p class="p-5 text-sm text-slate-500">Belum ada hasil pertandingan.</p>
                @endforelse
            </div>
        </section>
    </div>

    <aside class="space-y-5">
        <section class="rounded-2xl border border-blue-100 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-black uppercase tracking-[.18em] text-amber-600">Apresiasi</p>
                    <h2 class="mt-1 text-xl font-black">Penghargaan pemain</h2>
                </div>
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-amber-50 text-lg text-amber-700" aria-hidden="true">★</span>
            </div>
            <div class="mt-4 divide-y divide-slate-100">
                @forelse($recentAwards as $award)
                    <a href="{{ route('tournaments.show', ['tournament' => $award->tournament->slug]) }}" class="block py-3 first:pt-0 last:pb-0">
                        <p class="text-xs font-bold text-slate-500">{{ $award->tournament->name }}</p>
                        <p class="mt-1 font-black text-slate-900">{{ $award->name }}</p>
                        <p class="mt-1 text-sm text-slate-600">{{ $award->player->name }} <span class="text-slate-400">·</span> {{ $award->player->team->name }}</p>
                    </a>
                @empty
                    <p class="py-2 text-sm text-slate-500">Penghargaan pemain akan tampil di sini.</p>
                @endforelse
            </div>
        </section>

        <section class="rounded-2xl bg-arena-950 p-5 text-white shadow-lg shadow-blue-950/10">
            <p class="text-xs font-black uppercase tracking-[.18em] text-cyan-300">Temukan keseruan</p>
            <h2 class="mt-1 text-xl font-black">Jelajahi turnamen</h2>
            <p class="mt-2 text-sm leading-6 text-blue-100">Pantau klasemen, pencetak gol, dan perjalanan setiap tim.</p>
            <a href="{{ route('tournaments.index') }}" class="mt-4 inline-flex items-center gap-2 rounded-lg bg-cyan-300 px-4 py-2.5 text-sm font-black text-arena-950 transition hover:bg-white">Lihat semua kompetisi <span aria-hidden="true">→</span></a>
        </section>
    </aside>
</div>
@endsection
