<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Note;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class NoteController extends Controller
{
    public function index(Request $request)
    {
        $user   = $request->user();
        $folder = $request->query('folder_id');

        $query = $user->notes()->with('folder:id,name');

        if ($folder === 'none') {
            $query->whereNull('folder_id');
        } elseif (is_numeric($folder)) {
            $query->where('folder_id', (int) $folder);
        }

        $notes = $query->orderByDesc('updated_at')->get()->map(fn (Note $n) => [
            'id'         => $n->id,
            'title'      => $n->title,
            'snippet'    => Str::limit((string) $n->content_text, 100),
            'folder_id'  => $n->folder_id,
            'folder'     => $n->folder ? ['id' => $n->folder->id, 'name' => $n->folder->name] : null,
            'updated_at' => $n->updated_at->toIso8601String(),
        ]);

        return response()->json([
            'data'   => $notes,
            'counts' => [
                'all'     => $user->notes()->count(),
                'unfiled' => $user->notes()->whereNull('folder_id')->count(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $folderId = $request->input('folder_id');

        if ($folderId !== null && $folderId !== '') {
            $user->folders()->where('id', $folderId)->firstOrFail();
        } else {
            $folderId = null;
        }

        $html = (string) $request->input('content_html', '');
        $text = trim(strip_tags($html));

        $note = $user->notes()->create([
            'folder_id'    => $folderId,
            'title'        => Str::limit(trim((string) $request->input('title', '')) ?: 'Catatan Tanpa Judul', 255, ''),
            'content_html' => $html,
            'content_text' => $text,
        ]);

        return response()->json(['data' => $this->formatDetail($note)], 201);
    }

    public function show(Request $request, int $id)
    {
        $note = $request->user()->notes()->with('folder:id,name')->where('id', $id)->firstOrFail();
        return response()->json(['data' => $this->formatDetail($note)]);
    }

    public function update(Request $request, int $id)
    {
        $user = $request->user();
        $note = $user->notes()->where('id', $id)->firstOrFail();

        $updates = [];

        if ($request->has('title')) {
            $updates['title'] = Str::limit(trim((string) $request->input('title')) ?: 'Catatan Tanpa Judul', 255, '');
        }

        if ($request->has('content_html')) {
            $html = (string) $request->input('content_html');
            $updates['content_html'] = $html;
            $updates['content_text'] = trim(strip_tags($html));
        }

        if ($request->has('folder_id')) {
            $fid = $request->input('folder_id');
            if ($fid === null || $fid === '') {
                $updates['folder_id'] = null;
            } else {
                $user->folders()->where('id', $fid)->firstOrFail();
                $updates['folder_id'] = (int) $fid;
            }
        }

        $note->update($updates);
        $note->refresh()->load('folder:id,name');

        return response()->json(['data' => $this->formatDetail($note)]);
    }

    public function destroy(Request $request, int $id)
    {
        $note = $request->user()->notes()->where('id', $id)->firstOrFail();
        $note->delete();

        return response()->json(['message' => 'Catatan dihapus.']);
    }

    private function formatDetail(Note $n): array
    {
        return [
            'id'           => $n->id,
            'title'        => $n->title,
            'content_html' => $n->content_html ?? '',
            'folder_id'    => $n->folder_id,
            'folder'       => $n->folder ? ['id' => $n->folder->id, 'name' => $n->folder->name] : null,
            'updated_at'   => $n->updated_at->toIso8601String(),
        ];
    }
}
