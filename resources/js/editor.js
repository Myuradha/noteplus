import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Underline from '@tiptap/extension-underline';
import TaskList from '@tiptap/extension-task-list';
import TaskItem from '@tiptap/extension-task-item';

export function createNoteEditor(element, { onUpdate, onSelectionChange }) {
    return new Editor({
        element,
        extensions: [
            StarterKit.configure({
                heading: { levels: [1, 2, 3] },
            }),
            Underline,
            TaskList,
            TaskItem.configure({ nested: true }),
        ],
        content: '<p></p>',
        editorProps: {
            attributes: {
                // Rata kiri konsisten (tanpa mx-auto) sejajar dengan judul & toolbar
                class: 'prose prose-slate max-w-4xl min-h-[55vh] text-slate-800 focus:outline-none',
            },
        },
        onUpdate({ editor }) {
            onUpdate(editor.getHTML(), editor.getText());
        },
        onTransaction({ editor }) {
            onSelectionChange(editor);
        },
    });
}