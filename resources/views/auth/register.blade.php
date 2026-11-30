@extends('auth.layout')
@section('title', 'Daftar')
@section('heading', 'Buat Akun Baru')

@section('content')
<form method="POST" action="{{ route('register') }}" class="space-y-4">
    @csrf
    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap</label>
        <input type="text" name="name" value="{{ old('name') }}" maxlength="100" required autofocus
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
    </div>
    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
        <input type="email" name="email" value="{{ old('email') }}" required
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
    </div>
    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Kata Sandi (min. 8 karakter)</label>
        <input type="password" name="password" minlength="8" required
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
    </div>
    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Konfirmasi Kata Sandi</label>
        <input type="password" name="password_confirmation" minlength="8" required
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
    </div>
    <button type="submit" class="w-full rounded-lg bg-slate-900 text-white py-2.5 text-sm font-medium hover:bg-slate-800">
        Daftar Sekarang
    </button>
    <p class="text-center text-sm text-slate-600">
        Sudah punya akun? <a href="{{ route('login') }}" class="font-medium text-slate-900 underline">Masuk</a>
    </p>
</form>
@endsection