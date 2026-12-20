@extends('layouts.app')
@section('title', $match->homeTeam->name.' vs '.$match->awayTeam->name.' — Arena')
@section('content')
@php($matchRoutePrefix = auth()->check() && auth()->user()->role === 'broadcaster' ? 'broadcaster' : 'admin')
<div class="space-y-6" data-live-match-page data-live-url="{{ route('matches.live-data', $match) }}">
    <header class="rounded-3xl bg-linear-to-br from-arena-950 via-arena-800 to-arena-700 p-6 text-white shadow-xl md:p-9">
        <a href="{{ route('tournaments.show', $match->tournament) }}" class="text-sm font-bold text-cyan-200 hover:text-white">← {{ $match->tournament->name }}</a>
        <div class="mt-5 flex flex-wrap items-center justify-between gap-5">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-blue-200">{{ $match->round ?: 'Pertandingan' }} · {{ $match->scheduled_at->format('d M Y, H:i') }} · {{ $match->venue ?: 'Lokasi TBD' }}</p>
                <h1 class="mt-2 text-2xl font-black md:text-4xl">{{ $match->homeTeam->name }} <span class="text-cyan-300">vs</span> {{ $match->awayTeam->name }}</h1>
                <p class="mt-2 text-sm font-bold uppercase tracking-wide text-cyan-200" data-field="status">{{ $match->status }} @if($match->period) · {{ str_replace('_', ' ', $match->period) }} @endif</p>
            </div>
            <div class="rounded-2xl bg-white/10 px-6 py-4 text-4xl font-black tabular-nums" aria-label="Skor pertandingan">
                <span data-field="home-score">{{ $match->home_score }}</span>
                <span class="px-2 text-cyan-300">:</span>
                <span data-field="away-score">{{ $match->away_score }}</span>
            </div>
        </div>
    </header>

    <section class="grid gap-6 lg:grid-cols-[1fr_.8fr]">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 md:p-7">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-xl font-black">Timeline pertandingan</h2>
                @if($match->status === 'live')
                    <span class="inline-flex items-center gap-2 rounded-full bg-red-50 px-3 py-1 text-xs font-black uppercase text-red-700"><span class="size-2 animate-pulse rounded-full bg-red-500"></span> Live</span>
                @endif
            </div>
            <ol class="mt-4 space-y-3" data-live-events>
                @forelse($match->events->sortBy(['minute', 'id']) as $event)
                    <li data-event-id="{{ $event->id }}" class="flex items-start gap-3 border-b border-slate-100 pb-3 last:border-0">
                        <span class="min-w-10 rounded-lg bg-blue-50 px-2 py-1 text-center text-xs font-black text-arena-800">{{ $event->minute }}'</span>
                        <span class="flex-1 text-sm">
                            <strong>{{ match ($event->event_type) { 'goal' => 'Gol', 'own_goal' => 'Gol bunuh diri', 'yellow_card' => 'Kartu kuning', 'red_card' => 'Kartu merah', 'substitution' => 'Pergantian', 'match_status' => 'Status pertandingan', default => $event->event_type } }}</strong>
                            @if($event->event_type === 'substitution')
                                <span class="text-slate-500">· {{ $event->player?->name }} keluar · {{ $event->relatedPlayer?->name }} masuk</span>
                            @else
                                @if($event->player) · {{ $event->player->name }}@endif
                                @if($event->relatedPlayer) <span class="text-slate-500">(assist: {{ $event->relatedPlayer->name }})</span>@endif
                            @endif
                            @if($event->event_type === 'match_status') · {{ str_replace('_', ' ', $event->metadata['period'] ?? '') }}@endif
                        </span>
                        @can('control', $match)
                            @if($event->event_type !== 'match_status')
                                <form method="POST" action="{{ route($matchRoutePrefix.'.matches.events.destroy', [$match, $event]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-xs font-bold text-red-700 hover:text-red-900" aria-label="Hapus kejadian menit {{ $event->minute }}">Hapus</button>
                                </form>
                            @endif
                        @endcan
                    </li>
                @empty
                    <li class="text-sm text-slate-500">Belum ada kejadian pertandingan.</li>
                @endforelse
            </ol>
        </article>

        @if($match->lineups->isNotEmpty())
            <article class="rounded-2xl border border-slate-200 bg-white p-5 md:p-7">
                <h2 class="text-xl font-black">Starting lineup & cadangan</h2>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    @foreach([$match->homeTeam, $match->awayTeam] as $team)
                        @php($teamLineups = $match->lineups->where('team_id', $team->id)->sortBy(fn ($lineup) => $lineup->player->jersey_number))
                        <section>
                            <h3 class="font-bold text-slate-800">{{ $team->name }}</h3>
                            @forelse($teamLineups as $lineup)
                                <p class="mt-2 flex items-center justify-between gap-3 text-sm text-slate-600">
                                    <span>#{{ $lineup->player->jersey_number }} {{ $lineup->player->name }}</span>
                                    <span class="text-xs font-semibold {{ $lineup->is_on_pitch ? 'text-emerald-700' : 'text-slate-400' }}">{{ $lineup->is_on_pitch ? 'Di lapangan' : ($lineup->is_starting ? 'Keluar' : 'Cadangan') }}</span>
                                </p>
                            @empty
                                <p class="mt-2 text-sm text-slate-500">Susunan pemain belum dikirim.</p>
                            @endforelse
                        </section>
                    @endforeach
                </div>
            </article>
        @endif

        @can('control', $match)
            <form data-event-delete-template hidden method="POST" action="{{ route($matchRoutePrefix.'.matches.events.destroy', [$match, 'EVENT_ID']) }}">
                @csrf
                @method('DELETE')
                <button class="text-xs font-bold text-red-700 hover:text-red-900">Hapus</button>
            </form>
            <aside class="space-y-5">
                @if($match->status === 'scheduled')
                    <section class="rounded-2xl border border-slate-200 bg-white p-5">
                        <h2 class="text-xl font-black">Susunan pemain</h2>
                        <p class="mt-1 text-sm text-slate-500">Pilih pemain inti; pemain lain dalam roster akan otomatis menjadi cadangan.</p>
                        <form method="POST" action="{{ route($matchRoutePrefix.'.matches.lineups.store', $match) }}" class="mt-4 space-y-5">
                            @csrf
                            @foreach([$match->homeTeam, $match->awayTeam] as $team)
                                <fieldset>
                                    <legend class="mb-2 font-bold">{{ $team->name }} · {{ $match->tournament->sport_type === 'futsal' ? 'maks. 5 inti' : 'maks. 11 inti' }}</legend>
                                    <div class="grid gap-2 sm:grid-cols-2">
                                        @foreach($team->players as $player)
                                            @php($lineup = $match->lineups->firstWhere('player_id', $player->id))
                                            @php($startingPlayerIds = old('starting_players.'.$team->id, $match->lineups->where('team_id', $team->id)->where('is_starting', true)->pluck('player_id')->all()))
                                            <label class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm">
                                                <input type="checkbox" name="starting_players[{{ $team->id }}][]" value="{{ $player->id }}" @checked(in_array($player->id, $startingPlayerIds))>
                                                <span>#{{ $player->jersey_number }} {{ $player->name }}@if($lineup && !$lineup->is_starting)<small class="ml-1 text-slate-400">Cadangan</small>@endif</span>
                                            </label>
                                        @endforeach
                                    </div>
                                    @if($team->players->isEmpty())<p class="text-sm text-amber-700">Tim ini belum memiliki pemain.</p>@endif
                                </fieldset>
                            @endforeach
                            <button class="rounded-lg bg-arena-700 px-4 py-2.5 font-bold text-white">Simpan susunan pemain</button>
                        </form>
                    </section>
                    @if($match->lineups->isNotEmpty())
                        <form method="POST" action="{{ route($matchRoutePrefix.'.matches.start', $match) }}" class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5">
                            @csrf
                            <h2 class="font-black">Siap memulai?</h2>
                            <p class="mt-1 text-sm text-emerald-900">Susunan pemain sudah disimpan untuk kedua tim.</p>
                            <button class="mt-3 rounded-lg bg-emerald-700 px-4 py-2.5 font-bold text-white">Kick-off · Babak 1</button>
                        </form>
                    @endif
                @elseif($match->status === 'live')
                    <section class="rounded-2xl border border-slate-200 bg-white p-5">
                        <div class="flex items-center justify-between gap-3">
                            <div><h2 class="text-xl font-black">Live Match Control</h2><p class="text-sm text-slate-500">Aksi tercatat bersama skor secara atomik.</p></div>
                            <button type="button" data-open-event-dialog class="grid size-12 place-items-center rounded-full bg-arena-700 text-2xl font-black text-white shadow-lg" aria-label="Catat event pertandingan">+</button>
                        </div>
                        <form method="POST" action="{{ route($matchRoutePrefix.'.matches.period', $match) }}" class="mt-4 flex flex-wrap items-end gap-2 border-t border-slate-100 pt-4">
                            @csrf
                            <label class="text-xs font-bold">Menit<input name="minute" type="number" min="0" max="999" value="{{ old('minute', 45) }}" required class="mt-1 block w-20 rounded-lg border-slate-300 text-sm"></label>
                            @if($match->period === 'first_half')
                                <button name="period" value="half_time" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-bold">Half-Time</button>
                            @endif
                            @if($match->period === 'half_time')
                                <button name="period" value="second_half" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-bold">Babak 2</button>
                            @endif
                            @if(in_array($match->period, ['first_half', 'half_time', 'second_half'], true))
                                <button name="period" value="full_time" class="rounded-lg bg-slate-900 px-3 py-2 text-sm font-bold text-white">Full-Time</button>
                            @endif
                        </form>
                    </section>

                    <dialog data-event-dialog class="w-[min(94vw,36rem)] rounded-2xl p-0 shadow-2xl backdrop:bg-slate-950/60">
                        <form method="POST" action="{{ route($matchRoutePrefix.'.matches.events.store', $match) }}" class="space-y-4 p-5 md:p-6">
                            @csrf
                            <div class="flex items-center justify-between"><h2 class="text-xl font-black">Catat kejadian</h2><button type="button" data-close-event-dialog class="rounded-lg px-3 py-1 text-xl" aria-label="Tutup">×</button></div>
                            <label class="block text-sm font-bold">Jenis kejadian
                                <select name="event_type" data-event-type required class="mt-1 w-full rounded-lg border-slate-300">
                                    <option value="goal">Gol</option><option value="yellow_card">Kartu kuning</option><option value="red_card">Kartu merah</option><option value="substitution">Pergantian pemain</option>
                                </select>
                            </label>
                            <label class="block text-sm font-bold">Tim
                                <select name="team_id" data-event-team required class="mt-1 w-full rounded-lg border-slate-300">
                                    <option value="{{ $match->home_team_id }}">{{ $match->homeTeam->name }}</option><option value="{{ $match->away_team_id }}">{{ $match->awayTeam->name }}</option>
                                </select>
                            </label>
                            <label class="block text-sm font-bold">Pemain
                                <select name="player_id" data-event-player required class="mt-1 w-full rounded-lg border-slate-300">
                                    @foreach($match->lineups as $lineup)
                                        <option value="{{ $lineup->player_id }}" data-team="{{ $lineup->team_id }}" data-on-pitch="{{ $lineup->is_on_pitch ? '1' : '0' }}" @disabled(!$lineup->is_on_pitch)>#{{ $lineup->player->jersey_number }} {{ $lineup->player->name }} — {{ $lineup->team->name }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="block text-sm font-bold" data-event-field="related">Assist / pemain pengganti
                                <select name="related_player_id" data-event-related class="mt-1 w-full rounded-lg border-slate-300"><option value="">Pilih pemain (opsional untuk assist)</option>
                                    @foreach($match->lineups as $lineup)
                                        <option value="{{ $lineup->player_id }}" data-team="{{ $lineup->team_id }}" data-on-pitch="{{ $lineup->is_on_pitch ? '1' : '0' }}" @disabled($lineup->is_on_pitch)>#{{ $lineup->player->jersey_number }} {{ $lineup->player->name }} — {{ $lineup->team->name }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="block text-sm font-bold" data-event-field="goal">Tipe gol
                                <select name="goal_type" data-event-required class="mt-1 w-full rounded-lg border-slate-300"><option value="normal">Normal</option><option value="penalty">Penalti</option><option value="own_goal">Bunuh diri</option></select>
                            </label>
                            <label class="block text-sm font-bold" data-event-field="card">Tipe kartu merah
                                <select name="card_type" data-event-required class="mt-1 w-full rounded-lg border-slate-300"><option value="direct">Langsung</option><option value="second_yellow">Akumulasi kuning kedua</option></select>
                            </label>
                            <label class="block text-sm font-bold">Menit kejadian<input name="minute" type="number" min="0" max="999" required class="mt-1 w-full rounded-lg border-slate-300"></label>
                            <div class="flex justify-end gap-2"><button type="button" data-close-event-dialog class="rounded-lg border border-slate-300 px-4 py-2 font-bold">Batal</button><button class="rounded-lg bg-arena-700 px-4 py-2 font-bold text-white">Simpan event</button></div>
                        </form>
                    </dialog>
                @endif
            </aside>
        @endcan
    </section>
</div>
@endsection
