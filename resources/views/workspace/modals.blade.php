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
