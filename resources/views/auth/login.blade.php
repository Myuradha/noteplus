@extends('auth.layout')
@section('title', 'Masuk')
@section('heading', 'Masuk ke Akun Anda')

@section('content')
<form method="POST" action="{{ route('login') }}" class="space-y-4">
    @csrf
    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
        <input type="email" name="email" value="{{ old('email') }}" required autofocus
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
    </div>
    <div>
        <div class="flex items-center justify-between mb-1">
            <label class="text-sm font-medium text-slate-700">Kata Sandi</label>
            <a href="{{ route('password.request') }}" class="text-xs text-slate-600 hover:text-slate-900 underline">Lupa sandi?</a>
        </div>
        <input type="password" name="password" required
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
    </div>
    <label class="flex items-center gap-2 text-sm text-slate-600">
        <input type="checkbox" name="remember" class="rounded border-slate-300"> Ingat saya
    </label>
    <button type="submit" class="w-full rounded-lg bg-slate-900 text-white py-2.5 text-sm font-medium hover:bg-slate-800">
        Masuk
    </button>
    <p class="text-center text-sm text-slate-600">
        Belum punya akun? <a href="{{ route('register') }}" class="font-medium text-slate-900 underline">Daftar</a>
    </p>
</form>
@endsection