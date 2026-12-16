<section x-show="!focusMode" class="w-80 shrink-0 border-l border-slate-200 flex flex-col bg-white">
    <div class="p-3 border-b border-slate-200 space-y-2">
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-slate-900 truncate" x-text="currentHeading()"></h2>
            <button x-show="view !== 'trash'" @click="createNote()"
                    class="shrink-0 rounded-lg bg-slate-900 px-2.5 py-1.5 text-xs font-medium text-white hover:bg-slate-800">
                + Catatan Baru
            </button>
            <button x-show="view === 'trash' && notes.length > 0" @click="emptyTrash()"
                    class="shrink-0 rounded-lg bg-rose-600 px-2.5 py-1.5 text-xs font-medium text-white hover:bg-rose-700">
                Kosongkan
            </button>
        </div>

        <select x-model="sort" @change="loadNotes()"
                class="w-full rounded-md border border-slate-200 bg-slate-50 px-2 py-1 text-xs text-slate-600">
            <option value="updated_desc">Terakhir Diubah</option>
            <option value="created_desc">Terbaru Dibuat</option>
            <option value="title_asc">Judul (A–Z)</option>
        </select>
    </div>

    <div class="flex-1 overflow-y-auto divide-y divide-slate-100">
        <template x-for="n in notes" :key="n.id">
            <div @click="selectNote(n.id)"
                 :class="activeNote && activeNote.id === n.id ? 'bg-slate-100/90' : 'hover:bg-slate-50'"
                 class="p-3 cursor-pointer space-y-1.5">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-semibold text-slate-900 truncate" x-text="n.title"></h3>
                    <span x-show="n.is_pinned && view !== 'trash'" class="text-[10px] font-semibold text-amber-600">PIN</span>
                </div>
                <p class="text-xs text-slate-500 line-clamp-2" x-text="n.snippet || 'Catatan kosong...'"></p>

                <div class="flex items-center justify-between pt-1" @click.stop>
                    <span class="rounded bg-slate-100 border border-slate-200 px-1.5 py-0.5 text-[10px] text-slate-600"
                          x-text="n.folder ? n.folder.name : 'Tanpa Folder'"></span>

                    <div class="flex items-center gap-1" x-show="view !== 'trash'">
                        <button @click="togglePin(n.id)"
                                class="rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] text-slate-600 hover:bg-slate-100"
                                x-text="n.is_pinned ? 'Lepas Pin' : 'Pin'"></button>
                        <button @click="deleteNote(n.id)"
                                class="rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] text-rose-600 hover:bg-rose-50">
                            Hapus
                        </button>
                    </div>

                    <div class="flex items-center gap-1" x-show="view === 'trash'">
                        <button @click="restoreNote(n.id)"
                                class="rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] text-emerald-700 hover:bg-emerald-50">
                            Pulihkan
                        </button>
                        <button @click="permanentDeleteNote(n.id)"
                                class="rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] text-rose-600 hover:bg-rose-50">
                            Hapus Permanen
                        </button>
                    </div>
                </div>
            </div>
        </template>

        <div x-show="notes.length === 0" class="p-8 text-center text-xs text-slate-400">
            Tidak ada catatan di tampilan ini.
        </div>
    </div>
</section>