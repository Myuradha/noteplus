<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin Panel — Noteplus</title>
    <script>if ("{{ auth()->user()->theme_pref }}" === 'dark') document.documentElement.classList.add('dark');</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-slate-50 dark:bg-slate-900 text-slate-900 dark:text-slate-100 p-6">
    <div class="max-w-5xl mx-auto space-y-6" x-data="{
    stats: {}, users: [], q: '', msg: '',
    async init() { await Promise.all([this.loadStats(), this.loadUsers()]); },
    headers() { return { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }; },
    async loadStats() {
        const res = await fetch('/api/v1/admin/stats', { credentials: 'same-origin', headers: this.headers() });
        this.stats = (await res.json()).data || {};
    },
    async loadUsers() {
        const res = await fetch(`/api/v1/admin/users?q=${encodeURIComponent(this.q)}`, { credentials: 'same-origin', headers: this.headers() });
        this.users = (await res.json()).data || [];
    },
    async toggleActive(id) {
        await fetch(`/api/v1/admin/users/${id}/toggle-active`, { method: 'PATCH', credentials: 'same-origin', headers: this.headers() });
        await this.loadUsers();
    },
    async deleteUser(id) {
        if (!confirm('Hapus akun pengguna ini beserta seluruh datanya?')) return;
        await fetch(`/api/v1/admin/users/${id}`, { method: 'DELETE', credentials: 'same-origin', headers: this.headers() });
        await Promise.all([this.loadStats(), this.loadUsers()]);
    },
    async purgeTrash() {
        const res = await fetch('/api/v1/admin/purge-trash', { method: 'POST', credentials: 'same-origin', headers: this.headers() });
        this.msg = (await res.json()).message || 'Selesai.';
        await this.loadStats();
    }
}">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-bold">Admin Panel</h1>
                <a href="{{ route('workspace') }}" class="text-xs underline">← Kembali ke Workspace</a>
            </div>
            <button @click="purgeTrash()" class="rounded-lg bg-rose-600 text-white px-3 py-2 text-xs">Jalankan Purge
                Trash (>30 Hari)</button>
        </div>

        <p x-show="msg" x-text="msg" class="rounded-lg bg-emerald-100 text-emerald-800 px-3 py-2 text-xs"></p>

        <div class="grid grid-cols-2 md:grid-cols-5 gap-3 text-center">
            <div class="rounded-xl bg-white dark:bg-slate-800 p-4 border">
                <p class="text-xs text-slate-500">Total User</p>
                <p class="text-xl font-bold" x-text="stats.total_users ?? 0"></p>
            </div>
            <div class="rounded-xl bg-white dark:bg-slate-800 p-4 border">
                <p class="text-xs text-slate-500">Catatan Aktif</p>
                <p class="text-xl font-bold" x-text="stats.active_notes ?? 0"></p>
            </div>
            <div class="rounded-xl bg-white dark:bg-slate-800 p-4 border">
                <p class="text-xs text-slate-500">Di Sampah</p>
                <p class="text-xl font-bold" x-text="stats.trashed_notes ?? 0"></p>
            </div>
            <div class="rounded-xl bg-white dark:bg-slate-800 p-4 border">
                <p class="text-xs text-slate-500">Total Folder</p>
                <p class="text-xl font-bold" x-text="stats.total_folders ?? 0"></p>
            </div>
            <div class="rounded-xl bg-white dark:bg-slate-800 p-4 border">
                <p class="text-xs text-slate-500">Total Sprint</p>
                <p class="text-xl font-bold" x-text="stats.total_sprints ?? 0"></p>
            </div>
        </div>

        <div class="rounded-xl bg-white dark:bg-slate-800 p-4 border space-y-3">
            <input x-model="q" @input.debounce.300ms="loadUsers()" placeholder="Cari nama atau email pengguna..."
                class="w-full rounded border px-3 py-2 text-sm dark:bg-slate-900">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b">
                        <th class="py-2">Nama</th>
                        <th>Email</th>
                        <th>Catatan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="u in users" :key="u.id">
                        <tr class="border-b">
                            <td class="py-2 font-medium" x-text="u.name"></td>
                            <td x-text="u.email"></td>
                            <td x-text="u.notes_count"></td>
                            <td x-text="u.is_active ? 'Aktif' : 'Nonaktif'"></td>
                            <td class="space-x-2">
                                <button @click="toggleActive(u.id)" class="underline"
                                    x-text="u.is_active ? 'Nonaktifkan' : 'Aktifkan'"></button>
                                <button @click="deleteUser(u.id)" class="text-rose-600 underline">Hapus</button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</body>

</html>