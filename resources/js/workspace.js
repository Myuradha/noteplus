import { createNoteEditor } from './editor';

const DRAFT_PREFIX = 'cloudnote_draft_';

async function apiFetch(url, options = {}) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const res = await fetch(url, {
        credentials: 'same-origin',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrf,
            ...(options.headers || {}),
        },
        ...options,
    });

    const body = await res.json().catch(() => ({}));
    return { ok: res.ok, status: res.status, body };
}

export function workspaceApp() {
    let editor = null;
    let saveTimer = null;
    let searchTimer = null;
    let suppressEditorUpdate = false;

    return {
        // Navigasi & layout
        drawerOpen: false,
        mobileView: 'list', // 'list' | 'editor'
        fullscreen: false,
        view: 'all', // 'all' | 'unfiled' | 'trash' | 'folder'
        activeFolderId: null,
        sort: 'updated_desc',

        // Data
        folders: [],
        notes: [],
        counts: { all_active: 0, unfiled: 0, trashed: 0 },
        activeNote: null,
        title: '',
        wordCount: 0,
        charCount: 0,

        // Status sinkronisasi & toolbar
        saveState: 'idle', // 'idle' | 'saving' | 'saved' | 'error' | 'too_large'
        savedAtLabel: '',
        saveErrorMsg: '',
        dirty: false,
        toolbarState: {},

        // Modals
        showFolderModal: false,
        newFolderName: '',
        folderError: '',
        deleteFolderTarget: null,

        conflictData: null,

        searchOpen: false,
        searchQuery: '',
        searchScopeAll: false,
        searchResults: [],
        searchLoading: false,

        async init() {
            await this.loadFolders();
            await this.loadNotes();

            this.$nextTick(() => {
                editor = createNoteEditor(this.$refs.editorHost, {
                    onUpdate: (html, text) => {
                        if (suppressEditorUpdate || !this.activeNote) return;
                        this.updateLiveStats(text);
                        this.scheduleAutoSave();
                    },
                    onSelectionChange: (ed) => {
                        this.toolbarState = {
                            h1: ed.isActive('heading', { level: 1 }),
                            h2: ed.isActive('heading', { level: 2 }),
                            h3: ed.isActive('heading', { level: 3 }),
                            bold: ed.isActive('bold'),
                            italic: ed.isActive('italic'),
                            underline: ed.isActive('underline'),
                            bullet: ed.isActive('bulletList'),
                            ordered: ed.isActive('orderedList'),
                            task: ed.isActive('taskList'),
                        };
                    },
                });

                if (this.notes.length > 0) {
                    this.selectNote(this.notes[0].id, false);
                }
            });

            // Pintasan keyboard Ctrl+K (Cari) & Ctrl+S (Simpan paksa)
            window.addEventListener('keydown', (e) => {
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                    e.preventDefault();
                    this.openSearch();
                } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
                    e.preventDefault();
                    if (this.activeNote && this.activeNote.status === 'active') {
                        this.saveNow();
                    }
                } else if (e.key === 'Escape' && this.searchOpen) {
                    this.searchOpen = false;
                }
            });
        },

        // ---- FOLDERS ----
        async loadFolders() {
            const res = await apiFetch('/api/v1/folders');
            if (res.ok) this.folders = res.body.data || [];
        },

        async createFolder() {
            this.folderError = '';
            const res = await apiFetch('/api/v1/folders', {
                method: 'POST',
                body: JSON.stringify({ name: this.newFolderName }),
            });
            if (!res.ok) {
                this.folderError = res.body?.errors?.name?.[0] || res.body?.message || 'Gagal membuat folder.';
                return;
            }
            this.newFolderName = '';
            this.showFolderModal = false;
            await this.loadFolders();
        },

        async confirmDeleteFolder() {
            if (!this.deleteFolderTarget) return;
            const id = this.deleteFolderTarget.id;
            const res = await apiFetch(`/api/v1/folders/${id}`, { method: 'DELETE' });
            this.deleteFolderTarget = null;
            if (res.ok) {
                if (this.view === 'folder' && this.activeFolderId === id) {
                    this.view = 'all';
                    this.activeFolderId = null;
                }
                await this.loadFolders();
                await this.loadNotes();
                if (this.activeNote && this.activeNote.folder_id === id) {
                    this.activeNote.folder_id = null;
                }
            }
        },

        // ---- NOTES LIST & SELECTION ----
        async switchView(view, folderId = null) {
            this.view = view;
            this.activeFolderId = folderId;
            this.drawerOpen = false;
            this.mobileView = 'list';
            await this.loadNotes();
        },

        currentHeading() {
            if (this.view === 'all') return 'Semua Catatan';
            if (this.view === 'unfiled') return 'Tanpa Folder';
            if (this.view === 'trash') return 'Trash (30 Hari)';
            const f = this.folders.find((x) => x.id === this.activeFolderId);
            return f ? f.name : 'Folder';
        },

        async loadNotes() {
            const params = new URLSearchParams({ sort: this.sort, limit: '50' });
            params.set('status', this.view === 'trash' ? 'trashed' : 'active');
            if (this.view === 'unfiled') params.set('folder_id', 'none');
            if (this.view === 'folder' && this.activeFolderId) params.set('folder_id', String(this.activeFolderId));

            const res = await apiFetch(`/api/v1/notes?${params.toString()}`);
            if (res.ok) {
                this.notes = res.body.data || [];
                this.counts = res.body.counts || this.counts;
            }
        },

        async createNote() {
            const payload = {
                title: 'Tanpa Judul',
                content_html: '<p></p>',
                folder_id: this.view === 'folder' ? this.activeFolderId : null,
            };
            const res = await apiFetch('/api/v1/notes', {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            if (res.ok) {
                if (this.view === 'trash') this.view = 'all';
                await this.loadFolders();
                await this.loadNotes();
                await this.selectNote(res.body.data.id, true);
            }
        },

        async selectNote(id, switchToMobileEditor = true) {
            if (this.dirty && this.activeNote && this.activeNote.status === 'active') {
                await this.saveNow();
            }

            const res = await apiFetch(`/api/v1/notes/${id}`);
            if (!res.ok) return;

            const note = res.body.data;
            this.activeNote = note;
            this.title = note.title;
            this.wordCount = note.word_count;
            this.charCount = note.char_count;
            this.dirty = false;
            this.saveState = 'saved';
            this.savedAtLabel = this.formatTime(note.updated_at);

            if (editor) {
                suppressEditorUpdate = true;
                editor.setEditable(note.status === 'active');
                editor.commands.setContent(note.content_html || '<p></p>', false);
                suppressEditorUpdate = false;
            }

            // Pulihkan draf lokal jika sebelumnya gagal tersimpan karena putus koneksi
            const localDraft = localStorage.getItem(DRAFT_PREFIX + note.id);
            if (localDraft && note.status === 'active') {
                const parsed = JSON.parse(localDraft);
                this.title = parsed.title;
                if (editor) {
                    suppressEditorUpdate = true;
                    editor.commands.setContent(parsed.content_html, false);
                    suppressEditorUpdate = false;
                }
                this.saveState = 'error';
                this.saveErrorMsg = 'Ada perubahan lokal yang belum tersinkronisasi.';
                this.dirty = true;
            }

            if (switchToMobileEditor) this.mobileView = 'editor';
        },

        // ---- AUTO-SAVE, KONFLIK 409 & BATAS 413 ----
        updateLiveStats(plainText) {
            const clean = plainText.trim().replace(/\s+/g, ' ');
            this.charCount = clean.length;
            this.wordCount = clean === '' ? 0 : clean.split(' ').length;
        },

        scheduleAutoSave() {
            if (!this.activeNote || this.activeNote.status !== 'active') return;
            this.dirty = true;
            this.saveState = 'saving';
            clearTimeout(saveTimer);
            saveTimer = setTimeout(() => this.saveNow(), 1500);
        },

        async saveNow(forceOverwrite = false) {
            if (!this.activeNote || this.activeNote.status !== 'active') return;
            clearTimeout(saveTimer);

            const contentHtml = editor ? editor.getHTML() : this.activeNote.content_html;
            this.saveState = 'saving';
            this.saveErrorMsg = '';

            try {
                const res = await apiFetch(`/api/v1/notes/${this.activeNote.id}`, {
                    method: 'PATCH',
                    body: JSON.stringify({
                        title: this.title,
                        content_html: contentHtml,
                        folder_id: this.activeNote.folder_id,
                        is_pinned: this.activeNote.is_pinned,
                        last_known_updated_at: this.activeNote.updated_at,
                        force_overwrite: forceOverwrite,
                    }),
                });

                if (res.status === 413) {
                    this.saveState = 'too_large';
                    this.saveErrorMsg = res.body.message || 'Ukuran catatan melebihi 100 KB.';
                    return;
                }

                if (res.status === 409 && res.body.error === 'NOTE_CONFLICT') {
                    this.saveState = 'error';
                    this.conflictData = res.body.server_note;
                    return;
                }

                if (!res.ok) throw new Error(res.body.message || 'Gagal menyimpan');

                localStorage.removeItem(DRAFT_PREFIX + this.activeNote.id);
                this.activeNote.updated_at = res.body.data.updated_at;
                this.activeNote.title = res.body.data.title;
                this.wordCount = res.body.data.word_count;
                this.charCount = res.body.data.char_count;
                this.dirty = false;
                this.saveState = 'saved';
                this.savedAtLabel = this.formatTime(res.body.data.updated_at);
                await this.loadNotes();
                await this.loadFolders();
            } catch (err) {
                // Simpan draf lokal saat koneksi putus
                localStorage.setItem(DRAFT_PREFIX + this.activeNote.id, JSON.stringify({
                    title: this.title,
                    content_html: contentHtml,
                }));
                this.saveState = 'error';
                this.saveErrorMsg = 'Koneksi terputus. Draf diamankan lokal.';
            }
        },

        resolveConflictLoadServer() {
            if (!this.conflictData || !this.activeNote) return;
            this.title = this.conflictData.title;
            this.activeNote.updated_at = this.conflictData.updated_at;
            if (editor) {
                suppressEditorUpdate = true;
                editor.commands.setContent(this.conflictData.content_html || '<p></p>', false);
                suppressEditorUpdate = false;
            }
            localStorage.removeItem(DRAFT_PREFIX + this.activeNote.id);
            this.dirty = false;
            this.conflictData = null;
            this.saveState = 'saved';
            this.savedAtLabel = this.formatTime(this.activeNote.updated_at);
            this.loadNotes();
        },

        async resolveConflictOverwrite() {
            this.conflictData = null;
            await this.saveNow(true);
        },

        // ---- PIN, FOLDER & TRASH ----
        async togglePin(note) {
            const targetId = note.id;
            const nextPin = !note.is_pinned;
            const res = await apiFetch(`/api/v1/notes/${targetId}`, {
                method: 'PATCH',
                body: JSON.stringify({ is_pinned: nextPin, force_overwrite: true }),
            });
            if (res.ok) {
                if (this.activeNote?.id === targetId) {
                    this.activeNote.is_pinned = nextPin;
                    this.activeNote.updated_at = res.body.data.updated_at;
                }
                await this.loadNotes();
            }
        },

        async changeActiveNoteFolder(value) {
            if (!this.activeNote) return;
            this.activeNote.folder_id = value === '' ? null : Number(value);
            await this.saveNow(true);
        },

        async moveToTrash(noteId) {
            const res = await apiFetch(`/api/v1/notes/${noteId}`, { method: 'DELETE' });
            if (res.ok) {
                localStorage.removeItem(DRAFT_PREFIX + noteId);
                if (this.activeNote?.id === noteId) {
                    this.activeNote = null;
                    this.mobileView = 'list';
                }
                await this.loadFolders();
                await this.loadNotes();
            }
        },

        async restoreNote(noteId) {
            const res = await apiFetch(`/api/v1/notes/${noteId}/restore`, { method: 'POST' });
            if (res.ok) {
                if (this.activeNote?.id === noteId) this.activeNote = null;
                await this.loadFolders();
                await this.loadNotes();
            }
        },

        async permanentDelete(noteId) {
            if (!confirm('Hapus permanen catatan ini? Aksi tidak dapat dibatalkan.')) return;
            const res = await apiFetch(`/api/v1/notes/${noteId}/permanent`, { method: 'DELETE' });
            if (res.ok) {
                if (this.activeNote?.id === noteId) this.activeNote = null;
                await this.loadNotes();
            }
        },

        async emptyTrash() {
            if (!confirm('Kosongkan seluruh isi Trash secara permanen?')) return;
            const res = await apiFetch('/api/v1/notes/trash/empty', { method: 'DELETE' });
            if (res.ok) {
                this.activeNote = null;
                await this.loadNotes();
            }
        },

        // ---- TOOLBAR ACTIONS ----
        cmd(name, arg) {
            if (!editor || !this.activeNote || this.activeNote.status !== 'active') return;
            const chain = editor.chain().focus();
            if (name === 'heading') chain.toggleHeading({ level: arg }).run();
            if (name === 'bold') chain.toggleBold().run();
            if (name === 'italic') chain.toggleItalic().run();
            if (name === 'underline') chain.toggleUnderline().run();
            if (name === 'bullet') chain.toggleBulletList().run();
            if (name === 'ordered') chain.toggleOrderedList().run();
            if (name === 'task') chain.toggleTaskList().run();
            if (name === 'clear') chain.unsetAllMarks().clearNodes().run();
        },

        // ---- PENCARIAN CEPAT CTRL+K ----
        openSearch() {
            this.searchOpen = true;
            this.searchScopeAll = this.view !== 'folder';
            this.searchQuery = '';
            this.searchResults = [];
            this.$nextTick(() => this.$refs.searchInput?.focus());
        },

        onSearchInput() {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => this.runSearch(), 220);
        },

        async runSearch() {
            const q = this.searchQuery.trim();
            if (!q) {
                this.searchResults = [];
                return;
            }
            this.searchLoading = true;
            const params = new URLSearchParams({ status: 'active', q, limit: '20' });
            if (!this.searchScopeAll && this.view === 'folder' && this.activeFolderId) {
                params.set('folder_id', String(this.activeFolderId));
            }
            const res = await apiFetch(`/api/v1/notes?${params.toString()}`);
            this.searchLoading = false;
            if (res.ok) this.searchResults = res.body.data || [];
        },

        async pickSearchResult(noteId) {
            this.searchOpen = false;
            if (this.view === 'trash') {
                this.view = 'all';
                await this.loadNotes();
            }
            await this.selectNote(noteId, true);
        },

        formatTime(iso) {
            if (!iso) return '';
            const d = new Date(iso);
            return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        },
    };
}