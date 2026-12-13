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
        counts: { all: 0, unfiled: 0 },

        activeNote: null,
        title: '',
        editor: null,
        saveStatus: '',

        showFolderModal: false,
        newFolderName: '',
        folderError: '',

        async init() {
            await Promise.all([this.loadFolders(), this.loadNotes()]);
            this.$nextTick(() => {
                this.editor = createNoteEditor({ element: this.$refs.editorHost });
                if (this.notes.length > 0) this.selectNote(this.notes[0].id);
            });
        },

        currentHeading() {
            if (this.view === 'unfiled') return 'Tanpa Folder';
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
            const { ok, data } = await apiFetch(`/api/v1/notes/${id}`);
            if (!ok) return;

            this.activeNote = data.data;
            this.title = this.activeNote.title;
            this.saveStatus = '';
            if (this.editor) {
                this.editor.commands.setContent(this.activeNote.content_html || '', false);
            }
        },

        async saveNote() {
            if (!this.activeNote || !this.editor) return;
            this.saveStatus = 'Menyimpan...';
            const { ok, data } = await apiFetch(`/api/v1/notes/${this.activeNote.id}`, {
                method: 'PATCH',
                body: JSON.stringify({
                    title: this.title,
                    content_html: this.editor.getHTML(),
                }),
            });
            if (ok) {
                this.activeNote = data.data;
                this.saveStatus = 'Tersimpan';
                await this.loadNotes();
            } else {
                this.saveStatus = 'Gagal menyimpan';
            }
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
            const { ok } = await apiFetch(`/api/v1/notes/${id}`, { method: 'DELETE' });
            if (ok) {
                if (this.activeNote?.id === id) this.activeNote = null;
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

        async deleteFolder(id) {
            if (!confirm('Hapus folder ini? Catatan di dalamnya akan pindah ke Tanpa Folder.')) return;
            const { ok } = await apiFetch(`/api/v1/folders/${id}`, { method: 'DELETE' });
            if (ok) {
                if (this.view === 'folder' && this.activeFolderId === id) this.view = 'all';
                await Promise.all([this.loadFolders(), this.loadNotes()]);
            }
        },
    };
}
