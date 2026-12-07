@extends('layouts.app')
@section('title', 'Beranda — Arena')
@section('content')
<section class="stadium-pattern relative isolate overflow-hidden rounded-[2rem] px-7 py-10 text-white shadow-2xl shadow-blue-950/15 sm:px-10 md:px-14 md:py-14">
    <div class="absolute -right-20 -top-32 -z-10 size-[34rem] rounded-full border border-white/10"></div>
    <div class="absolute -right-8 -top-20 -z-10 size-[28rem] rounded-full border border-white/10"></div>
    <div class="max-w-2xl">
        <p class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-black uppercase tracking-[.2em] text-blue-100">
            <span class="size-2 rounded-full bg-cyan-300"></span> Musim kompetisi {{ now()->format('Y') }}
        </p>
        <h1 class="mt-6 max-w-xl text-5xl font-black leading-[.98] tracking-tight sm:text-6xl md:text-7xl">Semua aksi.<br><span class="text-cyan-300">Satu arena.</span></h1>
        <p class="mt-5 max-w-lg text-base leading-7 text-blue-100 md:text-lg">Ikuti perjalanan klub, skor pertandingan, dan kompetisi futsal maupun sepak bola dalam satu tempat.</p>
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="{{ route('tournaments.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-cyan-300 px-5 py-3 font-black text-arena-950 shadow-lg shadow-cyan-950/20 transition hover:bg-white">Jelajahi turnamen <span aria-hidden="true">→</span></a>
            <a href="{{ route('teams.index') }}" class="inline-flex items-center rounded-xl border border-white/30 bg-white/10 px-5 py-3 font-bold text-white transition hover:bg-white/20">Lihat direktori tim</a>
        </div>
    </div>
    <div class="mt-10 flex flex-wrap gap-x-8 gap-y-3 border-t border-white/20 pt-5 text-sm text-blue-100 md:max-w-xl">
        <span><strong class="text-xl text-white">{{ $tournaments->count() }}</strong> kompetisi pilihan</span>
        <span><strong class="text-xl text-white">{{ $liveMatches->count() }}</strong> laga berlangsung</span>
        <span><strong class="text-xl text-white">{{ $upcomingMatches->count() }}</strong> jadwal terdekat</span>
    </div>
</section>

<section class="mt-10">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div><p class="text-xs font-black uppercase tracking-[.2em] text-arena-600">Ikuti setiap menit</p><h2 class="mt-1 text-2xl font-black tracking-tight sm:text-3xl">Skor & pertandingan</h2></div>
        <a href="{{ route('tournaments.index') }}" class="text-sm font-bold text-arena-700 hover:text-arena-950">Semua kompetisi <span aria-hidden="true">→</span></a>
    </div>
    @if($liveMatches->isEmpty())
        <div class="rounded-2xl border border-blue-100 bg-white p-6 text-slate-500 shadow-sm"><p class="font-bold text-slate-800">Belum ada laga live saat ini.</p><p class="mt-1 text-sm">Jadwal pertandingan berikutnya ada di bawah.</p></div>
    @else
        <div class="grid gap-4 lg:grid-cols-2">
            @foreach($liveMatches as $match)
                <a href="{{ route('tournaments.show', ['tournament' => $match->tournament->slug]) }}" class="group overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg">
                    <div class="flex items-center justify-between bg-arena-950 px-5 py-3 text-xs font-bold uppercase tracking-wider text-blue-100"><span>{{ $match->tournament->name }}</span><span class="inline-flex items-center gap-2 text-cyan-300"><span class="size-2 animate-pulse rounded-full bg-cyan-300"></span> Live</span></div>
                    <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-3 px-5 py-6">
                        <span class="text-right text-base font-black sm:text-lg">{{ $match->homeTeam->name }}</span>
                        <span class="rounded-xl bg-blue-50 px-4 py-2 text-2xl font-black tabular-nums text-arena-950">{{ $match->home_score }} <span class="text-blue-300">:</span> {{ $match->away_score }}</span>
                        <span class="text-base font-black sm:text-lg">{{ $match->awayTeam->name }}</span>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</section>

<section class="mt-12 grid gap-8 lg:grid-cols-[1.4fr_.8fr]">
    <div>
        <div class="mb-5 flex items-end justify-between gap-3">
            <div><p class="text-xs font-black uppercase tracking-[.2em] text-arena-600">Jangan lewatkan</p><h2 class="mt-1 text-2xl font-black tracking-tight sm:text-3xl">Jadwal berikutnya</h2></div>
            <a href="{{ route('tournaments.index') }}" class="text-sm font-bold text-arena-700 hover:text-arena-950">Lihat semua →</a>
        </div>
        <div class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-sm">
            @forelse($upcomingMatches as $match)
                <a href="{{ route('tournaments.show', ['tournament' => $match->tournament->slug]) }}" class="grid gap-3 border-b border-blue-50 px-5 py-4 transition last:border-0 hover:bg-blue-50/60 sm:grid-cols-[1fr_auto] sm:items-center">
                    <div class="flex items-center gap-4">
                        <div class="grid size-12 shrink-0 place-content-center rounded-xl bg-blue-50 text-center text-arena-800"><span class="text-[10px] font-black uppercase">{{ $match->scheduled_at->format('M') }}</span><span class="text-lg font-black leading-none">{{ $match->scheduled_at->format('d') }}</span></div>
                        <div><p class="font-black">{{ $match->homeTeam->name }} <span class="font-medium text-slate-400">vs</span> {{ $match->awayTeam->name }}</p><p class="mt-1 text-xs font-semibold text-slate-500">{{ $match->tournament->name }} · {{ $match->venue ?: 'Lokasi TBD' }}</p></div>
                    </div>
                    <span class="text-sm font-bold text-arena-700 sm:text-right">{{ $match->scheduled_at->format('H:i') }} WIB</span>
                </a>
            @empty
                <p class="p-6 text-slate-500">Belum ada jadwal pertandingan.</p>
            @endforelse
        </div>
    </div>
    <aside class="rounded-2xl bg-arena-950 p-6 text-white shadow-lg shadow-blue-950/10">
        <p class="text-xs font-black uppercase tracking-[.2em] text-cyan-300">Di lapangan</p>
        <h2 class="mt-2 text-2xl font-black">Kompetisi pilihan</h2>
        <div class="mt-5 divide-y divide-white/10">
            @forelse($tournaments as $tournament)
                <a href="{{ route('tournaments.show', ['tournament' => $tournament->slug]) }}" class="block py-4 first:pt-0 last:pb-0">
                    <div class="flex items-center justify-between gap-3"><span class="font-black">{{ $tournament->name }}</span><span class="rounded-full bg-white/10 px-2.5 py-1 text-[10px] font-black uppercase tracking-wide text-cyan-200">{{ $tournament->sport_type === 'futsal' ? 'Futsal' : 'Sepak bola' }}</span></div>
                    <p class="mt-1 text-xs text-blue-200">{{ $tournament->format === 'league' ? 'Format liga' : 'Format gugur' }} · {{ $tournament->status === 'ongoing' ? 'Sedang berlangsung' : 'Akan datang' }}</p>
                </a>
            @empty
                <p class="py-2 text-sm text-blue-200">Belum ada turnamen untuk ditampilkan.</p>
            @endforelse
        </div>
        <a href="{{ route('tournaments.index') }}" class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-cyan-300 hover:text-white">Jelajahi semua turnamen <span aria-hidden="true">→</span></a>
    </aside>
</section>
@endsection
