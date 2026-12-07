@extends('layouts.app')
@section('title', 'Daftar Coach — Arena')
@section('content')
<div class="mx-auto max-w-md rounded-2xl border border-slate-200 bg-white p-7 shadow-sm">
    <p class="text-sm font-bold uppercase tracking-wider text-emerald-700">Akun coach</p><h1 class="mt-1 text-3xl font-black">Buat akun</h1>
    <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-4">@csrf
        <label class="block text-sm font-semibold">Nama<input name="name" value="{{ old('name') }}" required maxlength="120" class="mt-1 w-full rounded-lg border-slate-300"></label>
        <label class="block text-sm font-semibold">Email<input name="email" type="email" value="{{ old('email') }}" required class="mt-1 w-full rounded-lg border-slate-300"></label>
        <label class="block text-sm font-semibold">Kata sandi<input name="password" type="password" required minlength="8" class="mt-1 w-full rounded-lg border-slate-300"></label>
        <label class="block text-sm font-semibold">Ulangi kata sandi<input name="password_confirmation" type="password" required class="mt-1 w-full rounded-lg border-slate-300"></label>
        <button class="w-full rounded-lg bg-emerald-700 px-4 py-3 font-bold text-white">Daftar sebagai Coach</button>
    </form>
</div>
@endsection
