<main :class="mobileView === 'list' && !fullscreen ? 'hidden md:flex' : 'flex'"
      class="flex-1 min-w-0 flex-col bg-white">

    <template x-if="!activeNote">
        <div class="flex-1 flex flex-col items-center justify-center text-slate-400 p-6 text-center">
            <p class="text-sm">Pilih catatan di sebelah kiri atau buat catatan baru.</p>
            <button @click="createNote()" class="mt-3 rounded-lg bg-slate-900 px-3 py-2 text-xs text-white">+ Catatan Baru</button>
        </div>
    </template>

    <div x-show="activeNote" class="flex-1 flex flex-col min-h-0">
        {{-- Header Editor --}}
        <div class="px-6 pt-4 pb-3 border-b border-slate-100 space-y-2.5">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <button @click="mobileView = 'list'" class="md:hidden rounded border border-slate-200 px-2 py-1 text-xs">
                        &larr; Daftar
                    </button>
                    <select :value="activeNote?.folder_id ?? ''"
                            @change="changeActiveNoteFolder($event.target.value)"
                            :disabled="activeNote?.status !== 'active'"
                            class="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs text-slate-700">
                        <option value="">Tanpa Folder</option>
                        <template x-for="f in folders" :key="f.id">
                            <option :value="f.id" x-text="f.name"></option>
                        </template>
                    </select>
                    <span x-show="activeNote?.status === 'trashed'"
                          class="rounded bg-rose-100 px-2 py-0.5 text-xs font-medium text-rose-700">
                        Di Trash (Hanya Baca)
                    </span>
                </div>

                <button @click="fullscreen = !fullscreen"
                        class="rounded-md border border-slate-200 px-2.5 py-1 text-xs text-slate-600 hover:bg-slate-100"
                        x-text="fullscreen ? 'Keluar Fokus' : 'Mode Fokus'"></button>
            </div>

            <input type="text" x-model="title" @input="scheduleAutoSave()"
                   :disabled="activeNote?.status !== 'active'"
                   placeholder="Judul catatan..."
                   class="w-full text-2xl font-bold text-slate-900 placeholder:text-slate-300 focus:outline-none bg-transparent">
        </div>

        {{-- Toolbar Rich Text Esensial --}}
        <div class="px-6 py-2 border-b border-slate-200 bg-slate-50/70 flex flex-wrap items-center gap-1 text-xs">
            <button @click="cmd('heading', 1)" :class="toolbarState.h1 ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 hover:bg-slate-100'" class="rounded border border-slate-200 px-2 py-1 font-semibold">H1</button>
            <button @click="cmd('heading', 2)" :class="toolbarState.h2 ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 hover:bg-slate-100'" class="rounded border border-slate-200 px-2 py-1 font-semibold">H2</button>
            <button @click="cmd('heading', 3)" :class="toolbarState.h3 ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 hover:bg-slate-100'" class="rounded border border-slate-200 px-2 py-1 font-semibold">H3</button>
            <span class="mx-1 h-4 w-px bg-slate-300"></span>
            <button @click="cmd('bold')" :class="toolbarState.bold ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 hover:bg-slate-100'" class="rounded border border-slate-200 px-2 py-1 font-bold">B</button>
            <button @click="cmd('italic')" :class="toolbarState.italic ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 hover:bg-slate-100'" class="rounded border border-slate-200 px-2 py-1 italic">I</button>
            <button @click="cmd('underline')" :class="toolbarState.underline ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 hover:bg-slate-100'" class="rounded border border-slate-200 px-2 py-1 underline">U</button>
            <span class="mx-1 h-4 w-px bg-slate-300"></span>
            <button @click="cmd('bullet')" :class="toolbarState.bullet ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 hover:bg-slate-100'" class="rounded border border-slate-200 px-2 py-1">&bull; List</button>
            <button @click="cmd('ordered')" :class="toolbarState.ordered ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 hover:bg-slate-100'" class="rounded border border-slate-200 px-2 py-1">1. List</button>
            <button @click="cmd('task')" :class="toolbarState.task ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 hover:bg-slate-100'" class="rounded border border-slate-200 px-2 py-1">&#9745; Checklist</button>
            <span class="mx-1 h-4 w-px bg-slate-300"></span>
            <button @click="cmd('clear')" class="rounded border border-slate-200 bg-white px-2 py-1 text-slate-600 hover:bg-slate-100">Clear Format</button>
        </div>

        {{-- Area Ketik Tiptap --}}
        <div class="flex-1 overflow-y-auto px-6 py-5">
            <div x-ref="editorHost"></div>
        </div>

        {{-- Status Bar Bawah Editor --}}
        <footer class="px-6 py-2 border-t border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
            <div class="flex items-center gap-2">
                <span x-show="saveState === 'saving'" class="text-amber-600 font-medium">Menyimpan...</span>
                <span x-show="saveState === 'saved'" class="text-emerald-700">
                    Tersimpan pada <span x-text="savedAtLabel"></span>
                </span>
                <span x-show="saveState === 'error' || saveState === 'too_large'" class="text-rose-600 font-medium" x-text="saveErrorMsg || 'Gagal tersimpan.'"></span>
                <button x-show="saveState === 'error'" @click="saveNow()"
                        class="rounded bg-rose-600 px-2 py-0.5 text-white hover:bg-rose-700">
                    Coba Lagi
                </button>
            </div>
            <div class="flex items-center gap-3">
                <span><strong x-text="wordCount"></strong> kata</span>
                <span><strong x-text="charCount"></strong> karakter</span>
            </div>
        </footer>
    </div>
</main>