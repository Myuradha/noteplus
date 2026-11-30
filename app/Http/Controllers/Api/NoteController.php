<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\NoteContentService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class NoteController extends Controller
{
    public function __construct(private NoteContentService $contentService) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $status = $request->query('status', 'active');
        if (! in_array($status, ['active', 'archived', 'trashed'], true)) {
            $status = 'active';
        }

        $query = $user->notes()
            ->with('folder:id,name')
            ->where('status', $status);

        // Filter folder (angka ID atau "none" untuk Tanpa Folder)
        $folderId = $request->query('folder_id');
        if ($folderId === 'none') {
            $query->whereNull('folder_id');
        } elseif (is_numeric($folderId)) {
            $query->where('folder_id', (int) $folderId);
        }

        // Pencarian Ctrl+K: FULLTEXT untuk >= 3 karakter, fallback LIKE untuk 1-2 karakter
        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            if (mb_strlen($search) >= 3) {
                $query->whereFullText(['title', 'content_text'], $search);
            } else {
                $escaped = addcslashes($search, '%_');
                $query->where(function ($q) use ($escaped) {
                    $q->where('title', 'LIKE', "%{$escaped}%")
                      ->orWhere('content_text', 'LIKE', "%{$escaped}%");
                });
            }
        }

        // Pengurutan (catatan yang di-Pin selalu di urutan paling atas saat status active)
        if ($status === 'active') {
            $query->orderByDesc('is_pinned');
        }

        match ($request->query('sort', 'updated_desc')) {
            'created_desc' => $query->orderByDesc('created_at'),
            'title_asc'    => $query->orderBy('title'),
            default        => $query->orderByDesc('updated_at'),
        };

        $limit = min(max((int) $request->query('limit', 20), 1), 100);
        $paginator = $query->select([
            'id', 'folder_id', 'title', 'content_text',
            'word_count', 'char_count', 'is_pinned', 'status',
            'deleted_at', 'created_at', 'updated_at',
        ])->paginate($limit);

        $items = collect($paginator->items())->map(fn ($note) => [
            'id'         => $note->id,
            'folder_id'  => $note->folder_id,
            'folder'     => $note->folder,
            'title'      => $note->title,
            'snippet'    => Str::limit($note->content_text, 120),
            'word_count' => $note->word_count,
            'char_count' => $note->char_count,
            'is_pinned'  => $note->is_pinned,
            'status'     => $note->status,
            'deleted_at' => $note->deleted_at?->toIso8601String(),
            'updated_at' => $note->updated_at->toIso8601String(),
        ]);

        // Hitungan cepat untuk badge di Navigation Sidebar
        $counts = [
            'all_active' => $user->notes()->where('status', 'active')->count(),
            'unfiled'    => $user->notes()->where('status', 'active')->whereNull('folder_id')->count(),
            'trashed'    => $user->notes()->where('status', 'trashed')->count(),
        ];

        return response()->json([
            'data'   => $items,
            'counts' => $counts,
            'meta'   => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'total'        => $paginator->total(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'title'        => ['nullable', 'string', 'max:255'],
            'content_html' => ['nullable', 'string'],
            'folder_id'    => [
                'nullable', 'integer',
                Rule::exists('folders', 'id')->where('user_id', $user->id),
            ],
        ]);

        $rawHtml = $validated['content_html'] ?? '<p></p>';
        if ($this->contentService->exceedsLimit($rawHtml)) {
            return response()->json([
                'error'   => 'PAYLOAD_TOO_LARGE',
                'message' => 'Ukuran catatan melebihi batas maksimal 100 KB.',
            ], 413);
        }

        $processed = $this->contentService->process($rawHtml);

        $note = $user->notes()->create([
            'folder_id'    => $validated['folder_id'] ?? null,
            'title'        => trim($validated['title'] ?? '') ?: 'Tanpa Judul',
            'content_html' => $processed['content_html'],
            'content_text' => $processed['content_text'],
            'word_count'   => $processed['word_count'],
            'char_count'   => $processed['char_count'],
        ]);

        return response()->json(['data' => $this->formatFullNote($note)], 201);
    }

    public function show(Request $request, int $id)
    {
        $note = $request->user()->notes()->with('folder:id,name')->findOrFail($id);

        return response()->json(['data' => $this->formatFullNote($note)]);
    }

    public function update(Request $request, int $id)
    {
        $user = $request->user();
        $note = $user->notes()->findOrFail($id);

        $validated = $request->validate([
            'title'                 => ['sometimes', 'nullable', 'string', 'max:255'],
            'content_html'          => ['sometimes', 'nullable', 'string'],
            'folder_id'             => [
                'sometimes', 'nullable', 'integer',
                Rule::exists('folders', 'id')->where('user_id', $user->id),
            ],
            'is_pinned'             => ['sometimes', 'boolean'],
            'last_known_updated_at' => ['sometimes', 'nullable', 'date'],
            'force_overwrite'       => ['sometimes', 'boolean'],
        ]);

        // 1. Cek batas ukuran 100 KB (413 Payload Too Large)
        if (array_key_exists('content_html', $validated)) {
            $rawHtml = (string) ($validated['content_html'] ?? '');
            if ($this->contentService->exceedsLimit($rawHtml)) {
                return response()->json([
                    'error'   => 'PAYLOAD_TOO_LARGE',
                    'message' => 'Ukuran catatan melebihi batas maksimal 100 KB. Pecah menjadi beberapa catatan.',
                ], 413);
            }
        }

        // 2. Cek konflik dua perangkat/tab (409 Conflict)
        $forceOverwrite = (bool) ($validated['force_overwrite'] ?? false);
        if (! $forceOverwrite && ! empty($validated['last_known_updated_at'])) {
            $clientTime = Carbon::parse($validated['last_known_updated_at']);
            if ($note->updated_at->timestamp > $clientTime->timestamp) {
                return response()->json([
                    'error'       => 'NOTE_CONFLICT',
                    'message'     => 'Catatan ini telah diubah di perangkat atau tab lain.',
                    'server_note' => [
                        'title'        => $note->title,
                        'content_html' => $note->content_html,
                        'updated_at'   => $note->updated_at->toIso8601String(),
                    ],
                ], 409);
            }
        }

        // 3. Terapkan pembaruan
        $updates = [];
        if (array_key_exists('title', $validated)) {
            $updates['title'] = trim((string) $validated['title']) ?: 'Tanpa Judul';
        }
        if (array_key_exists('folder_id', $validated)) {
            $updates['folder_id'] = $validated['folder_id'];
        }
        if (array_key_exists('is_pinned', $validated)) {
            $updates['is_pinned'] = (bool) $validated['is_pinned'];
        }
        if (array_key_exists('content_html', $validated)) {
            $processed = $this->contentService->process((string) ($validated['content_html'] ?? ''));
            $updates = array_merge($updates, $processed);
        }

        if (! empty($updates)) {
            $note->update($updates);
            $note->refresh();
        }

        return response()->json([
            'data' => [
                'id'         => $note->id,
                'folder_id'  => $note->folder_id,
                'title'      => $note->title,
                'word_count' => $note->word_count,
                'char_count' => $note->char_count,
                'is_pinned'  => $note->is_pinned,
                'updated_at' => $note->updated_at->toIso8601String(),
            ],
        ]);
    }

    public function destroy(Request $request, int $id)
    {
        $note = $request->user()->notes()->findOrFail($id);
        $note->update([
            'status'     => 'trashed',
            'is_pinned'  => false,
            'deleted_at' => now(),
        ]);

        return response()->json(['message' => 'Catatan dipindahkan ke Trash.']);
    }

    public function restore(Request $request, int $id)
    {
        $note = $request->user()->notes()
            ->where('status', 'trashed')
            ->findOrFail($id);

        $note->update([
            'status'     => 'active',
            'deleted_at' => null,
        ]);

        return response()->json(['data' => $this->formatFullNote($note)]);
    }

    public function permanentDestroy(Request $request, int $id)
    {
        $note = $request->user()->notes()
            ->where('status', 'trashed')
            ->findOrFail($id);

        $note->delete();

        return response()->json(['message' => 'Catatan dihapus permanen.']);
    }

    public function emptyTrash(Request $request)
    {
        $deletedCount = $request->user()->notes()
            ->where('status', 'trashed')
            ->delete();

        return response()->json([
            'message' => "{$deletedCount} catatan di Trash dihapus permanen.",
        ]);
    }

    private function formatFullNote($note): array
    {
        return [
            'id'           => $note->id,
            'folder_id'    => $note->folder_id,
            'title'        => $note->title,
            'content_html' => $note->content_html,
            'word_count'   => $note->word_count,
            'char_count'   => $note->char_count,
            'is_pinned'    => $note->is_pinned,
            'status'       => $note->status,
            'deleted_at'   => $note->deleted_at?->toIso8601String(),
            'updated_at'   => $note->updated_at->toIso8601String(),
        ];
    }
}