@extends('layouts.app')
@section('title', 'Penghargaan Pemain — Arena')
@section('content')
<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-sm font-bold uppercase tracking-wider text-amber-700">Administrasi kompetisi</p>
        <h1 class="text-3xl font-black">Penghargaan pemain</h1>
        <p class="mt-1 text-sm text-slate-600">{{ $tournament->name }}</p>
    </div>
    <a href="{{ route('admin.tournaments.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold">Kembali ke turnamen</a>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-[minmax(260px,.8fr)_minmax(0,1.2fr)]">
    <section class="h-fit rounded-2xl border border-blue-100 bg-white p-5 shadow-sm">
        <h2 class="text-xl font-black">Buat penghargaan</h2>
        <p class="mt-1 text-sm text-slate-500">Tentukan kategori penghargaan dan pemain penerimanya.</p>
        <form method="POST" action="{{ route('admin.tournaments.awards.store', $tournament) }}" class="mt-5 space-y-4">
            @csrf
            <div>
                <label for="name" class="mb-1 block text-sm font-bold">Nama penghargaan</label>
                <input id="name" name="name" value="{{ old('name') }}" maxlength="120" required class="w-full rounded-lg border-slate-300 text-sm focus:border-arena-500 focus:ring-arena-500" placeholder="Contoh: Pemain Terbaik">
            </div>
            <div>
                <label for="player_id" class="mb-1 block text-sm font-bold">Pemain penerima</label>
                <select id="player_id" name="player_id" required class="w-full rounded-lg border-slate-300 text-sm focus:border-arena-500 focus:ring-arena-500">
                    <option value="">Pilih pemain</option>
                    @foreach($players as $player)
                        <option value="{{ $player->id }}" @selected((string) old('player_id') === (string) $player->id)>{{ $player->name }} · {{ $player->team->name }}</option>
                    @endforeach
                </select>
                @if($players->isEmpty())
                    <p class="mt-1 text-xs text-amber-700">Belum ada pemain dari tim dengan pendaftaran yang disetujui.</p>
                @endif
            </div>
            <div>
                <label for="description" class="mb-1 block text-sm font-bold">Keterangan <span class="font-normal text-slate-500">(opsional)</span></label>
                <textarea id="description" name="description" rows="3" maxlength="2000" class="w-full rounded-lg border-slate-300 text-sm focus:border-arena-500 focus:ring-arena-500" placeholder="Alasan atau catatan penghargaan">{{ old('description') }}</textarea>
            </div>
            <button type="submit" @disabled($players->isEmpty()) class="w-full rounded-lg bg-arena-700 px-4 py-2.5 font-bold text-white transition hover:bg-arena-800 disabled:cursor-not-allowed disabled:opacity-50">Simpan penghargaan</button>
        </form>
    </section>

    <section>
        <div class="mb-3 flex items-end justify-between gap-3">
            <div>
                <h2 class="text-xl font-black">Daftar penghargaan</h2>
                <p class="text-sm text-slate-500">{{ $awards->count() }} penghargaan tercatat</p>
            </div>
        </div>
        <div class="space-y-3">
            @forelse($awards as $award)
                @php($isEditing = (string) old('award_id') === (string) $award->id)
                <article class="rounded-2xl border border-blue-100 bg-white p-4 shadow-sm sm:p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-amber-700">Penghargaan pemain</p>
                            <h3 class="mt-1 text-lg font-black">{{ $award->name }}</h3>
                            <p class="mt-1 text-sm text-slate-600">{{ $award->player->name }} · {{ $award->player->team->name }}</p>
                            @if($award->description)
                                <p class="mt-2 text-sm text-slate-500">{{ $award->description }}</p>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('admin.tournaments.awards.destroy', [$tournament, $award]) }}" onsubmit="return confirm('Hapus penghargaan ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg border border-red-200 px-3 py-2 text-sm font-bold text-red-700 transition hover:bg-red-50">Hapus</button>
                        </form>
                    </div>
                    <details class="mt-4 border-t border-slate-100 pt-3" @if($isEditing) open @endif>
                        <summary class="cursor-pointer text-sm font-bold text-arena-700">Edit penghargaan</summary>
                        <form method="POST" action="{{ route('admin.tournaments.awards.update', [$tournament, $award]) }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="award_id" value="{{ $award->id }}">
                            <div>
                                <label for="award-name-{{ $award->id }}" class="mb-1 block text-xs font-bold">Nama penghargaan</label>
                                <input id="award-name-{{ $award->id }}" name="name" value="{{ $isEditing ? old('name', $award->name) : $award->name }}" maxlength="120" required class="w-full rounded-lg border-slate-300 text-sm focus:border-arena-500 focus:ring-arena-500">
                            </div>
                            <div>
                                <label for="award-player-{{ $award->id }}" class="mb-1 block text-xs font-bold">Pemain penerima</label>
                                <select id="award-player-{{ $award->id }}" name="player_id" required class="w-full rounded-lg border-slate-300 text-sm focus:border-arena-500 focus:ring-arena-500">
                                    @foreach($players as $player)
                                        <option value="{{ $player->id }}" @selected((string) ($isEditing ? old('player_id', $award->player_id) : $award->player_id) === (string) $player->id)>{{ $player->name }} · {{ $player->team->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label for="award-description-{{ $award->id }}" class="mb-1 block text-xs font-bold">Keterangan</label>
                                <textarea id="award-description-{{ $award->id }}" name="description" rows="2" maxlength="2000" class="w-full rounded-lg border-slate-300 text-sm focus:border-arena-500 focus:ring-arena-500">{{ $isEditing ? old('description', $award->description) : $award->description }}</textarea>
                            </div>
                            <div class="sm:col-span-2">
                                <button type="submit" class="rounded-lg bg-arena-700 px-4 py-2 text-sm font-bold text-white transition hover:bg-arena-800">Simpan perubahan</button>
                            </div>
                        </form>
                    </details>
                </article>
            @empty
                <p class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-sm text-slate-500">Belum ada penghargaan untuk kompetisi ini.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
