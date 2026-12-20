@extends('layouts.app')
@section('title', 'Kelola Turnamen — Arena')
@section('content')
<div class="flex flex-wrap items-end justify-between gap-4">
    <div><p class="text-xs font-black uppercase tracking-[.2em] text-arena-700">Administrasi</p><h1 class="mt-1 text-3xl font-black text-slate-950">Manajemen Turnamen</h1><p class="mt-2 text-sm text-slate-600">Tinjau kompetisi yang diajukan broadcaster dan kelola kompetisi.</p></div>
    <a href="{{ route('admin.tournaments.create') }}" class="inline-flex min-h-11 items-center rounded-xl bg-arena-700 px-4 py-2.5 font-bold text-white transition hover:bg-arena-800">+ Buat Turnamen</a>
</div>
<div class="mt-6 space-y-4">
    @forelse($tournaments as $tournament)
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="flex flex-wrap gap-2">
                        <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-black uppercase text-arena-800">{{ $tournament->sport_type === 'futsal' ? 'Futsal' : 'Sepak bola' }} · {{ $tournament->format === 'league' ? 'Liga' : 'Gugur' }}</span>
                        <span @class(['rounded-full px-3 py-1 text-xs font-black uppercase', 'bg-amber-100 text-amber-900' => $tournament->approval_status === 'pending', 'bg-emerald-100 text-emerald-900' => $tournament->approval_status === 'approved', 'bg-red-100 text-red-900' => $tournament->approval_status === 'rejected'])>{{ ['pending' => 'Menunggu persetujuan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$tournament->approval_status] }}</span>
                    </div>
                    <h2 class="mt-3 text-xl font-black text-slate-950">{{ $tournament->name }}</h2>
                    <p class="mt-1 text-sm text-slate-600">{{ $tournament->registrations_count }} pendaftaran · Status kompetisi: {{ $tournament->status }} @if($tournament->require_licensed_team)· Wajib tim berlisensi @endif</p>
                    @if($tournament->organizer)<p class="mt-1 text-sm text-slate-600">Broadcaster: <strong>{{ $tournament->organizer->name }}</strong> ({{ $tournament->organizer->email }})</p>@endif
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('admin.tournaments.awards.index', $tournament) }}" class="inline-flex min-h-10 items-center rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm font-bold text-amber-800">Penghargaan</a>
                    @if($tournament->approval_status === 'pending')
                        <form method="POST" action="{{ route('admin.tournaments.approve', $tournament) }}">@csrf<button class="min-h-10 rounded-lg bg-emerald-700 px-3 py-2 text-sm font-bold text-white">Setujui kompetisi</button></form>
                        <form method="POST" action="{{ route('admin.tournaments.reject', $tournament) }}">@csrf<button class="min-h-10 rounded-lg border border-red-200 px-3 py-2 text-sm font-bold text-red-700">Tolak</button></form>
                    @endif
                    <a href="{{ route('admin.tournaments.edit', $tournament) }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 px-3 py-2 text-sm font-bold text-slate-800 hover:bg-slate-50">Edit</a>
                    <form method="POST" action="{{ route('admin.tournaments.destroy', $tournament) }}" onsubmit="return confirm('Hapus turnamen dan data terkait?')">@csrf @method('DELETE')<button class="min-h-10 rounded-lg border border-red-200 px-3 py-2 text-sm font-bold text-red-700 hover:bg-red-50">Hapus</button></form>
                </div>
            </div>
            @if($tournament->registrations->isNotEmpty())
                <div class="mt-5 border-t border-slate-100 pt-4"><h3 class="text-sm font-black text-slate-900">Pendaftaran peserta</h3>
                    <div class="mt-2 divide-y divide-slate-100">
                        @foreach($tournament->registrations as $registration)
                            <div class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                                <span><strong>{{ $registration->team->name }}</strong> · {{ ucfirst($registration->status) }} · Lisensi {{ $registration->team->license_status }}</span>
                                <div class="flex gap-3">
                                    @if($registration->status !== 'approved')<form method="POST" action="{{ route('admin.registrations.approve', $registration) }}">@csrf<button class="font-bold text-emerald-800 underline underline-offset-4">Setujui</button></form>@endif
                                    @if($registration->status !== 'rejected')<form method="POST" action="{{ route('admin.registrations.reject', $registration) }}">@csrf<button class="font-bold text-red-700 underline underline-offset-4">Tolak</button></form>@endif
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
