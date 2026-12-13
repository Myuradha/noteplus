@extends('auth.layout')
@section('title', 'Daftar Akun')
@section('heading', 'Daftar Akun')
@section('subheading', 'Enter your details to create your account.')

@section('content')
<form method="POST" action="{{ route('register') }}" class="space-y-4">
    @csrf

    <div>
        <label for="name" class="block text-xs font-medium text-slate-700 mb-1.5">Username</label>
        <input id="name" type="text" name="name" value="{{ old('name') }}"
               placeholder="username" maxlength="100" required autofocus
               class="w-full rounded-md border border-slate-200 bg-slate-100/80 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-400 focus:bg-white focus:outline-none">
    </div>

    <div>
        <label for="email" class="block text-xs font-medium text-slate-700 mb-1.5">Email address</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}"
               placeholder="you@example.com" required
               class="w-full rounded-md border border-slate-200 bg-slate-100/80 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-400 focus:bg-white focus:outline-none">
    </div>

    <div x-data="{ show: false }">
        <label for="password" class="block text-xs font-medium text-slate-700 mb-1.5">Password</label>
        <div class="relative">
            <input id="password" :type="show ? 'text' : 'password'" name="password"
                   placeholder="Enter your password" minlength="8" required
                   class="w-full rounded-md border border-slate-200 bg-slate-100/80 px-3.5 py-2.5 pr-10 text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-400 focus:bg-white focus:outline-none">
            <button type="button" @click="show = !show" tabindex="-1"
                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs text-slate-500">
                <span x-text="show ? 'Sembunyi' : 'Lihat'"></span>
            </button>
        </div>
    </div>

    <div class="pt-2">
        <button type="submit"
                class="w-full rounded-full bg-[#1B2B44] py-2.5 text-sm font-medium text-white hover:bg-[#142033] transition-colors cursor-pointer">
            Daftar
        </button>
    </div>

    <p class="pt-2 text-center text-xs text-slate-500">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-semibold text-slate-900 hover:underline">Masuk</a>
    </p>
</form>
@endsection
