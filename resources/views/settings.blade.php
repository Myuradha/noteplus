<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pengaturan — Noteplus</title>
    <script>if ("{{ auth()->user()->theme_pref }}" === 'dark') document.documentElement.classList.add('dark');</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-slate-50 dark:bg-slate-900 text-slate-900 dark:text-slate-100 p-6">
    <div class="max-w-2xl mx-auto space-y-6" x-data="{
    name: @js(auth()->user()->name),
    email: @js(auth()->user()->email),
    theme: @js(auth()->user()->theme_pref),
    current_password: '', password: '', password_confirmation: '', delete_password: '',
    msg: '',
    async req(url, method, body) {
        const res = await fetch(url, {
            method, credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            body: JSON.stringify(body)
        });
        return { ok: res.ok, data: await res.json().catch(() => ({})) };
    },
    async saveProfile() {
        const { ok, data } = await this.req('/api/v1/settings/profile', 'PATCH', { name: this.name, email: this.email });
        this.msg = ok ? 'Profil diperbarui.' : (data.message || 'Gagal memperbarui profil.');
    },
    async toggleTheme() {
        this.theme = this.theme === 'dark' ? 'light' : 'dark';
        document.documentElement.classList.toggle('dark', this.theme === 'dark');
        await this.req('/api/v1/settings/theme', 'PATCH', { theme_pref: this.theme });
    },
    async savePassword() {
        const { ok, data } = await this.req('/api/v1/settings/password', 'PATCH', {
            current_password: this.current_password, password: this.password, password_confirmation: this.password_confirmation
        });
        this.msg = ok ? 'Kata sandi diperbarui.' : (data.message || 'Gagal mengganti kata sandi.');
    },
    async deleteAccount() {
        if (!confirm('Hapus akun permanen beserta seluruh catatan?')) return;
        const { ok, data } = await this.req('/api/v1/settings/account', 'DELETE', { password: this.delete_password });
        if (ok) window.location.href = '/login'; else this.msg = data.message || 'Password salah.';
    }
}">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-bold">Pengaturan Akun</h1>
            <a href="{{ route('workspace') }}" class="text-xs underline">← Kembali ke Workspace</a>
        </div>

        <p x-show="msg" x-text="msg" class="rounded-lg bg-slate-200 dark:bg-slate-800 px-3 py-2 text-xs"></p>

        <section
            class="rounded-xl bg-white dark:bg-slate-800 p-5 border border-slate-200 dark:border-slate-700 space-y-3">
            <h2 class="text-sm font-bold">Tampilan</h2>
            <button @click="toggleTheme()" class="rounded-lg border px-3 py-1.5 text-xs">
                Mode Saat Ini: <strong x-text="theme === 'dark' ? 'Gelap (Dark)' : 'Terang (Light)'"></strong> — Klik
                untuk Ganti
            </button>
        </section>

        <section
            class="rounded-xl bg-white dark:bg-slate-800 p-5 border border-slate-200 dark:border-slate-700 space-y-3">
            <h2 class="text-sm font-bold">Profil</h2>
            <input x-model="name" class="w-full rounded border px-3 py-2 text-sm dark:bg-slate-900" placeholder="Nama">
            <input x-model="email" type="email" class="w-full rounded border px-3 py-2 text-sm dark:bg-slate-900"
                placeholder="Email">
            <button @click="saveProfile()" class="rounded-lg bg-slate-900 text-white px-4 py-2 text-xs">Simpan
                Profil</button>
        </section>

        <section
            class="rounded-xl bg-white dark:bg-slate-800 p-5 border border-slate-200 dark:border-slate-700 space-y-3">
            <h2 class="text-sm font-bold">Ganti Kata Sandi</h2>
            <input x-model="current_password" type="password"
                class="w-full rounded border px-3 py-2 text-sm dark:bg-slate-900" placeholder="Kata sandi saat ini">
            <input x-model="password" type="password" class="w-full rounded border px-3 py-2 text-sm dark:bg-slate-900"
                placeholder="Kata sandi baru">
            <input x-model="password_confirmation" type="password"
                class="w-full rounded border px-3 py-2 text-sm dark:bg-slate-900"
                placeholder="Konfirmasi kata sandi baru">
            <button @click="savePassword()" class="rounded-lg bg-slate-900 text-white px-4 py-2 text-xs">Ubah Kata
                Sandi</button>
        </section>

        <section class="rounded-xl bg-white dark:bg-slate-800 p-5 border border-rose-200 space-y-3">
            <h2 class="text-sm font-bold text-rose-600">Hapus Akun</h2>
            <input x-model="delete_password" type="password"
                class="w-full rounded border px-3 py-2 text-sm dark:bg-slate-900" placeholder="Konfirmasi kata sandi">
            <button @click="deleteAccount()" class="rounded-lg bg-rose-600 text-white px-4 py-2 text-xs">Hapus Akun
                Permanen</button>
        </section>
    </div>
</body>

</html>