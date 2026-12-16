{{-- PopUp Buat Folder Baru --}}
<div x-show="showFolderModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" style="display:none;">
    <div @click.away="showFolderModal = false" class="w-full max-w-sm rounded-xl bg-white p-5 space-y-4">
        <h3 class="text-base font-bold text-slate-900">Buat Folder Baru</h3>
        <div>
            <input type="text" x-model="newFolderName" maxlength="50" placeholder="Nama folder (maks. 50 karakter)"
                   @keydown.enter="createFolder()"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none">
            <p x-show="folderError" x-text="folderError" class="mt-1 text-xs text-rose-600"></p>
        </div>
        <div class="flex justify-end gap-2">
            <button @click="showFolderModal = false" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs">Batal</button>
            <button @click="createFolder()" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs text-white">Simpan</button>
        </div>
    </div>
</div>

{{-- 2. Modal Konfirmasi Hapus Folder --}}
<div x-show="folderToDelete" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" style="display:none;">
    <div class="w-full max-w-sm rounded-xl bg-white p-5 space-y-4">
        <h3 class="text-base font-bold text-slate-900">Hapus Folder?</h3>
        <p class="text-xs text-slate-600">
            Folder <strong x-text="folderToDelete?.name"></strong> akan dihapus. Catatan di dalamnya tetap aman di <strong>Tanpa Folder</strong>.
        </p>
        <div class="flex justify-end gap-2">
            <button @click="folderToDelete = null" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs">Batal</button>
            <button @click="deleteFolder(folderToDelete.id); folderToDelete = null"
                    class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs text-white">Hapus</button>
        </div>
    </div>
</div>

{{-- 3. Modal Resolusi Konflik 409 --}}
<div x-show="conflictServerNote" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" style="display:none;">
    <div class="w-full max-w-md rounded-xl bg-white p-5 space-y-4">
        <h3 class="text-base font-bold text-rose-700">Konflik Penyimpanan (409)</h3>
        <p class="text-xs text-slate-600">
            Catatan ini telah diubah di tab atau perangkat lain. Pilih versi yang ingin dipertahankan:
        </p>
        <div class="flex justify-end gap-2">
            <button @click="resolveConflictUseServer()" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs">
                Muat Versi Server
            </button>
            <button @click="resolveConflictOverwrite()" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs text-white">
                Timpa dengan Versi Ini
            </button>
        </div>
    </div>
</div>

{{-- 4. Modal Pencarian Cepat (Ctrl+K) --}}
<div x-show="showSearchModal" class="fixed inset-0 z-50 flex items-start justify-center bg-black/40 pt-20 p-4" style="display:none;">
    <div @click.away="showSearchModal = false" class="w-full max-w-lg rounded-xl bg-white shadow-xl overflow-hidden">
        <div class="p-3 border-b border-slate-200">
            <input x-ref="searchInput" type="text" x-model="searchQuery" @input.debounce.250ms="runSearch()"
                   placeholder="Cari judul atau isi catatan... (Esc untuk tutup)"
                   @keydown.escape="showSearchModal = false"
                   class="w-full text-sm focus:outline-none">
        </div>
        <div class="max-h-72 overflow-y-auto divide-y divide-slate-100">
            <template x-for="r in searchResults" :key="r.id">
                <button @click="selectNote(r.id); showSearchModal = false"
                        class="w-full p-3 text-left hover:bg-slate-50">
                    <p class="text-sm font-semibold text-slate-900 truncate" x-text="r.title"></p>
                    <p class="text-xs text-slate-500 truncate" x-text="r.snippet"></p>
                </button>
            </template>
            <p x-show="searchQuery && searchResults.length === 0" class="p-4 text-center text-xs text-slate-400">
                Tidak ada hasil ditemukan.
            </p>
        </div>
    </div>
</div>