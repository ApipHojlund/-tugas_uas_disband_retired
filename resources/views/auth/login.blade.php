@extends('layouts.app')
@section('title', 'Masuk — Arena')
@section('content')
<div class="mx-auto grid max-w-4xl overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl shadow-arena-950/10 md:grid-cols-[.9fr_1.1fr]">
    <section class="stadium-pattern flex min-h-56 flex-col justify-between p-7 text-white sm:p-9">
        <div>
            <p class="text-xs font-black uppercase tracking-[.2em] text-cyan-200">Arena Sports</p>
            <h1 class="mt-4 text-3xl font-black leading-tight sm:text-4xl">Satu akun.<br>Semua aksi.</h1>
            <p class="mt-3 max-w-sm text-sm leading-6 text-blue-100">Masuk untuk mengelola tim, mengajukan kompetisi, atau memperbarui skor pertandingan.</p>
        </div>
        <p class="mt-8 text-xs font-semibold uppercase tracking-widest text-blue-200">Official match center</p>
    </section>

    <section class="p-6 sm:p-9">
        <p class="text-sm font-bold uppercase tracking-wider text-arena-700">Selamat datang kembali</p>
        <h2 class="mt-1 text-2xl font-black text-slate-950 sm:text-3xl">Masuk ke Arena</h2>
        <p class="mt-2 text-sm text-slate-600">Gunakan email akun yang Anda daftarkan.</p>

        <form method="POST" action="{{ route('login.store') }}" class="mt-7 space-y-5">
            @csrf
            <div>
                <label for="email" class="block text-sm font-bold text-slate-800">Username / Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@contoh.com" autocomplete="username" required autofocus aria-describedby="email-help" class="mt-2 block min-h-12 w-full rounded-xl border-2 border-slate-300 bg-white px-4 text-base text-slate-950 outline-none transition placeholder:text-slate-400 focus:border-arena-600 focus:ring-4 focus:ring-arena-100">
                <p id="email-help" class="mt-1.5 text-xs text-slate-500">Masukkan alamat email akun Anda sebagai username.</p>
            </div>
            <div>
                <label for="password" class="block text-sm font-bold text-slate-800">Kata sandi (Password)</label>
                <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required class="mt-2 block min-h-12 w-full rounded-xl border-2 border-slate-300 bg-white px-4 text-base text-slate-950 outline-none transition placeholder:text-slate-400 focus:border-arena-600 focus:ring-4 focus:ring-arena-100">
            </div>
            <label for="remember" class="flex w-fit cursor-pointer items-center gap-3 text-sm font-medium text-slate-700">
                <input id="remember" name="remember" type="checkbox" value="1" class="size-4 rounded border-slate-300 text-arena-700 focus:ring-arena-600">
                Ingat saya
            </label>
            <button type="submit" class="min-h-12 w-full rounded-xl bg-arena-700 px-5 py-3 font-black text-white shadow-lg shadow-arena-900/20 transition hover:bg-arena-800 focus:outline-none focus:ring-4 focus:ring-arena-200">Masuk</button>
        </form>

        <p class="mt-6 border-t border-slate-100 pt-5 text-sm text-slate-600">Belum punya akun? <a class="font-bold text-arena-700 underline decoration-arena-300 underline-offset-4 hover:text-arena-950" href="{{ route('register') }}">Daftar sebagai Coach atau Broadcaster</a></p>
    </section>
</div>
@endsection
