@extends('layouts.app')
@section('title', 'Kompetisi Saya — Arena')
@section('content')
<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-xs font-black uppercase tracking-[.2em] text-arena-700">Pengelola acara</p>
        <h1 class="mt-1 text-3xl font-black text-slate-950">Kompetisi Saya</h1>
        <p class="mt-2 text-sm text-slate-600">Ajukan acara, tinjau pendaftaran squad, lalu kelola skor pertandingan.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('livescore.index') }}" class="inline-flex min-h-11 items-center rounded-xl border border-arena-200 bg-white px-4 py-2.5 text-sm font-bold text-arena-800 transition hover:bg-arena-50">Lihat tampilan publik</a>
        <a href="{{ route('broadcaster.tournaments.create') }}" class="inline-flex min-h-11 items-center rounded-xl bg-arena-700 px-5 py-2.5 font-black text-white shadow-md transition hover:bg-arena-800">+ Ajukan kompetisi</a>
    </div>
</div>

<div class="mt-6 space-y-5">
    @forelse($tournaments as $tournament)
        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 p-5 sm:p-6">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-black uppercase tracking-wide text-arena-800">{{ $tournament->sport_type === 'futsal' ? 'Futsal' : 'Sepak bola' }}</span>
                        <span @class([
                            'rounded-full px-3 py-1 text-xs font-black uppercase tracking-wide',
                            'bg-amber-100 text-amber-900' => $tournament->approval_status === 'pending',
                            'bg-emerald-100 text-emerald-900' => $tournament->approval_status === 'approved',
                            'bg-red-100 text-red-900' => $tournament->approval_status === 'rejected',
                        ])>
                            {{ ['pending' => 'Menunggu admin', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$tournament->approval_status] }}
                        </span>
                    </div>
                    <h2 class="mt-3 text-xl font-black text-slate-950">{{ $tournament->name }}</h2>
                    <p class="mt-1 text-sm text-slate-600">{{ $tournament->format === 'league' ? 'Format liga' : 'Format gugur' }} · {{ $tournament->registrations_count }} squad terdaftar · {{ $tournament->matches_count }} pertandingan</p>
                </div>
                @if($tournament->approval_status === 'approved')
                    <a href="{{ route('broadcaster.matches.index') }}" class="inline-flex min-h-10 items-center rounded-lg border border-arena-200 px-4 py-2 text-sm font-bold text-arena-800 transition hover:bg-arena-50">Kelola pertandingan & skor</a>
                @endif
            </div>

            @if($tournament->description)
                <p class="px-5 pt-4 text-sm leading-6 text-slate-600 sm:px-6">{{ $tournament->description }}</p>
            @endif

            @if($tournament->approval_status === 'approved')
                <div class="p-5 sm:p-6">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="font-black text-slate-900">Pendaftaran squad</h3>
                        <a href="{{ route('tournaments.show', ['tournament' => $tournament->slug]) }}" class="text-sm font-bold text-arena-700 underline underline-offset-4">Lihat halaman kompetisi</a>
                    </div>
                    <div class="mt-3 divide-y divide-slate-100">
                        @forelse($tournament->registrations as $registration)
                            <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                                <div>
                                    <p class="font-bold text-slate-900">{{ $registration->team->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $registration->team->sport_type === 'futsal' ? 'Futsal' : 'Sepak bola' }} · Lisensi {{ $registration->team->license_status }} · Status: {{ ucfirst($registration->status) }}</p>
                                </div>
                                @if($registration->status === 'pending')
                                    <div class="flex gap-2">
                                        <form method="POST" action="{{ route('broadcaster.registrations.approve', $registration) }}">
                                            @csrf
                                            <button class="min-h-10 rounded-lg bg-emerald-700 px-3 py-2 text-sm font-bold text-white transition hover:bg-emerald-800">Setujui squad</button>
                                        </form>
                                        <form method="POST" action="{{ route('broadcaster.registrations.reject', $registration) }}">
                                            @csrf
                                            <button class="min-h-10 rounded-lg border border-red-200 px-3 py-2 text-sm font-bold text-red-700 transition hover:bg-red-50">Tolak</button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        @empty
                            <p class="py-4 text-sm text-slate-500">Belum ada squad yang mendaftar.</p>
                        @endforelse
                    </div>
                </div>
            @elseif($tournament->approval_status === 'pending')
                <p class="p-5 text-sm text-amber-900 sm:px-6">Kompetisi baru dapat ditemukan coach setelah disetujui admin.</p>
            @else
                <p class="p-5 text-sm text-red-800 sm:px-6">Pengajuan ini belum disetujui. Hubungi admin untuk informasi lebih lanjut.</p>
            @endif
        </article>
    @empty
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center">
            <h2 class="text-lg font-black text-slate-900">Belum ada kompetisi</h2>
            <p class="mt-2 text-sm text-slate-600">Kirim pengajuan pertama Anda. Admin akan meninjaunya sebelum coach dapat mendaftarkan squad.</p>
            <a href="{{ route('broadcaster.tournaments.create') }}" class="mt-5 inline-flex min-h-11 items-center rounded-xl bg-arena-700 px-5 py-2.5 font-bold text-white hover:bg-arena-800">Ajukan kompetisi</a>
        </div>
    @endforelse
</div>
<div class="mt-6">{{ $tournaments->links() }}</div>
@endsection
