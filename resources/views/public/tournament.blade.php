@extends('layouts.app')
@section('title', $tournament->name.' — Arena')
@section('content')
<div class="rounded-3xl bg-linear-to-br from-arena-950 via-arena-800 to-arena-700 p-7 text-white shadow-xl shadow-blue-950/10 md:p-10">
    <p class="text-sm font-bold uppercase tracking-wider text-cyan-300">{{ $tournament->sport_type }} · {{ $tournament->format === 'league' ? 'Liga' : 'Gugur' }} · {{ $tournament->status }}</p>
    <h1 class="mt-2 text-3xl font-black md:text-4xl">{{ $tournament->name }}</h1>
    @if($tournament->description)<p class="mt-3 max-w-3xl text-slate-300">{{ $tournament->description }}</p>@endif
    @if($tournament->starts_at)<p class="mt-4 text-sm text-slate-300">Mulai {{ $tournament->starts_at->format('d M Y H:i') }}</p>@endif
</div>
@auth
    @if(auth()->user()->role === 'coach')
        @php($myTeam = auth()->user()->team)
        @php($existingRegistration = $myTeam ? $tournament->registrations->firstWhere('team_id', $myTeam->id) : null)
        <div class="mt-5 rounded-2xl border border-blue-100 bg-white p-5">
            @if(!$myTeam)<p class="text-sm text-slate-600">Buat profil tim di dashboard coach sebelum mendaftar.</p>
            @elseif($myTeam->sport_type !== $tournament->sport_type)<p class="text-sm text-slate-600">Cabang olahraga tim Anda tidak sesuai turnamen ini.</p>
            @elseif($tournament->require_licensed_team && $myTeam->license_status !== 'licensed')<p class="text-sm font-semibold text-amber-800">Turnamen ini mensyaratkan tim berlisensi. Status tim Anda: {{ $myTeam->license_status }}.</p>
            @elseif($existingRegistration && $existingRegistration->status !== 'rejected')<p class="text-sm text-slate-600">Status pendaftaran: <strong>{{ $existingRegistration->status }}</strong></p>
            @else
                <form method="POST" action="{{ route('coach.tournaments.register', $tournament) }}">@csrf
                    <button class="rounded-lg bg-arena-700 px-4 py-2 font-bold text-white hover:bg-arena-800">Daftarkan {{ $myTeam->name }}</button>
                </form>
            @endif
        </div>
    @endif
