import Sortable from 'sortablejs';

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
    if (!res.ok) {
        throw new Error(data.message || `HTTP ${res.status}`);
    }
    return data;
}

export default function sprintShowApp(sprintId) {
    return {
        sprintId,
        sprint: null,
        items: [],
        linkedNotes: [],
        allNotes: [],
        otherSprints: [],
        sortableInstance: null,

        activeTab: 'items', // 'items' | 'timeline'
        loading: true,
        error: '',

        showItemModal: false,
        showCloseModal: false,
        selectedNoteId: '',

        itemForm: {
            title: '',
            description: '',
            priority: 'medium',
            due_date: '',
        },

        closeForm: {
            target_sprint_id: '',
            create_retrospective: true,
        },

        async init() {
            await Promise.all([
                this.loadSprint(),
                this.loadAllNotes(),
                this.loadOtherSprints(),
            ]);
            this.initSortable();
        },

        async loadSprint() {
            this.loading = true;
            this.error = '';
            try {
                const res = await apiFetch(`/api/v1/sprints/${this.sprintId}`);
                this.sprint = res.data || res;
                this.items = this.sprint.items || [];
                this.linkedNotes = this.sprint.notes || this.sprint.linked_notes || [];
            } catch (e) {
                this.error = e.message;
            } finally {
                this.loading = false;
            }
        },

        async loadAllNotes() {
            try {
                const res = await apiFetch('/api/v1/notes');
                this.allNotes = res.data || [];
            } catch (_) { }
        },

        async loadOtherSprints() {
            try {
                const res = await apiFetch('/api/v1/sprints');
                const list = res.data || [];
                this.otherSprints = list.filter(
                    (s) => s.id !== Number(this.sprintId) && s.status !== 'completed'
                );
            } catch (_) { }
        },

        initSortable() {
            this.$nextTick(() => {
                if (!this.$refs.itemList || this.sortableInstance) return;
                const instance = Sortable.create(this.$refs.itemList, {
                    handle: '.drag-handle',
                    animation: 150,
                    onEnd: async (evt) => {
                        if (evt.oldIndex === evt.newIndex) return;
                        const moved = this.items.splice(evt.oldIndex, 1)[0];
                        this.items.splice(evt.newIndex, 0, moved);
                        await this.saveOrder();
                    },
                });
                Object.defineProperty(instance, '__v_skip', { value: true });
                this.sortableInstance = instance;
            });
        },

        get doneCount() {
            return this.items.filter((i) => i.status === 'done').length;
        },

        get progressPercent() {
            if (!this.items.length) return 0;
            return Math.round((this.doneCount / this.items.length) * 100);
        },

        get remainingDaysText() {
            if (!this.sprint?.end_date) return '';
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            const end = new Date(this.sprint.end_date);
            const diff = Math.ceil((end - today) / (1000 * 60 * 60 * 24));
            if (this.sprint.status === 'completed') return 'Sprint selesai';
            if (diff < 0) return `Overdue ${Math.abs(diff)} hari`;
            if (diff === 0) return 'Berakhir hari ini';
            return `Sisa ${diff} hari`;
        },

        get isOverdue() {
            if (!this.sprint?.end_date || this.sprint.status === 'completed') return false;
            return new Date(this.sprint.end_date) < new Date().setHours(0, 0, 0, 0);
        },

        get timelineElapsedPercent() {
            if (!this.sprint?.start_date || !this.sprint?.end_date) return 0;
            const start = new Date(this.sprint.start_date).getTime();
            const end = new Date(this.sprint.end_date).getTime();
            const now = Date.now();
            if (end <= start) return 100;
            const pct = ((now - start) / (end - start)) * 100;
            return Math.max(0, Math.min(100, Math.round(pct)));
        },

        async createItem() {
            if (!this.itemForm.title.trim()) return;
            this.error = '';
            try {
                await apiFetch(`/api/v1/sprints/${this.sprintId}/items`, {
                    method: 'POST',
                    body: JSON.stringify({
                        title: this.itemForm.title.trim(),
                        description: this.itemForm.description.trim() || null,
                        status: 'todo',
                        priority: this.itemForm.priority || 'medium',
                        due_date: this.itemForm.due_date || null,
                    }),
                });
                this.itemForm = { title: '', description: '', priority: 'medium', due_date: '' };
                this.showItemModal = false;
                await this.loadSprint();
            } catch (e) {
                this.error = e.message;
            }
        },

        async toggleItemStatus(item) {
            const nextStatus = item.status === 'done' ? 'todo' : 'done';
            try {
                await apiFetch(`/api/v1/sprint-items/${item.id}`, {
                    method: 'PATCH',
                    body: JSON.stringify({ status: nextStatus }),
                });
                item.status = nextStatus;
            } catch (e) {
                this.error = e.message;
            }
        },

        async deleteItem(itemId) {
            if (!confirm('Hapus tugas ini?')) return;
            try {
                await apiFetch(`/api/v1/sprint-items/${itemId}`, {
                    method: 'DELETE',
                });
                this.items = this.items.filter((i) => i.id !== itemId);
            } catch (e) {
                this.error = e.message;
            }
        },

        async saveOrder() {
            try {
                await apiFetch(`/api/v1/sprints/${this.sprintId}/items/reorder`, {
                    method: 'POST',
                    body: JSON.stringify({
                        ordered_ids: this.items.map((i) => i.id),
                    }),
                });
            } catch (e) {
                this.error = e.message;
            }
        },

        async linkNote() {
            if (!this.selectedNoteId) return;
            try {
                await apiFetch(`/api/v1/notes/${this.selectedNoteId}/sprints`, {
                    method: 'POST',
                    body: JSON.stringify({ sprint_id: Number(this.sprintId) }),
                });
                this.selectedNoteId = '';
                await this.loadSprint();
            } catch (e) {
                this.error = e.message;
            }
        },

        async unlinkNote(noteId) {
            try {
                await apiFetch(`/api/v1/notes/${noteId}/sprints/${this.sprintId}`, {
                    method: 'DELETE',
                });
                this.linkedNotes = this.linkedNotes.filter((n) => n.id !== noteId);
            } catch (e) {
                this.error = e.message;
            }
        },

        async closeSprint() {
            this.error = '';
            try {
                await apiFetch(`/api/v1/sprints/${this.sprintId}/close`, {
                    method: 'POST',
                    body: JSON.stringify({
                        carry_over_sprint_id: this.closeForm.target_sprint_id
                            ? Number(this.closeForm.target_sprint_id)
                            : null,
                    }),
                });
                this.showCloseModal = false;
                await this.loadSprint();
            } catch (e) {
                this.error = e.message;
            }
        },
    };
}