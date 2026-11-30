{{-- Modal 1: Buat Folder Baru --}}
<div x-show="showFolderModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" style="display:none;">
    <div @click.away="showFolderModal = false" class="w-full max-w-sm rounded-xl bg-white p-5 shadow-lg space-y-4">
        <h3 class="text-base font-bold text-slate-900">Buat Folder Baru</h3>
        <div>
            <input type="text" x-model="newFolderName" maxlength="50" placeholder="Nama folder (maks. 50 karakter)"
                   @keydown.enter="createFolder()"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
            <p x-show="folderError" x-text="folderError" class="mt-1 text-xs text-rose-600"></p>
        </div>
        <div class="flex justify-end gap-2">
            <button @click="showFolderModal = false" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs">Batal</button>
            <button @click="createFolder()" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs text-white">Simpan</button>
        </div>
    </div>
</div>

{{-- Modal 2: Konfirmasi Hapus Folder --}}
<div x-show="deleteFolderTarget" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" style="display:none;">
    <div class="w-full max-w-sm rounded-xl bg-white p-5 shadow-lg space-y-3">
        <h3 class="text-base font-bold text-slate-900">Hapus Folder "<span x-text="deleteFolderTarget?.name"></span>"?</h3>
        <p class="text-sm text-slate-600">
            Catatan di dalam folder ini <strong>tidak akan ikut terhapus</strong> dan akan otomatis dipindahkan ke menu <strong>Tanpa Folder</strong>.
        </p>
        <div class="flex justify-end gap-2 pt-2">
            <button @click="deleteFolderTarget = null" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs">Batal</button>
            <button @click="confirmDeleteFolder()" class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs text-white">Hapus Folder</button>
        </div>
    </div>
</div>

{{-- Modal 3: Konflik Auto-Save (409 Conflict) --}}
<div x-show="conflictData" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" style="display:none;">
    <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl space-y-4">
        <h3 class="text-base font-bold text-slate-900">Konflik Sinkronisasi (409)</h3>
        <p class="text-sm text-slate-600">
            Catatan ini telah diubah di perangkat atau tab lain pada
            <strong x-text="formatTime(conflictData?.updated_at)"></strong>. Pilih versi yang ingin dipakai:
        </p>
        <div class="flex flex-wrap justify-end gap-2 pt-2">
            <button @click="resolveConflictLoadServer()"
                    class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-800 hover:bg-slate-50">
                Muat Versi Terbaru
            </button>
            <button @click="resolveConflictOverwrite()"
                    class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-medium text-white hover:bg-slate-800">
                Tetap Timpa dengan Versi Ini
            </button>
        </div>
    </div>
</div>

{{-- Modal 4: Pencarian Cepat (Ctrl+K) --}}
<div x-show="searchOpen" class="fixed inset-0 z-50 flex items-start justify-center bg-black/40 pt-20 p-4" style="display:none;">
    <div @click.away="searchOpen = false" class="w-full max-w-lg rounded-xl bg-white shadow-xl overflow-hidden border border-slate-200">
        <div class="p-3 border-b border-slate-200 flex items-center gap-2">
            <input x-ref="searchInput" type="text" x-model="searchQuery" @input="onSearchInput()"
                   placeholder="Ketik judul atau kata di dalam catatan..."
                   class="flex-1 text-sm focus:outline-none">
            <button @click="searchOpen = false" class="text-xs text-slate-400 hover:text-slate-700">ESC</button>
        </div>

        <div class="px-3 py-1.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs text-slate-600">
            <span x-text="searchScopeAll ? 'Ruang lingkup: Semua Catatan' : 'Mencari di Folder: ' + currentHeading()"></span>
            <button x-show="!searchScopeAll" @click="searchScopeAll = true; runSearch()"
                    class="font-medium text-slate-900 underline">Cari di Semua Catatan</button>
        </div>

        <div class="max-h-80 overflow-y-auto divide-y divide-slate-100">
            <p x-show="searchLoading" class="p-4 text-xs text-slate-400">Mencari...</p>
            <template x-for="item in searchResults" :key="item.id">
                <button @click="pickSearchResult(item.id)"
                        class="w-full p-3 text-left hover:bg-slate-50 block">
                    <p class="text-sm font-semibold text-slate-900" x-text="item.title"></p>
                    <p class="text-xs text-slate-500 truncate mt-0.5" x-text="item.snippet"></p>
                </button>
            </template>
            <p x-show="!searchLoading && searchQuery.trim() !== '' && searchResults.length === 0"
               class="p-4 text-xs text-slate-400 text-center">Tidak ada catatan yang cocok.</p>
        </div>
    </div>
</div>