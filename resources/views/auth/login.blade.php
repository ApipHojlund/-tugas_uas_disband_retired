@extends('layouts.app')
@section('title', 'Masuk — Arena')
@section('content')
<div class="mx-auto max-w-md rounded-2xl border border-slate-200 bg-white p-7 shadow-sm">
    <p class="text-sm font-bold uppercase tracking-wider text-emerald-700">Selamat datang</p><h1 class="mt-1 text-3xl font-black">Masuk ke Arena</h1>
    <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">@csrf
        <label class="block text-sm font-semibold">Email<input name="email" type="email" value="{{ old('email') }}" required autofocus class="mt-1 w-full rounded-lg border-slate-300"></label>
        <label class="block text-sm font-semibold">Kata sandi<input name="password" type="password" required class="mt-1 w-full rounded-lg border-slate-300"></label>
        <label class="flex items-center gap-2 text-sm"><input name="remember" type="checkbox" value="1"> Ingat saya</label>
        <button class="w-full rounded-lg bg-emerald-700 px-4 py-3 font-bold text-white">Masuk</button>
    </form>
    <p class="mt-5 text-sm text-slate-600">Belum punya akun coach? <a class="font-bold text-emerald-700" href="{{ route('register') }}">Daftar</a></p>
</div>
@endsection
