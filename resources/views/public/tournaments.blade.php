@extends('layouts.app')
@section('title', 'Turnamen — Arena')
@section('content')
<div class="rounded-3xl bg-arena-950 px-7 py-8 text-white sm:px-9"><p class="text-xs font-black uppercase tracking-[.2em] text-cyan-300">Kalender kompetisi</p><h1 class="mt-2 text-3xl font-black sm:text-4xl">Turnamen</h1><p class="mt-2 max-w-xl text-sm text-blue-100">Pilih kompetisi, ikuti jadwal, dan pantau perjalanan setiap tim.</p></div>
<div class="mt-6 grid gap-4 md:grid-cols-3">
    @forelse($tournaments as $tournament)
        <a href="{{ route('tournaments.show', ['tournament' => $tournament->slug]) }}" class="rounded-2xl border border-blue-100 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-arena-300 hover:shadow-lg">
            <div class="flex justify-between"><span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-bold uppercase text-arena-800">{{ $tournament->sport_type }}</span><span class="text-xs font-semibold text-slate-500">{{ $tournament->status }}</span></div>
            <h2 class="mt-4 text-xl font-black">{{ $tournament->name }}</h2>
            <p class="mt-2 text-sm text-slate-500">{{ $tournament->format === 'league' ? 'Liga' : 'Gugur' }} · {{ $tournament->registrations_count }} tim terdaftar</p>
            @if($tournament->status === 'completed' && $tournament->champion)
                <p class="mt-3 rounded-lg bg-cyan-50 px-3 py-2 text-sm font-bold text-arena-800">🏆 Juara: {{ $tournament->champion->name }}</p>
            @endif
            @if($tournament->require_licensed_team)<p class="mt-3 text-xs font-bold text-arena-700">Wajib tim berlisensi</p>@endif
        </a>
    @empty <p class="rounded-xl border border-blue-100 bg-white p-6 text-slate-500">Belum ada turnamen untuk ditampilkan.</p>@endforelse
</div>
<div class="mt-6">{{ $tournaments->links() }}</div>
@endsection
