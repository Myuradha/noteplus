import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';

export function createNoteEditor({ element }) {
    return new Editor({
        element,
        extensions: [
            StarterKit.configure({ heading: { levels: [1, 2, 3] } }),
        ],
        editorProps: {
            attributes: {
                class: 'prose prose-slate max-w-none min-h-[300px] focus:outline-none',
            },
        },
    });
}
