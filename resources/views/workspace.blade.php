<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>CloudNote — Workspace</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-screen overflow-hidden bg-white text-slate-900 antialiased">

<div x-data="workspaceApp()" class="flex h-screen w-screen overflow-hidden">

    {{-- Backdrop Mobile Drawer --}}
    <div x-show="drawerOpen" @click="drawerOpen = false"
         class="fixed inset-0 z-30 bg-black/40 lg:hidden" x-transition.opacity></div>

    {{-- =========================================================
         KOLOM 1: NAVIGATION SIDEBAR
       ========================================================= --}}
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

            {{-- Slot Navigasi Fase 2 (Terkunci untuk tahap berikutnya) --}}
            <div class="pt-3 border-t border-slate-200">
                <p class="px-2 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Fase 2</p>
                <div class="space-y-1 text-xs text-slate-400 px-2.5">
                    <p class="py-1 flex justify-between"><span>Daftar Sprint</span><span>Segera</span></p>
                    <p class="py-1 flex justify-between"><span>Arsip</span><span>Segera</span></p>
                </div>
            </div>
        </div>
    </aside>

    {{-- =========================================================
         KOLOM 2: NOTE LIST PANE
       ========================================================= --}}
    <section x-show="!fullscreen"
             :class="mobileView === 'editor' ? 'hidden md:flex' : 'flex'"
             class="w-full md:w-80 shrink-0 border-r border-slate-200 flex-col bg-white">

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

    {{-- =========================================================
         KOLOM 3: EDITOR PANE (RATA KIRI KONSISTEN)
       ========================================================= --}}
    <main :class="mobileView === 'list' && !fullscreen ? 'hidden md:flex' : 'flex'"
          class="flex-1 min-w-0 flex-col bg-white">

        <template x-if="!activeNote">
            <div class="flex-1 flex flex-col items-center justify-center text-slate-400 p-6 text-center">
                <p class="text-sm">Pilih catatan di sebelah kiri atau buat catatan baru.</p>
                <button @click="createNote()" class="mt-3 rounded-lg bg-slate-900 px-3 py-2 text-xs text-white">+ Catatan Baru</button>
            </div>
        </template>

        <div x-show="activeNote" class="flex-1 flex flex-col min-h-0">
            {{-- Header Editor (sejajar px-6 dengan Toolbar dan Isi) --}}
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

            {{-- Area Ketik Tiptap (Rata kiri px-6 sejajar header & toolbar) --}}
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

    {{-- =========================================================
         MODAL 1: BUAT FOLDER BARU
       ========================================================= --}}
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

    {{-- =========================================================
         MODAL 2: KONFIRMASI HAPUS FOLDER (ON DELETE SET NULL)
       ========================================================= --}}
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

    {{-- =========================================================
         MODAL 3: KONFLIK AUTO-SAVE (409 CONFLICT)
       ========================================================= --}}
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

    {{-- =========================================================
         MODAL 4: PENCARIAN CEPAT (CTRL+K)
       ========================================================= --}}
    <div x-show="searchOpen" class="fixed inset-0 z-50 flex items-start justify-center bg-black/40 pt-20 p-4" style="display:none;">
        <div @click.away="searchOpen = false" class="w-full max-w-lg rounded-xl bg-white shadow-xl overflow-hidden border border-slate-200">
            <div class="p-3 border-b border-slate-200 flex items-center gap-2">
                <input x-ref="searchInput" type="text" x-model="searchQuery" @input="onSearchInput()"
                       placeholder="Ketik judul atau kata di dalam catatan..."
                       class="flex-1 text-sm focus:outline-none">
                <button @click="searchOpen = false" class="text-xs text-slate-400 hover:text-slate-700">ESC</button>
            </div>

            {{-- Penanda Ruang Lingkup Pencarian (Folder Aktif vs Semua Catatan) --}}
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

</div>
</body>
</html>