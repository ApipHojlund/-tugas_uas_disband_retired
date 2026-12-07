@extends('layouts.app')
@section('title', 'Dashboard Admin — Arena')
@section('content')
<p class="text-sm font-bold uppercase tracking-wider text-emerald-700">Administrasi</p><h1 class="text-3xl font-black">Ringkasan Admin</h1>
<div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    @foreach([['Lisensi menunggu', $pendingLicenses, route('admin.licenses.index')], ['Pendaftaran menunggu', $pendingRegistrations, route('admin.tournaments.index')], ['Turnamen berjalan', $activeTournaments, route('admin.tournaments.index')], ['Pertandingan hari ini', $matchesToday, route('admin.matches.index')]] as [$label, $count, $url])
        <a href="{{ $url }}" class="rounded-2xl border border-slate-200 bg-white p-5 hover:border-emerald-400"><p class="text-sm text-slate-500">{{ $label }}</p><p class="mt-2 text-3xl font-black">{{ $count }}</p></a>
    @endforeach
</div>
<div class="mt-7 flex flex-wrap gap-3"><a href="{{ route('admin.tournaments.create') }}" class="rounded-lg bg-emerald-700 px-4 py-2 font-bold text-white">Buat Turnamen</a><a href="{{ route('admin.matches.index') }}" class="rounded-lg bg-slate-900 px-4 py-2 font-bold text-white">Buka Match Center</a></div>
@endsection
