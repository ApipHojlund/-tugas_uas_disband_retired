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
<div class="mt-8 grid gap-8 lg:grid-cols-[1.4fr_.8fr]">
    <div>
        @if($tournament->format === 'league')
            <section><h2 class="mb-3 text-2xl font-black">Klasemen</h2><div class="overflow-x-auto rounded-2xl border border-blue-100 bg-white">
                <table class="w-full text-left text-sm"><thead class="bg-blue-50 text-xs uppercase text-arena-800"><tr><th class="p-3">#</th><th class="p-3">Tim</th><th class="p-3">Main</th><th class="p-3">M</th><th class="p-3">S</th><th class="p-3">K</th><th class="p-3">GM</th><th class="p-3">GK</th><th class="p-3">SG</th><th class="p-3">Poin</th></tr></thead>
                <tbody>@foreach($tournament->standings as $standing)
                    <tr class="border-t border-blue-50"><td class="p-3">{{ $loop->iteration }}</td><td class="p-3 font-bold">{{ $standing->team->name }}</td><td class="p-3">{{ $standing->played }}</td><td class="p-3">{{ $standing->won }}</td><td class="p-3">{{ $standing->drawn }}</td><td class="p-3">{{ $standing->lost }}</td><td class="p-3">{{ $standing->goals_for }}</td><td class="p-3">{{ $standing->goals_against }}</td><td class="p-3">{{ $standing->goal_difference }}</td><td class="p-3 font-black text-arena-700">{{ $standing->points }}</td></tr>
                @endforeach</tbody></table>
                @if($tournament->standings->isEmpty())<p class="p-5 text-slate-500">Klasemen akan muncul setelah peserta disetujui dan pertandingan selesai.</p>@endif
            </div></section>
        @else
            <section><h2 class="mb-3 text-2xl font-black">Bagan pertandingan</h2><div class="space-y-3">
                @forelse($tournament->matches->sortBy('scheduled_at') as $match)
                    <div class="rounded-xl border border-blue-100 bg-white p-4"><p class="text-xs font-bold uppercase text-slate-500">{{ $match->round ?: 'Pertandingan' }} · {{ $match->status }}</p><div class="mt-2 flex justify-between font-bold"><span>{{ $match->homeTeam->name }}</span><span class="text-arena-700">{{ $match->home_score }} : {{ $match->away_score }}</span><span>{{ $match->awayTeam->name }}</span></div></div>
                @empty <p class="rounded-xl bg-white p-5 text-slate-500">Bagan belum tersedia.</p>@endforelse
            </div></section>
        @endif
        <section class="mt-8"><h2 class="mb-3 text-2xl font-black">Jadwal & hasil</h2><div class="space-y-3">
            @forelse($tournament->matches->sortBy('scheduled_at') as $match)
                <article class="rounded-xl border border-blue-100 bg-white p-4">
                    <p class="text-xs font-semibold text-slate-500">{{ $match->scheduled_at->format('d M Y, H:i') }} · {{ $match->venue ?: 'Lokasi TBD' }} · {{ $match->status }}</p>
                    <div class="mt-2 flex items-center justify-between font-bold"><span>{{ $match->homeTeam->name }}</span><span class="text-xl">{{ $match->home_score }} - {{ $match->away_score }}</span><span>{{ $match->awayTeam->name }}</span></div>
                    @if($match->events->isNotEmpty())<p class="mt-2 text-sm text-slate-500">@foreach($match->events->sortBy('minute') as $event){{ $event->minute }}' {{ $event->event_type === 'goal' ? '⚽' : ($event->event_type === 'own_goal' ? 'OG' : ($event->event_type === 'yellow_card' ? '🟨' : '🟥')) }} {{ $event->player?->name ?? $event->team->name }}@if(!$loop->last) · @endif @endforeach</p>@endif
                </article>
            @empty <p class="rounded-xl bg-white p-5 text-slate-500">Belum ada pertandingan.</p>@endforelse
        </div></section>
    </div>
    <aside><section><h2 class="mb-3 text-2xl font-black">Top skor</h2><div class="rounded-2xl border border-blue-100 bg-white p-4">
        @forelse($topScorers as $scorer)<div class="flex justify-between border-b border-slate-100 py-3 last:border-0"><span>{{ $scorer->player?->name ?? 'Pemain tidak tersedia' }} <small class="block text-slate-500">{{ $scorer->team->name }}</small></span><strong>{{ $scorer->goals }} gol</strong></div>
        @empty <p class="text-sm text-slate-500">Belum ada gol tercatat.</p>@endforelse
    </div></section>
    <section class="mt-7"><h2 class="mb-3 text-2xl font-black">Peserta</h2><div class="rounded-2xl border border-blue-100 bg-white p-4">
        @forelse($tournament->registrations->where('status', 'approved') as $registration)<p class="border-b border-slate-100 py-2 last:border-0">{{ $registration->team->name }}</p>
        @empty <p class="text-sm text-slate-500">Belum ada peserta yang disetujui.</p>@endforelse
    </div></section></aside>
</div>
@endsection
