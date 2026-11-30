<section x-show="!fullscreen"
         :class="mobileView === 'editor' ? 'hidden md:flex' : 'flex'"
         class="w-full md:w-80 shrink-0 border-l border-slate-200 flex-col bg-white">

    <div class="p-3 border-b border-slate-200 space-y-2.5">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0">
                <button @click="drawerOpen = true" class="lg:hidden rounded border border-slate-200 px-2 py-1 text-sm">&#9776;</button>
                <h2 class="text-sm font-bold text-slate-900 truncate" x-text="currentHeading()"></h2>
            </div>
            <template x-if="view !== 'trash'">
                <button @click="createNote()"
                        class="shrink-0 rounded-lg bg-slate-900 px-2.5 py-1.5 text-xs font-medium text-white hover:bg-slate-800">
                    + Catatan Baru
                </button>
            </template>
            <template x-if="view === 'trash' && notes.length > 0">
                <button @click="emptyTrash()"
                        class="shrink-0 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-100">
                    Kosongkan
                </button>
            </template>
        </div>

        <div class="flex items-center gap-2">
            <button @click="openSearch()"
                    class="flex-1 flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs text-slate-500 hover:border-slate-300">
                <span>Cari catatan...</span>
                <kbd class="rounded border border-slate-300 bg-white px-1 text-[10px] text-slate-600">Ctrl+K</kbd>
            </button>
            <select x-model="sort" @change="loadNotes()"
                    class="rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-700">
                <option value="updated_desc">Terbaru Diubah</option>
                <option value="created_desc">Terbaru Dibuat</option>
                <option value="title_asc">Judul A–Z</option>
            </select>
        </div>
    </div>

    <div class="flex-1 overflow-y-auto divide-y divide-slate-100">
        <template x-for="n in notes" :key="n.id">
            <div @click="selectNote(n.id, true)"
                 :class="activeNote && activeNote.id === n.id ? 'bg-slate-100/90' : 'hover:bg-slate-50'"
                 class="p-3 cursor-pointer space-y-1.5">
                <div class="flex items-start justify-between gap-2">
                    <h3 class="text-sm font-semibold text-slate-900 truncate">
                        <span x-show="n.is_pinned" class="mr-1 text-xs">&#128204;</span>
                        <span x-text="n.title"></span>
                    </h3>
                    <span class="shrink-0 text-[11px] text-slate-400" x-text="formatTime(n.updated_at)"></span>
                </div>
                <p class="text-xs text-slate-500 line-clamp-2" x-text="n.snippet || 'Catatan kosong...'"></p>

                <div class="flex items-center justify-between pt-1" @click.stop>
                    <span class="rounded bg-slate-100 border border-slate-200 px-1.5 py-0.5 text-[10px] text-slate-600"
                          x-text="n.folder ? n.folder.name : 'Tanpa Folder'"></span>
                    <div class="flex items-center gap-1">
                        <template x-if="view !== 'trash'">
                            <div class="flex gap-1">
                                <button @click="togglePin(n)"
                                        class="rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] text-slate-600 hover:bg-slate-100"
                                        x-text="n.is_pinned ? 'Lepas Pin' : 'Pin'"></button>
                                <button @click="moveToTrash(n.id)"
                                        class="rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] text-rose-600 hover:bg-rose-50">
                                    Hapus
                                </button>
                            </div>
                        </template>
                        <template x-if="view === 'trash'">
                            <div class="flex gap-1">
                                <button @click="restoreNote(n.id)"
                                        class="rounded border border-emerald-200 bg-emerald-50 px-1.5 py-0.5 text-[10px] text-emerald-700">
                                    Pulihkan
                                </button>
                                <button @click="permanentDelete(n.id)"
                                        class="rounded border border-rose-200 bg-rose-50 px-1.5 py-0.5 text-[10px] text-rose-700">
                                    Hapus Permanen
                                </button>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </template>

        <div x-show="notes.length === 0" class="p-8 text-center text-xs text-slate-400">
            Tidak ada catatan di tampilan ini.
        </div>
    </div>
</section>