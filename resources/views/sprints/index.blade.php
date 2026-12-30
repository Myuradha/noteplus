<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Multi-Sprint — Noteplus</title>
    <script>if ("{{ auth()->user()->theme_pref }}" === 'dark') document.documentElement.classList.add('dark');</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-slate-50 dark:bg-slate-900 text-slate-900 dark:text-slate-100 p-6">
    <div class="max-w-4xl mx-auto space-y-6" x-data="{
    tab: 'active', sprints: [], showCreate: false,
    form: { title: '', goal: '', start_date: '', end_date: '', status: 'active' }, err: '',
    async init() { await this.load(); },
    async load() {
        const res = await fetch(`/api/v1/sprints?status=${this.tab}`, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
        this.sprints = (await res.json()).data || [];
    },
    async create() {
        this.err = '';
        const res = await fetch('/api/v1/sprints', {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            body: JSON.stringify(this.form)
        });
        const data = await res.json();
        if (!res.ok) { this.err = data.message || 'Gagal membuat sprint.'; return; }
        this.showCreate = false;
        this.form = { title: '', goal: '', start_date: '', end_date: '', status: 'active' };
        if (data.data?.status) this.tab = data.data.status;
        await this.load();
    }
}">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-bold">Multi-Sprint</h1>
                <a href="{{ route('workspace') }}" class="text-xs underline">← Kembali ke Workspace</a>
            </div>
            <button @click="showCreate = true" class="rounded-lg bg-slate-900 text-white px-3 py-2 text-xs">+ Sprint
                Baru</button>
        </div>

        <div class="flex gap-2 text-xs">
            <button @click="tab = 'active'; load()"
                :class="tab === 'active' ? 'bg-slate-900 text-white' : 'bg-white dark:bg-slate-800'"
                class="rounded-lg px-3 py-1.5 border">Aktif</button>
            <button @click="tab = 'planned'; load()"
                :class="tab === 'planned' ? 'bg-slate-900 text-white' : 'bg-white dark:bg-slate-800'"
                class="rounded-lg px-3 py-1.5 border">Direncanakan</button>
            <button @click="tab = 'completed'; load()"
                :class="tab === 'completed' ? 'bg-slate-900 text-white' : 'bg-white dark:bg-slate-800'"
                class="rounded-lg px-3 py-1.5 border">Selesai</button>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <template x-for="s in sprints" :key="s.id">
                <a :href="`/sprints/${s.id}`"
                    class="block rounded-xl bg-white dark:bg-slate-800 p-4 border border-slate-200 dark:border-slate-700 space-y-2 hover:border-slate-400">
                    <div class="flex items-center justify-between">
                        <h2 class="font-bold text-sm" x-text="s.title"></h2>
                        <span class="text-xs font-semibold" :class="s.is_overdue ? 'text-rose-600' : 'text-slate-500'"
                            x-text="s.is_overdue ? 'Terlambat' : `${s.days_left} hari lagi`"></span>
                    </div>
                    <p class="text-xs text-slate-500" x-text="`${s.start_date} s/d ${s.end_date}`"></p>
                    <div class="w-full h-2 bg-slate-200 dark:bg-slate-700 rounded-full overflow-hidden">
                        <div class="h-full bg-emerald-600" :style="`width: ${s.progress_pct}%`"></div>
                    </div>
                    <p class="text-xs text-slate-500"
                        x-text="`${s.done_items}/${s.total_items} tugas selesai (${s.progress_pct}%)`"></p>
                </a>
            </template>
        </div>

        {{-- Modal Buat Sprint --}}
        <div x-show="showCreate" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
            style="display:none;">
            <div class="w-full max-w-md rounded-xl bg-white dark:bg-slate-800 p-5 space-y-3">
                <h3 class="font-bold text-sm">Buat Sprint Baru (7–28 Hari)</h3>
                <input x-model="form.title" placeholder="Judul Sprint"
                    class="w-full rounded border px-3 py-2 text-sm dark:bg-slate-900">
                <textarea x-model="form.goal" placeholder="Tujuan sprint (opsional)"
                    class="w-full rounded border px-3 py-2 text-sm dark:bg-slate-900"></textarea>
                <div class="grid grid-cols-2 gap-2">
                    <input x-model="form.start_date" type="date"
                        class="rounded border px-3 py-2 text-sm dark:bg-slate-900">
                    <input x-model="form.end_date" type="date"
                        class="rounded border px-3 py-2 text-sm dark:bg-slate-900">
                </div>
                <p x-show="err" x-text="err" class="text-xs text-rose-600"></p>
                <div class="flex justify-end gap-2">
                    <button @click="showCreate = false" class="rounded border px-3 py-1.5 text-xs">Batal</button>
                    <button @click="create()"
                        class="rounded bg-slate-900 text-white px-3 py-1.5 text-xs">Simpan</button>
                </div>
            </div>
        </div>
    </div>
</body>

</html>