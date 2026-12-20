@extends('layouts.app')
@section('title', 'Daftar — Arena')
@section('content')
<div class="mx-auto max-w-2xl rounded-3xl border border-slate-200 bg-white p-6 shadow-xl shadow-arena-950/10 sm:p-9">
    <p class="text-sm font-bold uppercase tracking-wider text-arena-700">Bergabung di Arena</p>
    <h1 class="mt-1 text-3xl font-black text-slate-950">Buat akun</h1>
    <p class="mt-2 text-sm leading-6 text-slate-600">Pilih peran yang sesuai. Regular User menjelajahi web, Coach mengelola squad, dan Broadcaster mengelola kompetisinya.</p>

    <form method="POST" action="{{ route('register.store') }}" class="mt-7 space-y-5">
        @csrf
        <fieldset>
            <legend class="mb-2 text-sm font-bold text-slate-800">Daftar sebagai</legend>
            <div class="grid gap-3 lg:grid-cols-3">
                <label class="flex cursor-pointer gap-3 rounded-xl border-2 border-slate-200 p-4 transition has-checked:border-arena-600 has-checked:bg-arena-50 focus-within:ring-4 focus-within:ring-arena-100">
                    <input type="radio" name="role" value="user" @checked(old('role') === 'user') required class="mt-1 size-4 accent-arena-700">
                    <span><span class="block font-black text-slate-900">Regular User</span><span class="mt-1 block text-xs leading-5 text-slate-600">Jelajahi livescore, turnamen, dan tim.</span></span>
                </label>
                <label class="flex cursor-pointer gap-3 rounded-xl border-2 border-slate-200 p-4 transition has-checked:border-arena-600 has-checked:bg-arena-50 focus-within:ring-4 focus-within:ring-arena-100">
                    <input type="radio" name="role" value="coach" @checked(old('role', 'coach') === 'coach') required class="mt-1 size-4 accent-arena-700">
                    <span><span class="block font-black text-slate-900">Coach</span><span class="mt-1 block text-xs leading-5 text-slate-600">Daftarkan squad dan kelola pemain.</span></span>
                </label>
                <label class="flex cursor-pointer gap-3 rounded-xl border-2 border-slate-200 p-4 transition has-checked:border-arena-600 has-checked:bg-arena-50 focus-within:ring-4 focus-within:ring-arena-100">
                    <input type="radio" name="role" value="broadcaster" @checked(old('role') === 'broadcaster') required class="mt-1 size-4 accent-arena-700">
                    <span><span class="block font-black text-slate-900">Broadcaster / Pengelola acara</span><span class="mt-1 block text-xs leading-5 text-slate-600">Ajukan kompetisi, setujui peserta, dan perbarui skor.</span></span>
                </label>
            </div>
        </fieldset>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="name" class="block text-sm font-bold text-slate-800">Nama lengkap</label>
                <input id="name" name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name" placeholder="Nama Anda" class="mt-2 block min-h-12 w-full rounded-xl border-2 border-slate-300 px-4 text-base outline-none transition placeholder:text-slate-400 focus:border-arena-600 focus:ring-4 focus:ring-arena-100">
            </div>
            <div class="sm:col-span-2">
                <label for="email" class="block text-sm font-bold text-slate-800">Email (digunakan untuk login)</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" placeholder="nama@contoh.com" class="mt-2 block min-h-12 w-full rounded-xl border-2 border-slate-300 px-4 text-base outline-none transition placeholder:text-slate-400 focus:border-arena-600 focus:ring-4 focus:ring-arena-100">
            </div>
            <div>
                <label for="password" class="block text-sm font-bold text-slate-800">Kata sandi</label>
                <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter" class="mt-2 block min-h-12 w-full rounded-xl border-2 border-slate-300 px-4 text-base outline-none transition placeholder:text-slate-400 focus:border-arena-600 focus:ring-4 focus:ring-arena-100">
            </div>
            <div>
                <label for="password_confirmation" class="block text-sm font-bold text-slate-800">Ulangi kata sandi</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" placeholder="Ketik ulang kata sandi" class="mt-2 block min-h-12 w-full rounded-xl border-2 border-slate-300 px-4 text-base outline-none transition placeholder:text-slate-400 focus:border-arena-600 focus:ring-4 focus:ring-arena-100">
            </div>
        </div>

        <button type="submit" class="min-h-12 w-full rounded-xl bg-arena-700 px-5 py-3 font-black text-white shadow-lg shadow-arena-900/20 transition hover:bg-arena-800 focus:outline-none focus:ring-4 focus:ring-arena-200">Buat akun Arena</button>
    </form>
</div>
@endsection
