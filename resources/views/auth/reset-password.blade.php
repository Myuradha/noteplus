{{-- resources/views/auth/reset-password.blade.php --}}
@extends('auth.layout')
@section('title', 'Atur Sandi Baru')
@section('heading', 'Buat Kata Sandi Baru')

@section('content')
<form method="POST" action="{{ route('password.update') }}" class="space-y-4">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
        <input type="email" name="email" value="{{ old('email', $email) }}" required
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
    </div>
    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Kata Sandi Baru (min. 8 karakter)</label>
        <input type="password" name="password" minlength="8" required
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
    </div>
    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Konfirmasi Kata Sandi Baru</label>
        <input type="password" name="password_confirmation" minlength="8" required
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
    </div>
    <button type="submit" class="w-full rounded-lg bg-slate-900 text-white py-2.5 text-sm font-medium hover:bg-slate-800">
        Simpan Kata Sandi
    </button>
</form>
@endsection