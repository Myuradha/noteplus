import { createNoteEditor } from './editor';

async function apiFetch(url, options = {}) {
    const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const res = await fetch(url, {
        credentials: 'same-origin',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': token,
            ...(options.headers || {}),
        },
        ...options,
    });
    const data = await res.json().catch(() => ({}));
    return { ok: res.ok, status: res.status, data };
}

export function workspaceApp() {
    return {
        view: 'all',
        activeFolderId: null,
        folders: [],
        notes: [],
        counts: { all: 0, unfiled: 0, archive: 0, trash: 0 },

        activeNote: null,
        title: '',
        editor: null,
        saveStatus: '',

        showFolderModal: false,
        newFolderName: '',
        folderError: '',

        sort: 'updated_desc',
        sidebarOpen: false,
        focusMode: false,
        saveTimer: null,
        selectRequestId: 0,

        // Modal Hapus Folder
        folderToDelete: null,

        // Modal Konflik 409
        conflictServerNote: null,

        // Modal Pencarian Ctrl+K
        showSearchModal: false,
        searchQuery: '',
        searchResults: [],

        async init() {
            await Promise.all([this.loadFolders(), this.loadNotes()]);
            this.$nextTick(() => {
                this.editor = createNoteEditor({
                    element: this.$refs.editorHost,
                    onUpdate: () => this.scheduleAutoSave(),
                });
                if (this.notes.length > 0) this.selectNote(this.notes[0].id);
            });
        },

        currentHeading() {
            if (this.view === 'unfiled') return 'Tanpa Folder';
            if (this.view === 'archive') return 'Arsip';
            if (this.view === 'trash') return 'Sampah';
            if (this.view === 'folder') {
                const f = this.folders.find((x) => x.id === this.activeFolderId);
                return f ? f.name : 'Folder';
            }
            return 'Semua Catatan';
        },

        async loadFolders() {
            const { ok, data } = await apiFetch('/api/v1/folders');
            if (ok) this.folders = data.data || [];
        },

        async loadNotes() {
            const params = new URLSearchParams();
            params.set('view', this.view);
            params.set('sort', this.sort);
            if (this.view === 'unfiled') params.set('folder_id', 'none');
            if (this.view === 'folder' && this.activeFolderId) params.set('folder_id', this.activeFolderId);

            const { ok, data } = await apiFetch(`/api/v1/notes?${params.toString()}`);
            if (ok) {
                this.notes = data.data || [];
                if (data.counts) this.counts = data.counts;
            }
        },

        async switchView(view, folderId = null) {
            this.view = view;
            this.activeFolderId = folderId;
            this.sidebarOpen = false;
            await this.loadNotes();
        },

        async createNote() {
            const folderId = this.view === 'folder' ? this.activeFolderId : null;
            const { ok, data } = await apiFetch('/api/v1/notes', {
                method: 'POST',
                body: JSON.stringify({ title: 'Catatan Tanpa Judul', content_html: '', folder_id: folderId }),
            });
            if (ok) {
                await Promise.all([this.loadNotes(), this.loadFolders()]);
                await this.selectNote(data.data.id);
            }
        },

        async selectNote(id) {
            clearTimeout(this.saveTimer);
            const requestId = ++this.selectRequestId;
            const { ok, data } = await apiFetch(`/api/v1/notes/${id}`);
            if (!ok || requestId !== this.selectRequestId) return;

            this.activeNote = data.data;
            this.title = this.activeNote.title;
            this.saveStatus = '';
            if (this.editor) {
                this.editor.commands.setContent(this.activeNote.content_html || '', { emitUpdate: false });
                this.editor.setEditable(!this.activeNote.deleted_at, false);
            }
        },

        async saveNote() {
            await this.saveNoteNow();
        },

        async changeActiveNoteFolder(folderId) {
            if (!this.activeNote) return;
            const { ok, data } = await apiFetch(`/api/v1/notes/${this.activeNote.id}`, {
                method: 'PATCH',
                body: JSON.stringify({ folder_id: folderId === '' ? null : Number(folderId) }),
            });
            if (ok) {
                this.activeNote = data.data;
                await Promise.all([this.loadNotes(), this.loadFolders()]);
            }
        },

        async deleteNote(id) {
            if (!confirm('Hapus catatan ini?')) return;
            if (this.activeNote?.id === id) clearTimeout(this.saveTimer);
            const { ok } = await apiFetch(`/api/v1/notes/${id}`, { method: 'DELETE' });
            if (ok) {
                if (this.activeNote?.id === id) {
                    this.activeNote = null;
                    this.title = '';
                    this.editor?.commands.setContent('', { emitUpdate: false });
                }
                await Promise.all([this.loadNotes(), this.loadFolders()]);
            }
        },

        async createFolder() {
            this.folderError = '';
            const { ok, data } = await apiFetch('/api/v1/folders', {
                method: 'POST',
                body: JSON.stringify({ name: this.newFolderName }),
            });
            if (!ok) {
                this.folderError = data.errors?.name?.[0] || data.message || 'Gagal membuat folder.';
                return;
            }
            this.newFolderName = '';
            this.showFolderModal = false;
            await this.loadFolders();
        },

        confirmDeleteFolder(folder) {
            this.folderToDelete = folder;
        },

        async deleteFolder(id) {
            const { ok } = await apiFetch(`/api/v1/folders/${id}`, { method: 'DELETE' });
            if (ok) {
                if (this.view === 'folder' && this.activeFolderId === id) {
                    this.view = 'all';
                    this.activeFolderId = null;
                }
                await Promise.all([this.loadFolders(), this.loadNotes()]);
            }
        },

        scheduleAutoSave() {
            if (!this.activeNote || this.activeNote.deleted_at) return;
            this.saveStatus = 'Belum tersimpan...';

            // Simpan draf offline sementara
            localStorage.setItem(`noteplus_draft_${this.activeNote.id}`, JSON.stringify({
                title: this.title,
                content_html: this.editor ? this.editor.getHTML() : '',
                saved_at: Date.now(),
            }));

            clearTimeout(this.saveTimer);
            this.saveTimer = setTimeout(() => this.saveNoteNow(), 1500);
        },

        async saveNoteNow(forceOverwrite = false) {
            if (!this.activeNote || !this.editor || this.activeNote.deleted_at) return;
            clearTimeout(this.saveTimer);
            this.saveStatus = 'Menyimpan...';

            const { ok, status, data } = await apiFetch(`/api/v1/notes/${this.activeNote.id}`, {
                method: 'PATCH',
                body: JSON.stringify({
                    title: this.title,
                    content_html: this.editor.getHTML(),
                    last_known_updated_at: this.activeNote.updated_at,
                    force_overwrite: forceOverwrite,
                }),
            });

            if (ok) {
                this.activeNote = data.data;
                this.saveStatus = 'Tersimpan';
                localStorage.removeItem(`noteplus_draft_${this.activeNote.id}`);
                await this.loadNotes();
            } else if (status === 409) {
                this.conflictServerNote = data.server_note;
                this.saveStatus = 'Konflik terdeteksi';
            } else if (status === 413) {
                this.saveStatus = 'Gagal: ukuran melebihi 100 KB';
            } else {
                this.saveStatus = 'Offline — draf disimpan lokal';
            }
        },

        async togglePin(id) {
            const { ok } = await apiFetch(`/api/v1/notes/${id}/pin`, { method: 'PATCH' });
            if (ok) await this.loadNotes();
        },

        async toggleArchive(id) {
            const { ok, data } = await apiFetch(`/api/v1/notes/${id}/archive`, { method: 'PATCH' });
            if (ok) {
                this.activeNote = data.data;
                await Promise.all([this.loadNotes(), this.loadFolders()]);
            }
        },

        async restoreNote(id) {
            const { ok } = await apiFetch(`/api/v1/notes/${id}/restore`, { method: 'POST' });
            if (ok) {
                if (this.activeNote?.id === id) {
                    clearTimeout(this.saveTimer);
                    this.activeNote = null;
                }
                await Promise.all([this.loadNotes(), this.loadFolders()]);
            }
        },

        async permanentDeleteNote(id) {
            if (!confirm('Hapus catatan ini secara permanen?')) return;
            const { ok } = await apiFetch(`/api/v1/notes/${id}/permanent`, { method: 'DELETE' });
            if (ok) {
                if (this.activeNote?.id === id) {
                    clearTimeout(this.saveTimer);
                    this.activeNote = null;
                }
                await this.loadNotes();
            }
        },

        async emptyTrash() {
            if (!confirm('Kosongkan seluruh Sampah secara permanen?')) return;
            const { ok } = await apiFetch('/api/v1/trash/empty', { method: 'DELETE' });
            if (ok) {
                clearTimeout(this.saveTimer);
                this.activeNote = null;
                await this.loadNotes();
            }
        },

        async resolveConflictUseServer() {
            if (!this.conflictServerNote) return;
            clearTimeout(this.saveTimer);
            this.activeNote = this.conflictServerNote;
            this.title = this.activeNote.title;
            this.editor.commands.setContent(this.activeNote.content_html || '', { emitUpdate: false });
            this.editor.setEditable(!this.activeNote.deleted_at, false);
            this.conflictServerNote = null;
            this.saveStatus = 'Dimuat versi terbaru';
        },

        async resolveConflictOverwrite() {
            this.conflictServerNote = null;
            await this.saveNoteNow(true);
        },

        openSearchModal() {
            this.showSearchModal = true;
            this.searchQuery = '';
            this.searchResults = [];
            this.$nextTick(() => this.$refs.searchInput?.focus());
        },

        async runSearch() {
            if (!this.searchQuery.trim()) { this.searchResults = []; return; }
            const { ok, data } = await apiFetch(`/api/v1/notes?q=${encodeURIComponent(this.searchQuery.trim())}`);
            if (ok) this.searchResults = data.data || [];
        },
    };
}
