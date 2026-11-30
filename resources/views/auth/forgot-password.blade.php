{{-- resources/views/auth/forgot-password.blade.php --}}
@extends('auth.layout')
@section('title', 'Lupa Kata Sandi')
@section('heading', 'Reset Kata Sandi')

@section('content')
<form method="POST" action="{{ route('password.email') }}" class="space-y-4">
    @csrf
    <p class="text-sm text-slate-600">Masukkan email terdaftar untuk menerima tautan reset kata sandi (berlaku 60 menit).</p>
    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
        <input type="email" name="email" value="{{ old('email') }}" required autofocus
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
    </div>
    <button type="submit" class="w-full rounded-lg bg-slate-900 text-white py-2.5 text-sm font-medium hover:bg-slate-800">
        Kirim Tautan Reset
    </button>
    <p class="text-center text-sm text-slate-600">
        <a href="{{ route('login') }}" class="underline text-slate-900">Kembali ke halaman masuk</a>
    </p>
</form>
@endsection