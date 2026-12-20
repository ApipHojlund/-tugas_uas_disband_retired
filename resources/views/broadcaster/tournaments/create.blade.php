@extends('layouts.app')
@section('title', 'Ajukan Kompetisi — Arena')
@section('content')
<div class="mx-auto max-w-3xl rounded-3xl border border-slate-200 bg-white p-6 shadow-lg shadow-arena-950/5 sm:p-9">
    <a class="text-sm font-bold text-arena-700 underline underline-offset-4 hover:text-arena-950" href="{{ route('broadcaster.dashboard') }}">← Kembali ke kompetisi saya</a>
    <p class="mt-6 text-xs font-black uppercase tracking-[.2em] text-arena-700">Pengajuan acara</p>
    <h1 class="mt-1 text-3xl font-black text-slate-950">Ajukan kompetisi</h1>
    <p class="mt-2 text-sm leading-6 text-slate-600">Kompetisi akan berstatus menunggu sampai disetujui admin. Setelah disetujui, coach dapat mendaftarkan squad dan Anda dapat menyetujui peserta.</p>

    <form method="POST" action="{{ route('broadcaster.tournaments.store') }}" class="mt-7 grid gap-5 sm:grid-cols-2">
        @csrf
        <div class="sm:col-span-2">
            <label for="name" class="block text-sm font-bold text-slate-800">Nama kompetisi</label>
            <input id="name" name="name" value="{{ old('name') }}" required maxlength="160" placeholder="Contoh: Liga Nusantara" class="mt-2 block min-h-12 w-full rounded-xl border-2 border-slate-300 px-4 text-base outline-none focus:border-arena-600 focus:ring-4 focus:ring-arena-100">
        </div>
        <div>
            <label for="sport_type" class="block text-sm font-bold text-slate-800">Cabang olahraga</label>
            <select id="sport_type" name="sport_type" required class="mt-2 block min-h-12 w-full rounded-xl border-2 border-slate-300 bg-white px-4 text-base outline-none focus:border-arena-600 focus:ring-4 focus:ring-arena-100">
                <option value="">Pilih cabang</option>
                <option value="futsal" @selected(old('sport_type') === 'futsal')>Futsal</option>
                <option value="football" @selected(old('sport_type') === 'football')>Sepak bola</option>
            </select>
        </div>
        <div>
            <label for="format" class="block text-sm font-bold text-slate-800">Format kompetisi</label>
            <select id="format" name="format" required class="mt-2 block min-h-12 w-full rounded-xl border-2 border-slate-300 bg-white px-4 text-base outline-none focus:border-arena-600 focus:ring-4 focus:ring-arena-100">
                <option value="">Pilih format</option>
                <option value="league" @selected(old('format') === 'league')>Liga</option>
                <option value="knockout" @selected(old('format') === 'knockout')>Gugur</option>
            </select>
        </div>
        <div>
            <label for="starts_at" class="block text-sm font-bold text-slate-800">Mulai (opsional)</label>
            <input id="starts_at" type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" class="mt-2 block min-h-12 w-full rounded-xl border-2 border-slate-300 bg-white px-4 text-base outline-none focus:border-arena-600 focus:ring-4 focus:ring-arena-100">
        </div>
        <div>
            <label for="ends_at" class="block text-sm font-bold text-slate-800">Selesai (opsional)</label>
            <input id="ends_at" type="datetime-local" name="ends_at" value="{{ old('ends_at') }}" class="mt-2 block min-h-12 w-full rounded-xl border-2 border-slate-300 bg-white px-4 text-base outline-none focus:border-arena-600 focus:ring-4 focus:ring-arena-100">
        </div>
        <label for="require_licensed_team" class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 sm:col-span-2">
            <input id="require_licensed_team" type="checkbox" name="require_licensed_team" value="1" @checked(old('require_licensed_team')) class="mt-1 size-4 rounded border-slate-300 text-arena-700 focus:ring-arena-600">
            <span><span class="block text-sm font-bold text-slate-900">Wajib squad berlisensi</span><span class="mt-1 block text-xs text-slate-600">Coach hanya dapat mendaftarkan tim yang sudah diverifikasi admin.</span></span>
        </label>
        <div class="sm:col-span-2">
            <label for="description" class="block text-sm font-bold text-slate-800">Deskripsi acara (opsional)</label>
            <textarea id="description" name="description" rows="4" maxlength="5000" placeholder="Jelaskan informasi utama kompetisi." class="mt-2 block w-full rounded-xl border-2 border-slate-300 px-4 py-3 text-base outline-none focus:border-arena-600 focus:ring-4 focus:ring-arena-100">{{ old('description') }}</textarea>
        </div>
        <div class="sm:col-span-2">
            <button type="submit" class="min-h-12 rounded-xl bg-arena-700 px-6 py-3 font-black text-white shadow-md transition hover:bg-arena-800 focus:outline-none focus:ring-4 focus:ring-arena-200">Kirim pengajuan ke admin</button>
        </div>
    </form>
</div>
@endsection
