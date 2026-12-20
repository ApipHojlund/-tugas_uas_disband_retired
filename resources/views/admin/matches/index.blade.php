@extends('layouts.app')
@section('title', 'Match Center — Arena')
@section('content')
@php($matchRoutePrefix = auth()->user()->role === 'admin' ? 'admin' : 'broadcaster')
<div>
    <p class="text-xs font-black uppercase tracking-[.2em] text-arena-700">Operasional pertandingan</p>
    <h1 class="mt-1 text-3xl font-black text-slate-950">Match Center</h1>
    <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600">Catat gol dan kejadian pertandingan di sini. Skor dihitung otomatis dari gol, lalu diperbarui pada halaman livescore publik.</p>
</div>

<div class="mt-6 grid items-start gap-5 xl:grid-cols-[.8fr_1.2fr]">
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div>
            <p class="text-xs font-black uppercase tracking-wider text-arena-700">Jadwal baru</p>
            <h2 class="mt-1 text-xl font-black text-slate-950">Buat pertandingan</h2>
        </div>
        @if($tournaments->isEmpty())
            <p class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-950">Belum ada kompetisi disetujui yang bisa dijadwalkan. Ajukan atau setujui kompetisi terlebih dahulu.</p>
        @elseif($teams->isEmpty())
            <p class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-950">Belum ada squad yang disetujui untuk kompetisi Anda. Setelah peserta disetujui, pertandingan dapat dijadwalkan.</p>
        @else
            <form method="POST" action="{{ route($matchRoutePrefix.'.matches.store') }}" class="mt-5 space-y-4">
                @csrf
                <div>
                    <label for="tournament_id" class="block text-sm font-bold text-slate-800">Kompetisi</label>
                    <select id="tournament_id" name="tournament_id" required class="mt-1.5 block min-h-11 w-full rounded-lg border-2 border-slate-300 bg-white px-3 text-sm text-slate-950 focus:border-arena-600 focus:ring-4 focus:ring-arena-100">
                        @foreach($tournaments as $tournament)
                            <option value="{{ $tournament->id }}">{{ $tournament->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="home_team_id" class="block text-sm font-bold text-slate-800">Tim kandang</label>
                    <select id="home_team_id" name="home_team_id" required class="mt-1.5 block min-h-11 w-full rounded-lg border-2 border-slate-300 bg-white px-3 text-sm text-slate-950 focus:border-arena-600 focus:ring-4 focus:ring-arena-100">
                        @foreach($teams as $team)
                            <option value="{{ $team->id }}">{{ $team->name }} ({{ $team->sport_type === 'futsal' ? 'Futsal' : 'Sepak bola' }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="away_team_id" class="block text-sm font-bold text-slate-800">Tim tandang</label>
                    <select id="away_team_id" name="away_team_id" required class="mt-1.5 block min-h-11 w-full rounded-lg border-2 border-slate-300 bg-white px-3 text-sm text-slate-950 focus:border-arena-600 focus:ring-4 focus:ring-arena-100">
                        @foreach($teams as $team)
                            <option value="{{ $team->id }}">{{ $team->name }} ({{ $team->sport_type === 'futsal' ? 'Futsal' : 'Sepak bola' }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="round" class="block text-sm font-bold text-slate-800">Babak (opsional)</label>
                    <input id="round" name="round" maxlength="80" placeholder="Contoh: Semifinal / Pekan 1" class="mt-1.5 block min-h-11 w-full rounded-lg border-2 border-slate-300 px-3 text-sm focus:border-arena-600 focus:ring-4 focus:ring-arena-100">
                </div>
                <div>
                    <label for="scheduled_at" class="block text-sm font-bold text-slate-800">Waktu pertandingan</label>
                    <input id="scheduled_at" name="scheduled_at" type="datetime-local" required class="mt-1.5 block min-h-11 w-full rounded-lg border-2 border-slate-300 px-3 text-sm focus:border-arena-600 focus:ring-4 focus:ring-arena-100">
                </div>
                <div>
                    <label for="venue" class="block text-sm font-bold text-slate-800">Lokasi (opsional)</label>
                    <input id="venue" name="venue" maxlength="160" class="mt-1.5 block min-h-11 w-full rounded-lg border-2 border-slate-300 px-3 text-sm focus:border-arena-600 focus:ring-4 focus:ring-arena-100">
                </div>
                <button class="min-h-11 w-full rounded-lg bg-arena-700 px-4 py-2.5 font-bold text-white transition hover:bg-arena-800">Simpan jadwal</button>
            </form>
        @endif
    </section>

    <section>
        <div class="mb-3">
            <p class="text-xs font-black uppercase tracking-wider text-arena-700">Live control</p>
            <h2 class="mt-1 text-xl font-black text-slate-950">Pertandingan & input skor</h2>
        </div>
        <div class="space-y-4">
            @forelse($matches as $match)
                <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 bg-slate-50/80 p-4 sm:p-5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ $match->tournament->name }} · {{ $match->round ?: 'Pertandingan' }}</p>
                                <p class="mt-1 text-sm font-semibold text-slate-600">{{ $match->scheduled_at->format('d M Y, H:i') }} · {{ $match->venue ?: 'Lokasi belum ditentukan' }}</p>
                            </div>
                            <span @class(['rounded-full px-3 py-1 text-xs font-black uppercase tracking-wide', 'bg-rose-100 text-rose-800' => $match->status === 'live', 'bg-emerald-100 text-emerald-800' => $match->status === 'finished', 'bg-slate-200 text-slate-700' => $match->status === 'scheduled'])>
                                {{ $match->status === 'live' ? '● Live' : ($match->status === 'finished' ? 'Selesai' : 'Terjadwal') }}
                            </span>
                        </div>
                        <div class="mt-4 grid grid-cols-[1fr_auto_1fr] items-center gap-3 rounded-xl bg-arena-950 px-4 py-4 text-white">
                            <span class="text-right text-sm font-bold leading-5 sm:text-base">{{ $match->homeTeam->name }}</span>
                            <span class="rounded-lg bg-white px-4 py-2 text-2xl font-black tabular-nums text-arena-950">{{ $match->home_score }} <span class="text-arena-400">:</span> {{ $match->away_score }}</span>
                            <span class="text-sm font-bold leading-5 sm:text-base">{{ $match->awayTeam->name }}</span>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @if($match->status === 'scheduled')
                                <form method="POST" action="{{ route($matchRoutePrefix.'.matches.start', $match) }}">@csrf<button class="min-h-10 rounded-lg border border-rose-200 bg-white px-3 py-2 text-sm font-bold text-rose-800 hover:bg-rose-50">Mulai pertandingan</button></form>
                            @elseif($match->status === 'live')
                                <form method="POST" action="{{ route($matchRoutePrefix.'.matches.finish', $match) }}">@csrf<button class="min-h-10 rounded-lg bg-slate-900 px-3 py-2 text-sm font-bold text-white hover:bg-slate-700">Selesaikan pertandingan</button></form>
                            @endif
                        </div>
                    </div>

                    @if($match->events->isNotEmpty())
                        <div class="space-y-2 px-4 py-4 sm:px-5">
                            <h3 class="text-xs font-black uppercase tracking-wide text-slate-500">Riwayat kejadian</h3>
                            @foreach($match->events->sortBy('minute') as $event)
                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-slate-50 px-3 py-2 text-sm">
                                    <span class="flex items-center gap-2 text-slate-700">
                                        <span aria-hidden="true" class="inline-flex size-7 items-center justify-center rounded-full bg-white">{{ match($event->event_type) {'goal' => '⚽', 'own_goal' => '🥅', 'yellow_card' => '🟨', 'red_card' => '🟥', 'substitution' => '🔄', default => '•'} }}</span>
                                        <span><strong>{{ $event->minute }}′</strong> ·
                                            @if($event->event_type === 'substitution')
                                                {{ $event->player?->name }} keluar, {{ $event->relatedPlayer?->name }} masuk
                                            @else
                                                {{ str_replace('_', ' ', $event->event_type) }} · {{ $event->player?->name ?? $event->team->name }}
                                            @endif
                                        </span>
                                    </span>
                                    <form method="POST" action="{{ route($matchRoutePrefix.'.matches.events.destroy', [$match, $event]) }}">
                                        @csrf @method('DELETE')
                                        <button class="rounded px-2 py-1 text-xs font-bold text-red-700 hover:bg-red-50">Hapus kejadian</button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if($match->lineupPlayers->isNotEmpty())
                        <details class="border-t border-slate-100 px-4 py-3 sm:px-5">
                            <summary class="cursor-pointer text-sm font-bold text-arena-800">Lihat starting lineup</summary>
                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                @foreach([$match->homeTeam, $match->awayTeam] as $team)
                                    @php($lineupPlayers = $match->lineupPlayers->where('pivot.team_id', $team->id)->sortBy('jersey_number'))
                                    <div class="rounded-lg bg-slate-50 p-3">
                                        <p class="text-xs font-black uppercase text-slate-700">{{ $team->name }}</p>
                                        @forelse($lineupPlayers as $player)
                                            <p class="mt-1 text-sm text-slate-600">#{{ $player->jersey_number }} {{ $player->name }}</p>
                                        @empty
                                            <p class="mt-1 text-xs text-slate-500">Lineup belum dikirim.</p>
                                        @endforelse
                                    </div>
                                @endforeach
                            </div>
                        </details>
                    @endif

                    @if($match->status === 'live')
                        <form method="POST" action="{{ route($matchRoutePrefix.'.matches.events.store', $match) }}" data-match-event-form class="border-t border-slate-200 bg-blue-50/60 p-4 sm:p-5">
                            @csrf
                            <div class="mb-3">
                                <h3 class="font-black text-slate-950">Catat gol / kejadian</h3>
                                <p class="mt-1 text-xs leading-5 text-slate-600">Pilih Gol atau Own Goal untuk mengubah skor. Skor akan diperbarui otomatis.</p>
                            </div>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="team-{{ $match->id }}" class="block text-xs font-bold text-slate-800">Tim yang terlibat</label>
                                    <select id="team-{{ $match->id }}" name="team_id" data-team-select required class="mt-1 block min-h-10 w-full rounded-lg border-2 border-slate-300 bg-white px-3 text-sm focus:border-arena-600 focus:ring-4 focus:ring-arena-100">
                                        <option value="{{ $match->home_team_id }}">{{ $match->homeTeam->name }}</option>
                                        <option value="{{ $match->away_team_id }}">{{ $match->awayTeam->name }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="player-{{ $match->id }}" data-player-label class="block text-xs font-bold text-slate-800">Pemain</label>
                                    <select id="player-{{ $match->id }}" name="player_id" required class="mt-1 block min-h-10 w-full rounded-lg border-2 border-slate-300 bg-white px-3 text-sm focus:border-arena-600 focus:ring-4 focus:ring-arena-100">
                                        <option value="">Pilih pemain</option>
                                        @foreach($match->lineups as $lineup)
                                            <option value="{{ $lineup->player_id }}" data-team-id="{{ $lineup->team_id }}" data-on-pitch="{{ $lineup->is_on_pitch ? '1' : '0' }}" @disabled(!$lineup->is_on_pitch)>#{{ $lineup->player->jersey_number }} {{ $lineup->player->name }} — {{ $lineup->team->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="event-{{ $match->id }}" class="block text-xs font-bold text-slate-800">Jenis kejadian</label>
                                    <select id="event-{{ $match->id }}" name="event_type" data-event-type required class="mt-1 block min-h-10 w-full rounded-lg border-2 border-slate-300 bg-white px-3 text-sm focus:border-arena-600 focus:ring-4 focus:ring-arena-100">
                                        <option value="goal">Gol (+1 untuk tim)</option>
                                        <option value="own_goal">Own Goal (+1 untuk lawan)</option>
                                        <option value="yellow_card">Kartu kuning</option>
                                        <option value="red_card">Kartu merah</option>
                                        <option value="substitution">Pergantian pemain</option>
                                    </select>
                                </div>
                                <div data-related-player-field class="hidden">
                                    <label for="related-player-{{ $match->id }}" data-related-player-label class="block text-xs font-bold text-slate-800">Pemain masuk / assist</label>
                                    <select id="related-player-{{ $match->id }}" name="related_player_id" class="mt-1 block min-h-10 w-full rounded-lg border-2 border-slate-300 bg-white px-3 text-sm focus:border-arena-600 focus:ring-4 focus:ring-arena-100">
                                        <option value="">Pilih pemain</option>
                                        @foreach($match->lineups as $lineup)
                                            <option value="{{ $lineup->player_id }}" data-team-id="{{ $lineup->team_id }}" data-on-pitch="{{ $lineup->is_on_pitch ? '1' : '0' }}" @disabled($lineup->is_on_pitch)>#{{ $lineup->player->jersey_number }} {{ $lineup->player->name }} — {{ $lineup->team->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div data-event-field="goal" class="hidden">
                                    <label for="goal-type-{{ $match->id }}" class="block text-xs font-bold text-slate-800">Tipe gol</label>
                                    <select id="goal-type-{{ $match->id }}" name="goal_type" data-event-required class="mt-1 block min-h-10 w-full rounded-lg border-2 border-slate-300 bg-white px-3 text-sm focus:border-arena-600 focus:ring-4 focus:ring-arena-100">
                                        <option value="normal">Gol normal</option>
                                        <option value="penalty">Penalti</option>
                                        <option value="own_goal">Gol bunuh diri</option>
                                    </select>
                                </div>
                                <div data-event-field="card" class="hidden">
                                    <label for="card-type-{{ $match->id }}" class="block text-xs font-bold text-slate-800">Jenis kartu merah</label>
                                    <select id="card-type-{{ $match->id }}" name="card_type" data-event-required class="mt-1 block min-h-10 w-full rounded-lg border-2 border-slate-300 bg-white px-3 text-sm focus:border-arena-600 focus:ring-4 focus:ring-arena-100">
                                        <option value="direct">Kartu merah langsung</option>
                                        <option value="second_yellow">Kuning kedua</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="minute-{{ $match->id }}" class="block text-xs font-bold text-slate-800">Menit pertandingan</label>
                                    <input id="minute-{{ $match->id }}" name="minute" type="number" min="0" max="999" required placeholder="Contoh: 32" class="mt-1 block min-h-10 w-full rounded-lg border-2 border-slate-300 bg-white px-3 text-sm focus:border-arena-600 focus:ring-4 focus:ring-arena-100">
                                </div>
                                <button class="min-h-11 rounded-lg bg-arena-700 px-4 py-2.5 text-sm font-black text-white transition hover:bg-arena-800 sm:col-span-2">Simpan kejadian & perbarui skor</button>
                            </div>
                        </form>
                    @endif
                </article>
            @empty
                <p class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-sm text-slate-600">Belum ada jadwal pertandingan pada kompetisi yang dikelola.</p>
            @endforelse
        </div>
        <div class="mt-5">{{ $matches->links() }}</div>
    </section>
</div>
@endsection
