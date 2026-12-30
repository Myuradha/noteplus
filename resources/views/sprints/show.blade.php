<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Detail Sprint — Noteplus</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-slate-50 text-slate-900">
    @php
        $resolvedSprintId = $sprintId
            ?? (isset($sprint) ? (is_object($sprint) ? $sprint->id : $sprint) : null)
            ?? request()->route('id')
            ?? request()->route('sprint');
    @endphp

    <div x-data="sprintShowApp({{ (int) $resolvedSprintId }})" x-init="init()" class="mx-auto max-w-6xl p-6">
        <!-- Top Header -->
        <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
            <div>
                <a href="{{ url('/sprints') }}" class="text-sm text-slate-500 hover:text-slate-800 hover:underline">
                    ← Kembali ke Daftar Sprint
                </a>
                <h1 class="mt-1 text-2xl font-bold" x-text="sprint ? sprint.title : 'Memuat sprint...'"></h1>
                <p class="mt-1 text-sm text-slate-600" x-show="sprint?.goal" x-text="sprint?.goal"></p>
                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                    <span class="rounded bg-slate-200 px-2 py-0.5 font-medium" x-text="sprint?.status || '-'"></span>
                    <span class="text-slate-500" x-show="sprint"
                        x-text="`${sprint?.start_date} s/d ${sprint?.end_date}`"></span>
                    <span class="rounded px-2 py-0.5 font-medium"
                        :class="isOverdue ? 'bg-red-100 text-red-700' : 'bg-blue-100 text-blue-700'"
                        x-show="remainingDaysText" x-text="remainingDaysText">
                    </span>
                </div>
            </div>

            <div class="flex gap-2" x-show="sprint && sprint.status !== 'completed'">
                <button @click="showItemModal = true"
                    class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                    + Tugas Baru
                </button>
                <button @click="showCloseModal = true"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-100">
                    Tutup Sprint
                </button>
            </div>
        </div>

        <!-- Error Alert -->
        <div x-show="error" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
            x-text="error"></div>

        <!-- Progress Card -->
        <div class="mb-6 rounded-xl border border-slate-200 bg-white p-4">
            <div class="mb-2 flex items-center justify-between text-sm">
                <span class="font-medium">Progres Penyelesaian Tugas</span>
                <span class="font-semibold"
                    x-text="`${doneCount}/${items.length} selesai (${progressPercent}%)`"></span>
            </div>
            <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-200">
                <div class="h-full bg-slate-900 transition-all duration-300" :style="`width: ${progressPercent}%`">
                </div>
            </div>
        </div>

        <!-- Main Grid -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Left: Items & Timeline -->
            <div class="lg:col-span-2">
                <div class="mb-4 flex gap-2">
                    <button @click="activeTab = 'items'"
                        :class="activeTab === 'items' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border'"
                        class="rounded-lg px-3 py-1.5 text-sm font-medium">
                        Daftar Tugas
                    </button>
                    <button @click="activeTab = 'timeline'"
                        :class="activeTab === 'timeline' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border'"
                        class="rounded-lg px-3 py-1.5 text-sm font-medium">
                        Timeline
                    </button>
                </div>

                <!-- Tab Daftar Tugas -->
                <div x-show="activeTab === 'items'" class="rounded-xl border border-slate-200 bg-white p-4">
                    <div x-show="!loading && items.length === 0" class="py-10 text-center text-sm text-slate-500">
                        Belum ada tugas di sprint ini. Klik <strong>+ Tugas Baru</strong> untuk mulai menambahkan.
                    </div>

                    <ul x-ref="itemList" class="space-y-2">
                        <template x-for="item in items" :key="item.id">
                            <li
                                class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="drag-handle cursor-grab select-none text-slate-400 hover:text-slate-700">☰</span>
                                    <input type="checkbox" :checked="item.status === 'done'"
                                        @change="toggleItemStatus(item)" class="h-4 w-4 rounded border-slate-300">
                                    <div>
                                        <p class="text-sm font-medium"
                                            :class="item.status === 'done' ? 'line-through text-slate-400' : ''"
                                            x-text="item.title"></p>
                                        <p class="text-xs text-slate-500" x-show="item.description"
                                            x-text="item.description"></p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 text-xs">
                                    <span class="rounded bg-slate-200 px-2 py-0.5 uppercase"
                                        x-text="item.priority || 'medium'"></span>
                                    <span class="text-slate-500" x-show="item.due_date" x-text="item.due_date"></span>
                                    <button @click="deleteItem(item.id)"
                                        class="text-red-600 hover:underline">Hapus</button>
                                </div>
                            </li>
                        </template>
                    </ul>
                </div>

                <!-- Tab Timeline -->
                <div x-show="activeTab === 'timeline'" class="rounded-xl border border-slate-200 bg-white p-4">
                    <div class="mb-4">
                        <div class="mb-1 flex justify-between text-xs text-slate-500">
                            <span x-text="`Mulai: ${sprint?.start_date || '-'}`"></span>
                            <span x-text="`Waktu berjalan: ${timelineElapsedPercent}%`"></span>
                            <span x-text="`Selesai: ${sprint?.end_date || '-'}`"></span>
                        </div>
                        <div class="h-3 w-full overflow-hidden rounded-full bg-slate-200">
                            <div class="h-full bg-blue-600" :style="`width: ${timelineElapsedPercent}%`"></div>
                        </div>
                    </div>

                    <div class="space-y-2 text-sm">
                        <template x-for="item in items" :key="`tl-${item.id}`">
                            <div class="flex items-center justify-between rounded-lg border px-3 py-2">
                                <span x-text="item.title"></span>
                                <span class="text-xs text-slate-500"
                                    x-text="item.due_date || 'Tanpa target tanggal'"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Right: Note Linking -->
            <aside class="rounded-xl border border-slate-200 bg-white p-4">
                <h2 class="mb-3 text-sm font-semibold">Catatan Terkait (Note Linking)</h2>

                <div class="mb-4 flex gap-2">
                    <select x-model="selectedNoteId"
                        class="flex-1 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                        <option value="">Pilih catatan...</option>
                        <template x-for="note in allNotes" :key="note.id">
                            <option :value="note.id" x-text="note.title"></option>
                        </template>
                    </select>
                    <button @click="linkNote()"
                        class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-medium text-white">
                        Tautkan
                    </button>
                </div>

                <div x-show="linkedNotes.length === 0" class="text-xs text-slate-500">
                    Belum ada catatan yang ditautkan ke sprint ini.
                </div>

                <ul class="space-y-2 text-sm">
                    <template x-for="note in linkedNotes" :key="note.id">
                        <li class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2">
                            <a :href="`/?note=${note.id}`" class="truncate text-blue-600 hover:underline"
                                x-text="note.title"></a>
                            <button @click="unlinkNote(note.id)"
                                class="text-xs text-red-500 hover:underline">Lepas</button>
                        </li>
                    </template>
                </ul>
            </aside>
        </div>

        <!-- Modal Tambah Tugas -->
        <div x-show="showItemModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" style="display:none;">
            <div @click.away="showItemModal = false" class="w-full max-w-md rounded-xl bg-white p-5 shadow-xl">
                <h3 class="mb-4 text-base font-semibold">Tambah Tugas Sprint</h3>
                <div class="space-y-3 text-sm">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Judul Tugas</label>
                        <input type="text" x-model="itemForm.title"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2"
                            placeholder="Contoh: Slicing halaman Settings">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Deskripsi</label>
                        <textarea x-model="itemForm.description" rows="2"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Prioritas</label>
                            <select x-model="itemForm.priority"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Target Tanggal</label>
                            <input type="date" x-model="itemForm.due_date"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                    </div>
                </div>
                <div class="mt-5 flex justify-end gap-2">
                    <button @click="showItemModal = false" class="rounded-lg border px-4 py-1.5 text-sm">Batal</button>
                    <button @click="createItem()"
                        class="rounded-lg bg-slate-900 px-4 py-1.5 text-sm text-white">Simpan</button>
                </div>
            </div>
        </div>

        <!-- Modal Tutup Sprint -->
        <div x-show="showCloseModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" style="display:none;">
            <div @click.away="showCloseModal = false" class="w-full max-w-md rounded-xl bg-white p-5 shadow-xl">
                <h3 class="mb-2 text-base font-semibold">Tutup Sprint</h3>
                <p class="mb-4 text-xs text-slate-600">
                    Tugas yang belum selesai dapat dipindahkan (<em>carry-over</em>) ke sprint lain, dan catatan
                    <em>Retrospective</em> akan dibuat otomatis.
                </p>
                <div class="space-y-3 text-sm">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Pindahkan tugas belum selesai
                            ke:</label>
                        <select x-model="closeForm.target_sprint_id"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            <option value="">Jangan pindahkan (tetap di sprint ini)</option>
                            <template x-for="s in otherSprints" :key="s.id">
                                <option :value="s.id" x-text="s.title"></option>
                            </template>
                        </select>
                    </div>
                    <label class="flex items-center gap-2 text-xs">
                        <input type="checkbox" x-model="closeForm.create_retrospective"
                            class="rounded border-slate-300">
                        <span>Buat catatan Retrospective otomatis di Workspace</span>
                    </label>
                </div>
                <div class="mt-5 flex justify-end gap-2">
                    <button @click="showCloseModal = false" class="rounded-lg border px-4 py-1.5 text-sm">Batal</button>
                    <button @click="closeSprint()"
                        class="rounded-lg bg-red-600 px-4 py-1.5 text-sm text-white">Konfirmasi Tutup</button>
                </div>
            </div>
        </div>
    </div>
</body>

</html>