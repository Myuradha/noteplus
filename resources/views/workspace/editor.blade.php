<main class="flex-1 min-w-0 flex flex-col bg-white">
    <template x-if="!activeNote">
        <div class="flex-1 flex flex-col items-center justify-center text-slate-400 p-6 text-center">
            <button @click="sidebarOpen = true"
                class="lg:hidden mb-4 rounded-lg border border-slate-200 px-3 py-1.5 text-xs text-slate-600 hover:bg-slate-100">
                Buka Menu
            </button>
            <p class="text-sm">Pilih catatan di sebelah kanan atau buat catatan baru.</p>
            <button @click="createNote()" class="mt-3 rounded-lg bg-slate-900 px-3 py-2 text-xs text-white">+ Catatan
                Baru</button>
        </div>
    </template>

    <div x-show="activeNote" class="flex-1 flex flex-col min-h-0">
        <div class="px-6 pt-4 pb-3 border-b border-slate-100 space-y-2.5">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <button @click="sidebarOpen = true" type="button"
                        class="lg:hidden rounded-md border border-slate-200 bg-white px-2 py-1 text-xs text-slate-600 hover:bg-slate-100"
                        title="Menu">
                        &#9776;
                    </button>

                    <select :value="activeNote?.folder_id ?? ''" :disabled="!!activeNote?.deleted_at"
                        @change="changeActiveNoteFolder($event.target.value)"
                        class="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs text-slate-700 disabled:opacity-60">
                        <option value="">Tanpa Folder</option>
                        <template x-for="f in folders" :key="f.id">
                            <option :value="f.id" x-text="f.name"></option>
                        </template>
                    </select>
                </div>

                <div class="flex items-center gap-2 sm:gap-3">
                    <span class="text-xs text-slate-500" x-text="saveStatus"></span>
                    <button @click="focusMode = !focusMode" type="button"
                        class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100"
                        x-text="focusMode ? 'Keluar Fokus' : 'Mode Fokus'">
                    </button>

                    <button x-show="!activeNote?.deleted_at" @click="saveNoteNow()" type="button"
                        class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-slate-800">
                        Simpan
                    </button>

                    <button x-show="activeNote && !activeNote.deleted_at" @click="toggleArchive(activeNote.id)"
                        class="rounded-md border border-slate-200 px-2 py-1 text-xs"
                        x-text="activeNote?.is_archived ? 'Batal Arsip' : 'Arsipkan'">
                    </button>

                    <div x-show="activeNote" class="flex items-center gap-1 text-xs">
                        <a :href="`/api/v1/notes/${activeNote?.id}/export/txt`"
                            class="rounded border px-2 py-1 hover:bg-slate-100">.txt</a>
                        <a :href="`/api/v1/notes/${activeNote?.id}/export/html`"
                            class="rounded border px-2 py-1 hover:bg-slate-100">.html</a>
                        <a :href="`/api/v1/notes/${activeNote?.id}/export/pdf`"
                            class="rounded border px-2 py-1 hover:bg-slate-100">.pdf</a>
                    </div>
                </div>
            </div>

            <input type="text" x-model="title" @input="scheduleAutoSave()" :disabled="!!activeNote?.deleted_at"
                placeholder="Judul catatan..."
                class="w-full text-2xl font-bold text-slate-900 placeholder:text-slate-300 focus:outline-none bg-transparent disabled:text-slate-500">
        </div>

        <div x-show="!activeNote?.deleted_at"
            class="flex flex-wrap items-center gap-1 px-6 py-2 border-b border-slate-100 text-xs">
            <button type="button" @click="editor?.chain().focus().toggleHeading({ level: 1 }).run()"
                class="rounded px-2 py-1 hover:bg-slate-100 font-semibold">H1</button>
            <button type="button" @click="editor?.chain().focus().toggleHeading({ level: 2 }).run()"
                class="rounded px-2 py-1 hover:bg-slate-100 font-semibold">H2</button>
            <button type="button" @click="editor?.chain().focus().toggleHeading({ level: 3 }).run()"
                class="rounded px-2 py-1 hover:bg-slate-100 font-semibold">H3</button>
            <button type="button" @click="editor?.chain().focus().toggleBold().run()"
                class="rounded px-2 py-1 hover:bg-slate-100 font-bold">B</button>
            <button type="button" @click="editor?.chain().focus().toggleItalic().run()"
                class="rounded px-2 py-1 hover:bg-slate-100 italic">I</button>
            <button type="button" @click="editor?.chain().focus().toggleUnderline().run()"
                class="rounded px-2 py-1 hover:bg-slate-100 underline">U</button>
            <button type="button" @click="editor?.chain().focus().toggleBulletList().run()"
                class="rounded px-2 py-1 hover:bg-slate-100">&bull; List</button>
            <button type="button" @click="editor?.chain().focus().toggleOrderedList().run()"
                class="rounded px-2 py-1 hover:bg-slate-100">1. List</button>
            <button type="button" @click="editor?.chain().focus().toggleTaskList().run()"
                class="rounded px-2 py-1 hover:bg-slate-100">&#9745; Tugas</button>
            <button type="button" @click="editor?.chain().focus().unsetAllMarks().clearNodes().run()"
                class="rounded px-2 py-1 hover:bg-slate-100 text-slate-500">Hapus Format</button>
        </div>

        <div class="flex-1 overflow-y-auto px-6 py-5">
            <div x-ref="editorHost"></div>
        </div>

        <div class="px-6 py-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-400">
            <div>
                <span x-text="`${activeNote?.word_count ?? 0} kata`"></span>
                <span class="mx-1.5">&middot;</span>
                <span x-text="`${activeNote?.char_count ?? 0} karakter`"></span>
            </div>
            <span x-show="activeNote?.deleted_at" class="text-rose-500 font-medium">Mode hanya-baca (di Sampah)</span>
        </div>
    </div>
</main>