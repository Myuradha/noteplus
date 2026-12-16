@extends('auth.layout')
@section('title', 'Reset Kata Sandi')
@section('heading', 'Buat Kata Sandi Baru')

@section('content')
<form method="POST" action="{{ route('password.update') }}" class="space-y-4">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div>
        <label class="block text-xs font-medium text-slate-700 mb-1.5">Email</label>
        <input type="email" name="email" value="{{ old('email', $email) }}" required
               class="w-full rounded-md border border-slate-200 bg-slate-100/80 px-3.5 py-2.5 text-sm">
    </div>
    <div>
        <label class="block text-xs font-medium text-slate-700 mb-1.5">Kata Sandi Baru</label>
        <input type="password" name="password" minlength="8" required
               class="w-full rounded-md border border-slate-200 bg-slate-100/80 px-3.5 py-2.5 text-sm">
    </div>
    <div>
        <label class="block text-xs font-medium text-slate-700 mb-1.5">Konfirmasi Kata Sandi</label>
        <input type="password" name="password_confirmation" minlength="8" required
               class="w-full rounded-md border border-slate-200 bg-slate-100/80 px-3.5 py-2.5 text-sm">
    </div>
    <button type="submit" class="w-full rounded-full bg-[#1B2B44] py-2.5 text-sm font-medium text-white hover:bg-[#142033]">
        Simpan Kata Sandi
    </button>
</form>
@endsection
