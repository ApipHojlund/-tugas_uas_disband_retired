@extends('layouts.app')
@section('title', 'Dashboard Admin — Arena')
@section('content')
<p class="text-xs font-black uppercase tracking-[.2em] text-arena-700">Administrasi</p><h1 class="mt-1 text-3xl font-black text-slate-950">Ringkasan Admin</h1>
<p class="mt-2 text-sm text-slate-600">Tinjau pengajuan kompetisi, verifikasi tim, dan pantau pertandingan.</p>
<div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
    @foreach([['Kompetisi menunggu', $pendingTournamentProposals, route('admin.tournaments.index')], ['Lisensi menunggu', $pendingLicenses, route('admin.licenses.index')], ['Pendaftaran menunggu', $pendingRegistrations, route('admin.tournaments.index')], ['Turnamen berjalan', $activeTournaments, route('admin.tournaments.index')], ['Pertandingan hari ini', $matchesToday, route('admin.matches.index')]] as [$label, $count, $url])
        <a href="{{ $url }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-arena-300 hover:shadow-md"><p class="text-sm font-semibold text-slate-600">{{ $label }}</p><p class="mt-2 text-3xl font-black tabular-nums text-arena-950">{{ $count }}</p><span class="mt-3 inline-block text-xs font-bold text-arena-700 group-hover:underline">Buka daftar →</span></a>
    @endforeach
</div>
<div class="mt-7 flex flex-wrap gap-3"><a href="{{ route('admin.tournaments.create') }}" class="rounded-xl bg-arena-700 px-4 py-3 font-bold text-white transition hover:bg-arena-800">+ Buat Turnamen</a><a href="{{ route('admin.matches.index') }}" class="rounded-xl bg-arena-950 px-4 py-3 font-bold text-white transition hover:bg-arena-800">Buka Match Center</a></div>
@endsection
