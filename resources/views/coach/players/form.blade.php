@extends('layouts.app')
@section('title', ($player->exists ? 'Edit' : 'Tambah').' Pemain — Arena')
@section('content')
<div class="mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-7">
    <a class="text-sm font-bold text-emerald-700" href="{{ route('coach.dashboard') }}">← Kembali ke dashboard</a>
    <h1 class="mt-3 text-2xl font-black">{{ $player->exists ? 'Edit data pemain' : 'Tambah pemain' }}</h1><p class="text-sm text-slate-500">Tim: {{ $team->name }}</p>
    <form method="POST" action="{{ $player->exists ? route('coach.players.update', $player) : route('coach.players.store') }}" enctype="multipart/form-data" class="mt-5 grid gap-4 sm:grid-cols-2">
        @csrf @if($player->exists) @method('PUT') @endif
        <label class="text-sm font-semibold sm:col-span-2">Nama lengkap<input name="name" value="{{ old('name', $player->name) }}" required class="mt-1 w-full rounded-lg border-slate-300"></label>
        <label class="text-sm font-semibold">Nomor punggung<input type="number" min="0" max="999" name="jersey_number" value="{{ old('jersey_number', $player->jersey_number) }}" required class="mt-1 w-full rounded-lg border-slate-300"></label>
        <label class="text-sm font-semibold">Posisi<input name="position" value="{{ old('position', $player->position) }}" required placeholder="Contoh: Kiper, Pivot, Bek" class="mt-1 w-full rounded-lg border-slate-300"></label>
        <label class="text-sm font-semibold">Tanggal lahir<input type="date" name="birth_date" value="{{ old('birth_date', $player->birth_date?->format('Y-m-d')) }}" required class="mt-1 w-full rounded-lg border-slate-300"></label>
        <label class="text-sm font-semibold">KTP / kartu pelajar<input type="file" name="identity_document" accept=".pdf,.jpg,.jpeg,.png" class="mt-1 block w-full text-sm"></label>
        <p class="text-xs text-slate-500 sm:col-span-2">Format PDF/JPG/PNG, maks. 10 MB. Kosongkan jika dokumen tidak diganti.</p>
        <div><button class="rounded-lg bg-emerald-700 px-5 py-3 font-bold text-white">Simpan Pemain</button></div>
    </form>
</div>
@endsection
