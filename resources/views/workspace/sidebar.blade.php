<aside x-show="!focusMode" :class="sidebarOpen ? 'translate-x-0': '-translate-x-full lg:translate-x-0'"
    class="fixed inset-y-0 left-0 z-40 w-64 shrink-0 bg-slate-50 border-r border-slate-200 flex flex-col transition-transform lg:static">
    <div class="p-4 border-b border-slate-200 flex items-center justify-between gap-2">
        <div class="min-w-0">
            <p class="text-sm font-semibold text-slate-900 truncate">{{ auth()->user()->name }}</p>
            <p class="text-xs text-slate-500 truncate">{{ auth()->user()->email }}</p>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                class="rounded-md border border-slate-200 bg-white px-2 py-1 text-xs text-slate-600 hover:bg-slate-100">
                Keluar
            </button>
        </form>
    </div>

    <div class="flex-1 overflow-y-auto p-3 space-y-5">
        <button @click="openSearchModal()" class="w-full flex items-center justify-between rounded-lg border
                border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-500 hover:bg-slate-100">
            <span>Cari Catatan</span>
            <kbd class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px]">Ctrl + K</kbd>
        </button>
        <nav class="space-y-0.5 text-sm">
            <button @click="switchView('all')"
                :class="view === 'all' ? 'bg-slate-200/80 font-medium text-slate-900' : 'text-slate-700 hover:bg-slate-100'"
                class="w-full flex items-center justify-between rounded-lg px-2.5 py-2 text-left">
                <span>Semua Catatan</span>
                <span class="text-xs text-slate-500" x-text="counts.all"></span>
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
                <span>Sampah</span>
                <span class="text-xs text-slate-500" x-text="counts.trash"></span>
            </button>
        </nav>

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

                        <button @click="confirmDeleteFolder(f)" title="Hapus Folder"
                            class="opacity-0 group-hover:opacity-100 pr-2 text-xs text-slate-400 hover:text-rose-600">
                            &times;
                        </button>
                    </div>
                </template>
                <p x-show="folders.length === 0" class="px-2.5 py-1 text-xs text-slate-400">Belum ada folder.</p>
            </div>
        </div>

        <button @click="switchView('archive')"
            :class="view === 'archive' ? 'bg-slate-200/80 dark:bg-slate-700 font-medium' : 'hover:bg-slate-100 dark:hover:bg-slate-800'"
            class="w-full flex items-center justify-between rounded-lg px-2.5 py-2 text-left">
            <span>Arsip</span>
            <span class="text-xs text-slate-500" x-text="counts.archive"></span>
        </button>

        <div class="pt-3 border-t border-slate-200 dark:border-slate-700 space-y-1 text-sm">
            <a href="{{ route('sprints.index') }}"
                class="block rounded-lg px-2.5 py-2 hover:bg-slate-100 dark:hover:bg-slate-800">Multi-Sprint</a>
            <a href="{{ route('settings') }}"
                class="block rounded-lg px-2.5 py-2 hover:bg-slate-100 dark:hover:bg-slate-800">Pengaturan</a>
            @if (auth()->user()->is_admin)
                <a href="{{ route('admin.index') }}"
                    class="block rounded-lg px-2.5 py-2 text-amber-700 hover:bg-amber-50">Admin Panel</a>
            @endif
        </div>
    </div>
</aside>