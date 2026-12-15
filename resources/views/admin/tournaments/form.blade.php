@extends('layouts.app')
@section('title', ($tournament->exists ? 'Edit' : 'Buat').' Turnamen — Arena')
@section('content')
<div class="mx-auto max-w-3xl rounded-2xl border border-slate-200 bg-white p-7">
    <a class="text-sm font-bold text-emerald-700" href="{{ route('admin.tournaments.index') }}">← Kembali ke turnamen</a>
    <h1 class="mt-3 text-2xl font-black">{{ $tournament->exists ? 'Edit turnamen' : 'Buat turnamen' }}</h1>
    <form method="POST" action="{{ $tournament->exists ? route('admin.tournaments.update', $tournament) : route('admin.tournaments.store') }}" class="mt-5 grid gap-4 sm:grid-cols-2">
        @csrf @if($tournament->exists) @method('PUT') @endif
        <label class="text-sm font-semibold sm:col-span-2">Nama turnamen<input name="name" value="{{ old('name', $tournament->name) }}" required class="mt-1 w-full rounded-lg border-slate-300"></label>
        <label class="text-sm font-semibold">Cabang olahraga<select name="sport_type" required class="mt-1 w-full rounded-lg border-slate-300"><option value="futsal" @selected(old('sport_type', $tournament->sport_type) === 'futsal')>Futsal</option><option value="football" @selected(old('sport_type', $tournament->sport_type) === 'football')>Sepak bola</option></select></label>
        <label class="text-sm font-semibold">Format<select name="format" required class="mt-1 w-full rounded-lg border-slate-300"><option value="league" @selected(old('format', $tournament->format) === 'league')>Liga</option><option value="knockout" @selected(old('format', $tournament->format) === 'knockout')>Gugur</option></select></label>
        <label class="text-sm font-semibold">Penyelenggara<select name="organizer_id" class="mt-1 w-full rounded-lg border-slate-300"><option value="">Pilih penyelenggara</option>@foreach($organizers as $organizer)<option value="{{ $organizer->id }}" @selected((string) old('organizer_id', $tournament->organizer_id ?? auth()->id()) === (string) $organizer->id)>{{ $organizer->name }} ({{ $organizer->role }})</option>@endforeach</select></label>
        <label class="text-sm font-semibold">Status<select name="status" required class="mt-1 w-full rounded-lg border-slate-300">@foreach(['upcoming' => 'Akan datang', 'ongoing' => 'Berjalan', 'completed' => 'Selesai'] as $value => $label)<option value="{{ $value }}" @selected(old('status', $tournament->status ?: 'upcoming') === $value)>{{ $label }}</option>@endforeach</select></label>
        <div class="flex items-center pt-5"><label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="require_licensed_team" value="1" @checked(old('require_licensed_team', $tournament->require_licensed_team))> Wajib tim berlisensi</label></div>
        <label class="text-sm font-semibold">Mulai<input type="datetime-local" name="starts_at" value="{{ old('starts_at', $tournament->starts_at?->format('Y-m-d\TH:i')) }}" class="mt-1 w-full rounded-lg border-slate-300"></label>
        <label class="text-sm font-semibold">Selesai<input type="datetime-local" name="ends_at" value="{{ old('ends_at', $tournament->ends_at?->format('Y-m-d\TH:i')) }}" class="mt-1 w-full rounded-lg border-slate-300"></label>
        <label class="text-sm font-semibold sm:col-span-2">Deskripsi<textarea name="description" rows="4" class="mt-1 w-full rounded-lg border-slate-300">{{ old('description', $tournament->description) }}</textarea></label>
        <label class="text-sm font-semibold sm:col-span-2">Official broadcaster
            <select name="broadcaster_ids[]" multiple size="5" class="mt-1 w-full rounded-lg border-slate-300">
                @foreach($broadcasters as $broadcaster)
                    <option value="{{ $broadcaster->id }}" @selected(in_array((string) $broadcaster->id, array_map('strval', old('broadcaster_ids', $tournament->broadcasters->modelKeys())), true))>{{ $broadcaster->name }} ({{ $broadcaster->role }})</option>
                @endforeach
            </select>
            <span class="mt-1 block text-xs font-normal text-slate-500">Akun yang dipilih hanya dapat mengelola pertandingan di kompetisi ini.</span>
        </label>
        <div><button class="rounded-lg bg-emerald-700 px-5 py-3 font-bold text-white">Simpan Turnamen</button></div>
    </form>
</div>
@endsection
