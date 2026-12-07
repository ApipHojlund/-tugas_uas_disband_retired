@extends('layouts.app')
@section('title', 'Dashboard Coach — Arena')
@section('content')
<div class="flex flex-wrap items-end justify-between gap-4"><div><p class="text-sm font-bold uppercase tracking-wider text-emerald-700">Dashboard Coach</p><h1 class="text-3xl font-black">Tim & Pemain</h1></div><p class="text-sm text-slate-500">Satu akun coach dapat mengelola satu profil tim.</p></div>
@if(!$team)
    <section class="mt-6 max-w-2xl rounded-2xl border border-slate-200 bg-white p-6">
        <h2 class="text-xl font-black">Buat profil tim</h2><p class="mt-1 text-sm text-slate-500">Status lisensi tim baru otomatis Unlicensed.</p>
        <form method="POST" action="{{ route('coach.team.store') }}" class="mt-5 grid gap-4 sm:grid-cols-2">@csrf
            <label class="text-sm font-semibold sm:col-span-2">Nama tim<input name="name" value="{{ old('name') }}" required maxlength="120" class="mt-1 w-full rounded-lg border-slate-300"></label>
            <label class="text-sm font-semibold">Cabang olahraga<select name="sport_type" required class="mt-1 w-full rounded-lg border-slate-300"><option value="">Pilih cabang</option><option value="futsal">Futsal</option><option value="football">Sepak bola</option></select></label>
            <div class="flex items-end"><button class="rounded-lg bg-emerald-700 px-4 py-2.5 font-bold text-white">Simpan Profil</button></div>
        </form>
    </section>
@else
    <div class="mt-6 grid gap-5 lg:grid-cols-[.8fr_1.2fr]">
        <section class="rounded-2xl border border-slate-200 bg-white p-6">
            <div class="flex items-start justify-between"><div><p class="text-xs font-bold uppercase text-slate-500">{{ $team->sport_type }}</p><h2 class="text-2xl font-black">{{ $team->name }}</h2></div>
                <span class="rounded-full px-3 py-1 text-xs font-bold {{ $team->license_status === 'licensed' ? 'bg-emerald-100 text-emerald-800' : ($team->license_status === 'pending' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800') }}">{{ ucfirst($team->license_status) }}</span>
            </div>
            @if($team->rejection_note)<p class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-800"><strong>Catatan penolakan:</strong> {{ $team->rejection_note }}</p>@endif
            <div class="mt-5 border-t border-slate-100 pt-4">
                <h3 class="font-bold">Pengajuan lisensi tim</h3>
                <p class="mt-1 text-sm text-slate-500">Unggah SK atau dokumen legalitas klub (PDF/JPG/PNG, maks. 10 MB).</p>
                <form method="POST" action="{{ route('coach.license.submit') }}" enctype="multipart/form-data" class="mt-3 space-y-3">@csrf
                    <input type="file" name="license_document" accept=".pdf,.jpg,.jpeg,.png" required class="block w-full text-sm">
                    <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-bold text-white">Kirim untuk Verifikasi</button>
                </form>
                @if($team->verified_at)<p class="mt-3 text-xs text-slate-500">Ditinjau {{ $team->verified_at->format('d M Y H:i') }}</p>@endif
            </div>
            <div class="mt-5 border-t border-slate-100 pt-4">
                <div class="flex items-center justify-between"><h3 class="font-bold">Pendaftaran turnamen</h3><span class="text-xs text-slate-500">{{ $team->registrations->count() }}</span></div>
                @forelse($team->registrations as $registration)<div class="mt-2 flex justify-between text-sm"><a class="font-semibold hover:text-emerald-700" href="{{ route('tournaments.show', ['tournament' => $registration->tournament->slug]) }}">{{ $registration->tournament->name }}</a><span>{{ ucfirst($registration->status) }}</span></div>
                @empty <p class="mt-2 text-sm text-slate-500">Belum ada pendaftaran. <a class="text-emerald-700 underline" href="{{ route('tournaments.index') }}">Cari turnamen</a>.</p>@endforelse
            </div>
        </section>
        <section class="rounded-2xl border border-slate-200 bg-white p-6">
            <div class="flex items-center justify-between"><div><h2 class="text-xl font-black">Daftar pemain</h2><p class="text-sm text-slate-500">{{ $team->players->count() }} pemain terdaftar</p></div><a href="{{ route('coach.players.create') }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-bold text-white">Tambah Pemain</a></div>
            <div class="mt-4 overflow-x-auto"><table class="w-full text-left text-sm"><thead class="text-xs uppercase text-slate-500"><tr><th class="py-2">Pemain</th><th>No.</th><th>Posisi</th><th>Lahir</th><th></th></tr></thead>
                <tbody>@forelse($team->players as $player)<tr class="border-t border-slate-100"><td class="py-3 font-semibold">{{ $player->name }}</td><td>{{ $player->jersey_number }}</td><td>{{ $player->position }}</td><td>{{ $player->birth_date->format('d/m/Y') }}</td><td class="whitespace-nowrap text-right"><a href="{{ route('coach.players.edit', $player) }}" class="font-semibold text-emerald-700">Edit</a><form method="POST" action="{{ route('coach.players.destroy', $player) }}" class="inline" onsubmit="return confirm('Hapus pemain ini?')">@csrf @method('DELETE')<button class="ml-3 font-semibold text-red-700">Hapus</button></form></td></tr>
                @empty <tr><td colspan="5" class="py-6 text-center text-slate-500">Belum ada pemain. Tambahkan pemain pertama.</td></tr>@endforelse</tbody>
            </table></div>
        </section>
    </div>
@endif
@endsection
