@extends('layouts.app')
@section('title', 'Kelola Turnamen — Arena')
@section('content')
<div class="flex flex-wrap items-end justify-between gap-4"><div><p class="text-sm font-bold uppercase tracking-wider text-emerald-700">Administrasi</p><h1 class="text-3xl font-black">Manajemen Turnamen</h1></div><a href="{{ route('admin.tournaments.create') }}" class="rounded-lg bg-emerald-700 px-4 py-2.5 font-bold text-white">+ Buat Turnamen</a></div>
<div class="mt-6 space-y-4">
    @forelse($tournaments as $tournament)
        <article class="rounded-2xl border border-slate-200 bg-white p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div><p class="text-xs font-bold uppercase text-slate-500">{{ $tournament->sport_type }} · {{ $tournament->format }} · {{ $tournament->status }}</p><h2 class="text-xl font-black">{{ $tournament->name }}</h2><p class="text-sm text-slate-500">{{ $tournament->registrations_count }} pendaftaran @if($tournament->require_licensed_team)· Tim berlisensi wajib @endif</p></div>
                <div class="flex flex-wrap gap-2"><a href="{{ route('admin.tournaments.awards.index', $tournament) }}" class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm font-bold text-amber-800">Penghargaan</a><a href="{{ route('admin.tournaments.edit', $tournament) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-bold">Edit</a><form method="POST" action="{{ route('admin.tournaments.destroy', $tournament) }}" onsubmit="return confirm('Hapus turnamen dan data terkait?')">@csrf @method('DELETE')<button class="rounded-lg border border-red-200 px-3 py-2 text-sm font-bold text-red-700">Hapus</button></form></div>
            </div>
            @if($tournament->registrations->isNotEmpty())
                <div class="mt-4 border-t border-slate-100 pt-3"><h3 class="text-sm font-bold">Pendaftaran peserta</h3>
                    <div class="mt-2 divide-y divide-slate-100">
                        @foreach($tournament->registrations as $registration)
                            <div class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm">
                                <span><strong>{{ $registration->team->name }}</strong> · {{ $registration->status }} · Lisensi {{ $registration->team->license_status }}</span>
                                <div class="flex gap-2">
                                    @if($registration->status !== 'approved')<form method="POST" action="{{ route('admin.registrations.approve', $registration) }}">@csrf<button class="font-bold text-emerald-700">Setujui</button></form>@endif
                                    @if($registration->status !== 'rejected')<form method="POST" action="{{ route('admin.registrations.reject', $registration) }}">@csrf<button class="font-bold text-red-700">Tolak</button></form>@endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </article>
    @empty <p class="rounded-2xl bg-white p-6 text-slate-500">Belum ada turnamen.</p>@endforelse
</div>
<div class="mt-6">{{ $tournaments->links() }}</div>
@endsection