@endauth
<div class="mt-8 grid gap-8 lg:grid-cols-[1.4fr_.8fr]" data-live-root data-live-url="{{ route('tournaments.live-data', $tournament) }}">
    <div>
        @if($tournament->format === 'league')
            <section>
                <div class="mb-3 flex items-end justify-between gap-3"><h2 class="text-2xl font-black">Klasemen</h2><span class="text-xs font-semibold text-slate-500">Diperbarui otomatis</span></div>
                <div class="overflow-x-auto rounded-2xl border border-blue-100 bg-white">
                    <table class="w-full min-w-[850px] text-left text-sm">
                        <thead class="bg-blue-50 text-xs uppercase text-arena-800"><tr><th class="p-3">Pos</th><th class="p-3">Tim</th><th class="p-3">MP</th><th class="p-3">W</th><th class="p-3">D</th><th class="p-3">L</th><th class="p-3">GF</th><th class="p-3">GA</th><th class="p-3">GD</th><th class="p-3">Pts</th><th class="p-3">Form</th></tr></thead>
                        <tbody data-live-standings>
                            @foreach($standings as $standing)
                                <tr class="border-t border-blue-50" data-team-id="{{ $standing->team_id }}">
                                    <td class="p-3 font-bold" data-field="position">{{ $loop->iteration }}</td>
                                    <td class="p-3 font-bold"><span data-field="team">{{ $standing->team->name }}</span> <span data-field="live" @class(['ml-2 rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-black uppercase tracking-wide text-red-700', 'hidden' => ! $standing->is_live])>Live</span></td>
                                    <td class="p-3" data-field="played">{{ $standing->played }}</td>
                                    <td class="p-3" data-field="won">{{ $standing->won }}</td>
                                    <td class="p-3" data-field="drawn">{{ $standing->drawn }}</td>
                                    <td class="p-3" data-field="lost">{{ $standing->lost }}</td>
                                    <td class="p-3" data-field="goals-for">{{ $standing->goals_for }}</td>
                                    <td class="p-3" data-field="goals-against">{{ $standing->goals_against }}</td>
                                    <td class="p-3" data-field="goal-difference">{{ $standing->goal_difference }}</td>
                                    <td class="p-3 font-black text-arena-700" data-field="points">{{ $standing->points }}</td>
                                    <td class="p-3"><span class="inline-flex gap-1" data-field="form">
                                        @forelse(str_split($standing->form) as $result)
                                            <span @class(['grid size-6 place-items-center rounded text-[10px] font-black text-white', 'bg-emerald-600' => $result === 'W', 'bg-amber-500' => $result === 'D', 'bg-red-600' => $result === 'L'])>{{ $result }}</span>
                                        @empty <span class="text-slate-400">—</span>@endforelse
                                    </span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @if($standings->isEmpty())<p class="p-5 text-slate-500">Klasemen akan muncul setelah peserta disetujui.</p>@endif
                </div>
            </section>
        @else
            <section><h2 class="mb-3 text-2xl font-black">Bagan pertandingan</h2><div class="space-y-3">
                @forelse($tournament->matches->sortBy('scheduled_at') as $match)
                    <a href="{{ route('matches.show', $match) }}" class="block rounded-xl border border-blue-100 bg-white p-4" data-live-match data-match-id="{{ $match->id }}"><p class="text-xs font-bold uppercase text-slate-500">{{ $match->round ?: 'Pertandingan' }} · <span data-field="status">{{ $match->status }}</span></p><div class="mt-2 grid grid-cols-[1fr_auto_1fr] items-center gap-2 font-bold"><span class="text-right">{{ $match->homeTeam->name }}</span><span class="text-arena-700"><span data-field="home-score">{{ $match->home_score }}</span> : <span data-field="away-score">{{ $match->away_score }}</span></span><span>{{ $match->awayTeam->name }}</span></div></a>
                @empty <p class="rounded-xl bg-white p-5 text-slate-500">Bagan belum tersedia.</p>@endforelse
            </div></section>
        @endif
        <section class="mt-8"><h2 class="mb-3 text-2xl font-black">Jadwal & hasil</h2><div class="space-y-3">
            @forelse($tournament->matches->sortBy('scheduled_at') as $match)
                <article class="rounded-xl border border-blue-100 bg-white p-4" data-live-match data-match-id="{{ $match->id }}">
                    <p class="text-xs font-semibold text-slate-500">{{ $match->scheduled_at->format('d M Y, H:i') }} · {{ $match->venue ?: 'Lokasi TBD' }} · {{ $match->status }}</p>
                    <div class="mt-2 flex items-center justify-between font-bold"><span>{{ $match->homeTeam->name }}</span><span class="text-xl"><span data-field="home-score">{{ $match->home_score }}</span> - <span data-field="away-score">{{ $match->away_score }}</span></span><span>{{ $match->awayTeam->name }}</span></div>
                    <p class="mt-1 text-xs font-bold uppercase text-slate-500" data-field="status">{{ $match->status }} @if($match->period) · {{ str_replace('_', ' ', $match->period) }} @endif</p>
                    <ol class="mt-2 space-y-1 text-sm text-slate-500" data-field="events">
                        @foreach($match->events->sortBy(['minute', 'id']) as $event)
                            <li>{{ $event->minute }}' · {{ str_replace('_', ' ', $event->event_type) }} · {{ $event->player?->name ?? $event->team?->name ?? 'Pertandingan' }}@if($event->relatedPlayer) ({{ $event->relatedPlayer->name }})@endif</li>
                        @endforeach
                    </ol>
                    <a class="mt-3 inline-block text-sm font-bold text-arena-700" href="{{ route('matches.show', $match) }}">Detail pertandingan →</a>
                </article>
            @empty <p class="rounded-xl bg-white p-5 text-slate-500">Belum ada pertandingan.</p>@endforelse
        </div></section>
    </div>
    <aside>
    <section><h2 class="mb-3 text-2xl font-black">Penghargaan pemain</h2><div class="rounded-2xl border border-blue-100 bg-white p-4">
        @forelse($tournament->awards as $award)
            <article class="border-b border-slate-100 py-3 last:border-0">
                <p class="text-xs font-bold uppercase tracking-wide text-amber-700">{{ $award->name }}</p>
                <p class="mt-1 font-black">{{ $award->player->name }}</p>
                <p class="text-xs text-slate-500">{{ $award->player->team->name }}</p>
                @if($award->description)<p class="mt-2 text-sm text-slate-600">{{ $award->description }}</p>@endif
            </article>
        @empty <p class="text-sm text-slate-500">Belum ada penghargaan pemain.</p>@endforelse
    </div></section>
    <section class="mt-7"><h2 class="mb-3 text-2xl font-black">Top skor</h2><div class="rounded-2xl border border-blue-100 bg-white p-4">
        @forelse($topScorers as $scorer)<div class="flex justify-between border-b border-slate-100 py-3 last:border-0"><span>{{ $scorer->player?->name ?? 'Pemain tidak tersedia' }} <small class="block text-slate-500">{{ $scorer->team->name }}</small></span><strong>{{ $scorer->goals }} gol</strong></div>
        @empty <p class="text-sm text-slate-500">Belum ada gol tercatat.</p>@endforelse
    </div></section>
    <section class="mt-7"><h2 class="mb-3 text-2xl font-black">Peserta</h2><div class="rounded-2xl border border-blue-100 bg-white p-4">
        @forelse($tournament->registrations->where('status', 'approved') as $registration)<p class="border-b border-slate-100 py-2 last:border-0">{{ $registration->team->name }}</p>
        @empty <p class="text-sm text-slate-500">Belum ada peserta yang disetujui.</p>@endforelse
    </div></section></aside>
</div>
@endsection
