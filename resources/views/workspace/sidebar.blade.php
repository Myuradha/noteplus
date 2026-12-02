<aside x-show="!fullscreen"
       :class="drawerOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
       class="fixed inset-y-0 left-0 z-40 w-64 shrink-0 bg-slate-50 border-r border-slate-200 flex flex-col transition-transform lg:static">

    {{-- Profil Akun & Logout --}}
    <div class="p-4 border-b border-slate-200 flex items-center justify-between gap-2">
        <div class="min-w-0">
            <p class="text-sm font-semibold text-slate-900 truncate">{{ auth()->user()->name }}</p>
            <p class="text-xs text-slate-500 truncate">{{ auth()->user()->email }}</p>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" title="Keluar"
                    class="rounded-md border border-slate-200 bg-white px-2 py-1 text-xs text-slate-600 hover:bg-slate-100">
                Keluar
            </button>
        </form>
    </div>

    {{-- Menu Utama Fase 1 --}}
    <div class="flex-1 overflow-y-auto p-3 space-y-5">
        <div>
            <p class="px-2 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Catatan</p>
            <nav class="space-y-0.5 text-sm">
                <button @click="switchView('all')"
                        :class="view === 'all' ? 'bg-slate-200/80 font-medium text-slate-900' : 'text-slate-700 hover:bg-slate-100'"
                        class="w-full flex items-center justify-between rounded-lg px-2.5 py-2 text-left">
                    <span>Semua Catatan</span>
                    <span class="text-xs text-slate-500" x-text="counts.all_active"></span>
                </button>
                <button @click="switchView('unfiled')"
                        :class="view === 'unfiled' ? 'bg-slate-200/80 font-medium text-slate-900' : 'text-slate-700 hover:bg-slate-100'"
                        class="w-full flex items-center justify-between rounded-lg px-2.5 py-2 text-left">
                    <span>Tanpa Folder</span>
                    <span class="text-xs text-slate-500" x-text="counts.unfiled"></span>
                </button>
                <button @click="switchView('trash')"
                        :class="view === 'trash' ? 'bg-slate-200/80 font-medium text-slate-900' : 'text-slate-700 hover:bg-slate-100'"
                        class="w-full flex items-center justify-between rounded-lg px-2.5 py-2 text-left">
                    <span>Trash (30 hari)</span>
                    <span class="text-xs text-slate-500" x-text="counts.trashed"></span>
                </button>
            </nav>
        </div>

        {{-- Daftar Folder 1 Tingkat --}}
        <div>
            <div class="px-2 mb-1.5 flex items-center justify-between">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Folder</p>
                <button @click="showFolderModal = true; folderError = ''"
                        class="text-xs font-medium text-slate-600 hover:text-slate-900">+ Baru</button>
            </div>
            <div class="space-y-0.5 text-sm">
                <template x-for="f in folders" :key="f.id">
                    <div class="group flex items-center rounded-lg"
                         :class="view === 'folder' && activeFolderId === f.id ? 'bg-slate-200/80' : 'hover:bg-slate-100'">
                        <button @click="switchView('folder', f.id)"
                                class="flex-1 flex items-center justify-between px-2.5 py-1.5 text-left truncate">
                            <span class="truncate" x-text="f.name"></span>
                            <span class="text-xs text-slate-500 ml-2" x-text="f.notes_count"></span>
                        </button>
                        <button @click="deleteFolderTarget = f" title="Hapus Folder"
                                class="opacity-0 group-hover:opacity-100 pr-2 text-xs text-slate-400 hover:text-rose-600">
                            &times;
                        </button>
                    </div>
                </template>
                <p x-show="folders.length === 0" class="px-2.5 py-1 text-xs text-slate-400">Belum ada folder.</p>
            </div>
        </div>

        {{-- Slot Navigasi Sprint --}}
        <div class="pt-3 border-t border-slate-200">
            <p class="px-2 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Sprint Schedule</p>
            <div class="space-y-1 text-xs text-slate-400 px-2.5">
                <p class="py-1 flex justify-between"><span>Daftar Sprint</span><span>Segera</span></p>
                <p class="py-1 flex justify-between"><span>Arsip</span><span>Segera</span></p>
            </div>
        </div>
    </div>
</aside>