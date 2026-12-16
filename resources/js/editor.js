import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import TaskList from '@tiptap/extension-task-list';
import TaskItem from '@tiptap/extension-task-item';

export function createNoteEditor({ element, onUpdate }) {
    const editor = new Editor({
        element,
        extensions: [
            StarterKit.configure({ heading: { levels: [1, 2, 3] } }),
            TaskList,
            TaskItem.configure({ nested: true }),
        ],
        editorProps: {
            attributes: {
                class: 'prose prose-slate max-w-none min-h-[300px] focus:outline-none',
            },
        },
        onUpdate({ editor }) {
            if (onUpdate) onUpdate(editor.getHTML());
        },
    });

    Object.defineProperty(editor, '__v_skip', { value: true });

    return editor;
}