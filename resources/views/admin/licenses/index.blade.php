@extends('layouts.app')
@section('title', 'Verifikasi Lisensi — Arena')
@section('content')
<p class="text-sm font-bold uppercase tracking-wider text-emerald-700">Persetujuan</p><h1 class="text-3xl font-black">Verifikasi Lisensi Tim</h1>
<p class="mt-2 text-sm text-slate-500">Tinjau dokumen SK/legalitas klub sebelum menyetujui status Licensed.</p>
<div class="mt-6 space-y-4">
    @forelse($teams as $team)
        <article class="rounded-2xl border border-slate-200 bg-white p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div><p class="text-xs font-bold uppercase text-slate-500">{{ $team->sport_type }} · diajukan {{ $team->updated_at->format('d M Y H:i') }}</p><h2 class="mt-1 text-xl font-black">{{ $team->name }}</h2><p class="text-sm text-slate-600">Coach: {{ $team->coach->name }} ({{ $team->coach->email }})</p></div>
                <a href="{{ route('admin.licenses.document', $team) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-bold hover:bg-slate-50">Unduh dokumen</a>
            </div>
            <div class="mt-5 grid gap-4 border-t border-slate-100 pt-4 md:grid-cols-2">
                <form method="POST" action="{{ route('admin.licenses.approve', $team) }}">@csrf
                    <button class="rounded-lg bg-emerald-700 px-4 py-2 font-bold text-white">Approve Lisensi</button>
                </form>
                <form method="POST" action="{{ route('admin.licenses.reject', $team) }}" class="flex flex-col gap-2 sm:flex-row">@csrf
                    <input name="rejection_note" required maxlength="2000" placeholder="Alasan penolakan wajib diisi" class="min-w-0 flex-1 rounded-lg border-slate-300 text-sm">
                    <button class="rounded-lg bg-red-700 px-4 py-2 font-bold text-white">Reject</button>
                </form>
            </div>
        </article>
    @empty <p class="rounded-2xl border border-slate-200 bg-white p-6 text-slate-500">Tidak ada pengajuan lisensi yang menunggu verifikasi.</p>@endforelse
</div>
<div class="mt-6">{{ $teams->links() }}</div>
@endsection
