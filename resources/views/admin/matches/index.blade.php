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
                <div class="flex flex-wrap items-start justify-between gap-3"><div><p class="text-xs font-bold uppercase text-slate-500">{{ $match->tournament->name }} · {{ $match->round ?: 'Match' }} · {{ $match->scheduled_at->format('d M Y H:i') }}</p><h3 class="mt-1 text-lg font-black">{{ $match->homeTeam->name }} <span class="text-emerald-700">{{ $match->home_score }} - {{ $match->away_score }}</span> {{ $match->awayTeam->name }}</h3><p class="text-xs font-bold uppercase text-slate-500">{{ $match->status }}</p></div>
                    @if($match->status === 'scheduled')<form method="POST" action="{{ route('admin.matches.start', $match) }}">@csrf<button class="rounded-lg border border-emerald-300 px-3 py-2 text-sm font-bold text-emerald-800">Mulai</button></form>
                    @elseif($match->status === 'live')<form method="POST" action="{{ route('admin.matches.finish', $match) }}">@csrf<button class="rounded-lg bg-slate-900 px-3 py-2 text-sm font-bold text-white">Selesaikan</button></form>@endif
                </div>
                @if($match->events->isNotEmpty())<div class="mt-3 space-y-1 border-t border-slate-100 pt-3 text-sm">@foreach($match->events->sortBy('minute') as $event)
                    <div class="flex justify-between"><span>{{ $event->minute }}' · {{ str_replace('_', ' ', $event->event_type) }} · {{ $event->player?->name ?? $event->team->name }}</span><form method="POST" action="{{ route('admin.matches.events.destroy', [$match, $event]) }}">@csrf @method('DELETE')<button class="text-xs font-bold text-red-700">Hapus</button></form></div>
                @endforeach</div>@endif
                @if($match->status === 'live')
                    <form method="POST" action="{{ route('admin.matches.events.store', $match) }}" class="mt-4 grid gap-2 border-t border-slate-100 pt-3 sm:grid-cols-2">@csrf
                        <label class="text-xs font-bold">Tim<select name="team_id" required class="mt-1 w-full rounded-lg border-slate-300 text-sm"><option value="{{ $match->home_team_id }}">{{ $match->homeTeam->name }}</option><option value="{{ $match->away_team_id }}">{{ $match->awayTeam->name }}</option></select></label>
                        <label class="text-xs font-bold">Pemain (opsional)<select name="player_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm"><option value="">Pilih pemain</option>@foreach([$match->homeTeam, $match->awayTeam] as $team)@foreach($team->players as $player)<option value="{{ $player->id }}">#{{ $player->jersey_number }} {{ $player->name }} — {{ $team->name }}</option>@endforeach @endforeach</select></label>
                        <label class="text-xs font-bold">Kejadian<select name="event_type" required class="mt-1 w-full rounded-lg border-slate-300 text-sm"><option value="goal">Gol</option><option value="own_goal">Own Goal</option><option value="yellow_card">Kartu Kuning</option><option value="red_card">Kartu Merah</option></select></label>
                        <label class="text-xs font-bold">Menit<input name="minute" type="number" min="0" max="999" required class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
                        <button class="rounded-lg bg-emerald-700 px-3 py-2 text-sm font-bold text-white sm:col-span-2">Catat Kejadian</button>
                    </form>
                @endif
            </article>
        @empty <p class="rounded-xl bg-white p-5 text-slate-500">Belum ada jadwal pertandingan.</p>@endforelse
    </div><div class="mt-5">{{ $matches->links() }}</div></section>
</div>
@endsection
