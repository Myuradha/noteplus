<main class="flex-1 min-w-0 flex flex-col bg-white">
    <template x-if="!activeNote">
        <div class="flex-1 flex flex-col items-center justify-center text-slate-400 p-6 text-center">
            <p class="text-sm">Pilih catatan di sebelah kanan atau buat catatan baru.</p>
            <button @click="createNote()" class="mt-3 rounded-lg bg-slate-900 px-3 py-2 text-xs text-white">+ Catatan Baru</button>
        </div>
    </template>

    <div x-show="activeNote" class="flex-1 flex flex-col min-h-0">
        <div class="px-6 pt-4 pb-3 border-b border-slate-100 space-y-2.5">
            <div class="flex items-center justify-between gap-2">
                <select :value="activeNote?.folder_id ?? ''"
                        @change="changeActiveNoteFolder($event.target.value)"
                        class="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs text-slate-700">
                    <option value="">Tanpa Folder</option>
                    <template x-for="f in folders" :key="f.id">
                        <option :value="f.id" x-text="f.name"></option>
                    </template>
                </select>

                <div class="flex items-center gap-3">
                    <span class="text-xs text-slate-500" x-text="saveStatus"></span>
                    <button @click="saveNote()"
                            class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-slate-800">
                        Simpan
                    </button>
                </div>
            </div>

            <input type="text" x-model="title" placeholder="Judul catatan..."
                   class="w-full text-2xl font-bold text-slate-900 placeholder:text-slate-300 focus:outline-none bg-transparent">
        </div>

        <div class="flex-1 overflow-y-auto px-6 py-5">
            <div x-ref="editorHost"></div>
        </div>
    </div>
</main>
