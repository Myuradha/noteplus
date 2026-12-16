@extends('auth.layout')
@section('title', 'Lupa Kata Sandi')
@section('heading', 'Lupa Kata Sandi')
@section('subheading', 'Masukkan email akun Anda untuk menerima tautan reset.')

@section('content')
@if (session('status'))
    <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs text-emerald-700">
        {{ session('status') }}
    </div>
@endif

<form method="POST" action="{{ route('password.email') }}" class="space-y-4">
    @csrf
    <div>
        <label for="email" class="block text-xs font-medium text-slate-700 mb-1.5">Email address</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
               class="w-full rounded-md border border-slate-200 bg-slate-100/80 px-3.5 py-2.5 text-sm">
    </div>
    <button type="submit" class="w-full rounded-full bg-[#1B2B44] py-2.5 text-sm font-medium text-white hover:bg-[#142033]">
        Kirim Tautan Reset
    </button>
    <p class="pt-2 text-center text-xs text-slate-500">
        <a href="{{ route('login') }}" class="font-semibold text-slate-900 hover:underline">Kembali ke Login</a>
    </p>
</form>
@endsection
