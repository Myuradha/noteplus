<section class="w-80 shrink-0 border-l border-slate-200 flex flex-col bg-white">
    <div class="p-3 border-b border-slate-200 flex items-center justify-between gap-2">
        <h2 class="text-sm font-bold text-slate-900 truncate" x-text="currentHeading()"></h2>
        <button @click="createNote()"
                class="shrink-0 rounded-lg bg-slate-900 px-2.5 py-1.5 text-xs font-medium text-white hover:bg-slate-800">
            + Catatan Baru
        </button>
    </div>

    <div class="flex-1 overflow-y-auto divide-y divide-slate-100">
        <template x-for="n in notes" :key="n.id">
            <div @click="selectNote(n.id)"
                 :class="activeNote && activeNote.id === n.id ? 'bg-slate-100/90' : 'hover:bg-slate-50'"
                 class="p-3 cursor-pointer space-y-1.5">
                <h3 class="text-sm font-semibold text-slate-900 truncate" x-text="n.title"></h3>
                <p class="text-xs text-slate-500 line-clamp-2" x-text="n.snippet || 'Catatan kosong...'"></p>

                <div class="flex items-center justify-between pt-1" @click.stop>
                    <span class="rounded bg-slate-100 border border-slate-200 px-1.5 py-0.5 text-[10px] text-slate-600"
                          x-text="n.folder ? n.folder.name : 'Tanpa Folder'"></span>
                    <button @click="deleteNote(n.id)"
                            class="rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] text-rose-600 hover:bg-rose-50">
                        Hapus
                    </button>
                </div>
            </div>
        </template>

        <div x-show="notes.length === 0" class="p-8 text-center text-xs text-slate-400">
            Tidak ada catatan di tampilan ini.
        </div>
    </div>
</section>
