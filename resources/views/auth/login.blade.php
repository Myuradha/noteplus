@extends('auth.layout')
@section('title', 'Login')
@section('heading', 'Login ke Noteplus')
@section('subheading', 'Enter your details to sign in to your account.')

@section('content')
<form method="POST" action="{{ route('login') }}" class="space-y-4">
    @csrf

    <div>
        <label for="email" class="block text-xs font-medium text-slate-700 mb-1.5">Email address</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}"
               placeholder="you@example.com" required autofocus
               class="w-full rounded-md border border-slate-200 bg-slate-100/80 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-400 focus:bg-white focus:outline-none">
    </div>

    <div x-data="{ show: false }">
        <label for="password" class="block text-xs font-medium text-slate-700 mb-1.5">Password</label>
        <div class="relative">
            <input id="password" :type="show ? 'text' : 'password'" name="password"
                   placeholder="Enter your password" required
                   class="w-full rounded-md border border-slate-200 bg-slate-100/80 px-3.5 py-2.5 pr-10 text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-400 focus:bg-white focus:outline-none">
            <button type="button" @click="show = !show" tabindex="-1"
                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs text-slate-500">
                <span x-text="show ? 'Sembunyi' : 'Lihat'"></span>
            </button>
        </div>
        <div class="text-right">
            <a href="{{ route('password.request') }}" class="text-xs text-slate-500 hover:text-slate-900">
                Lupa kata sandi?
            </a>
        </div>
    </div>

    <div class="pt-2">
        <button type="submit"
                class="w-full rounded-full bg-[#1B2B44] py-2.5 text-sm font-medium text-white hover:bg-[#142033] transition-colors cursor-pointer">
            Log in
        </button>
    </div>

    <p class="pt-2 text-center text-xs text-slate-500">
        Belum punya akun?
        <a href="{{ route('register') }}" class="font-semibold text-slate-900 hover:underline">Buat Akun</a>
    </p>
</form>
@endsection
