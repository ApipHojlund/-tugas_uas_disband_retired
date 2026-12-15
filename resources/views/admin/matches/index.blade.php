@extends('layouts.app')
@section('title', 'Match Center — Arena')
@section('content')
<p class="text-sm font-bold uppercase tracking-wider text-emerald-700">Operasional</p><h1 class="text-3xl font-black">Match Center</h1>
<div class="mt-6 grid gap-5 lg:grid-cols-[.8fr_1.2fr]">
    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="text-xl font-black">Buat jadwal pertandingan</h2>
        <form method="POST" action="{{ route('admin.matches.store') }}" class="mt-4 space-y-3">@csrf
            <label class="block text-sm font-semibold">Turnamen<select name="tournament_id" required class="mt-1 w-full rounded-lg border-slate-300">@foreach($tournaments as $tournament)<option value="{{ $tournament->id }}">{{ $tournament->name }}</option>@endforeach</select></label>
            <label class="block text-sm font-semibold">Tim kandang<select name="home_team_id" required class="mt-1 w-full rounded-lg border-slate-300">@foreach($teams as $team)<option value="{{ $team->id }}">{{ $team->name }} ({{ $team->sport_type }})</option>@endforeach</select></label>
            <label class="block text-sm font-semibold">Tim tandang<select name="away_team_id" required class="mt-1 w-full rounded-lg border-slate-300">@foreach($teams as $team)<option value="{{ $team->id }}">{{ $team->name }} ({{ $team->sport_type }})</option>@endforeach</select></label>
            <label class="block text-sm font-semibold">Babak<input name="round" placeholder="Contoh: Semifinal / Pekan 1" class="mt-1 w-full rounded-lg border-slate-300"></label>
            <label class="block text-sm font-semibold">Waktu pertandingan<input name="scheduled_at" type="datetime-local" required class="mt-1 w-full rounded-lg border-slate-300"></label>
            <label class="block text-sm font-semibold">Lokasi<input name="venue" class="mt-1 w-full rounded-lg border-slate-300"></label>
            <button class="rounded-lg bg-emerald-700 px-4 py-2.5 font-bold text-white">Simpan Jadwal</button>
        </form>
    </section>
    <section><h2 class="mb-3 text-xl font-black">Pertandingan & input kejadian</h2><div class="space-y-4">
        @forelse($matches as $match)
            <article class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex flex-wrap items-start justify-between gap-3"><div><p class="text-xs font-bold uppercase text-slate-500">{{ $match->tournament->name }} · {{ $match->round ?: 'Match' }} · {{ $match->scheduled_at->format('d M Y H:i') }}</p><h3 class="mt-1 text-lg font-black">{{ $match->homeTeam->name }} <span class="text-emerald-700">{{ $match->home_score }} - {{ $match->away_score }}</span> {{ $match->awayTeam->name }}</h3><p class="text-xs font-bold uppercase text-slate-500">{{ $match->status }} @if($match->period) · {{ str_replace('_', ' ', $match->period) }} @endif</p></div>
                    <a href="{{ route('matches.show', $match) }}" class="rounded-lg border border-emerald-300 px-3 py-2 text-sm font-bold text-emerald-800">Detail / kontrol</a>
                </div>
                @if($match->events->isNotEmpty())<div class="mt-3 space-y-1 border-t border-slate-100 pt-3 text-sm">@foreach($match->events->sortBy('minute') as $event)
                    <div>{{ $event->minute }}' · {{ str_replace('_', ' ', $event->event_type) }} · {{ $event->player?->name ?? $event->team?->name ?? 'Pertandingan' }} @if($event->relatedPlayer) ({{ $event->relatedPlayer->name }}) @endif</div>
                @endforeach</div>@endif
            </article>
        @empty <p class="rounded-xl bg-white p-5 text-slate-500">Belum ada jadwal pertandingan.</p>@endforelse
    </div><div class="mt-5">{{ $matches->links() }}</div></section>
</div>
@endsection
