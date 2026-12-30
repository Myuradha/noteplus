<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Note;
use App\Services\NoteContentService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf;

class NoteController extends Controller
{
    public function __construct(private NoteContentService $contentService)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $view = $request->query('view', 'all'); // all | unfiled | folder | trash
        $folder = $request->query('folder_id');
        $search = trim((string) $request->query('q', ''));
        $sort = $request->query('sort', 'updated_desc');

        $query = $view === 'trash'
            ? $user->notes()->onlyTrashed()->with('folder:id,name')
            : $user->notes()->with('folder:id,name');

        if ($view === 'unfiled' || $folder === 'none') {
            $query->whereNull('folder_id');
        } elseif (is_numeric($folder)) {
            $query->where('folder_id', (int) $folder);
        }

        if ($search !== '') {
            if (mb_strlen($search) >= 3) {
                $boolean = collect(preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY))
                    ->map(fn($w) => '+' . preg_replace('/[+\-><\(\)~*\"@]+/', '', $w) . '*')
                    ->filter(fn($w) => $w !== '+*')
                    ->implode(' ');

                if ($boolean !== '') {
                    $query->whereRaw('MATCH(title, content_text) AGAINST(? IN BOOLEAN MODE)', [$boolean]);
                }
            } else {
                $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $search) . '%';
                $query->where(fn($q) => $q->where('title', 'LIKE', $like)->orWhere('content_text', 'LIKE', $like));
            }
        }

        if ($view !== 'trash') {
            $query->orderByDesc('is_pinned');
        }

        if ($view === 'archive') {
            $query->where('is_archived', true);
        } elseif ($view !== 'trash') {
            $query->where('is_archived', false);
        }

        match ($sort) {
            'created_desc' => $query->orderByDesc('created_at'),
            'title_asc' => $query->orderBy('title'),
            default => $query->orderByDesc('updated_at'),
        };

        $notes = $query->get()->map(fn(Note $n) => [
            'id' => $n->id,
            'title' => $n->title,
            'snippet' => Str::limit((string) $n->content_text, 100),
            'is_pinned' => $n->is_pinned,
            'word_count' => $n->word_count,
            'folder_id' => $n->folder_id,
            'folder' => $n->folder ? ['id' => $n->folder->id, 'name' => $n->folder->name] : null,
            'deleted_at' => $n->deleted_at?->toIso8601String(),
            'updated_at' => $n->updated_at->toIso8601String(),
        ]);

        return response()->json([
            'data' => $notes,
            'counts' => [
                'all' => $user->notes()->where('is_archived', false)->count(),
                'unfiled' => $user->notes()->where('is_archived', false)->whereNull('folder_id')->count(),
                'archive' => $user->notes()->where('is_archived', true)->count(),
                'trash' => $user->notes()->onlyTrashed()->count(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $rawHtml = (string) $request->input('content_html', '');

        if ($this->contentService->isPayloadTooLarge($rawHtml)) {
            return response()->json(['message' => 'Ukuran catatan melebihi batas 100 KB.'], 413);
        }

        $folderId = $request->input('folder_id');
        if ($folderId !== null && $folderId !== '') {
            $user->folders()->where('id', $folderId)->firstOrFail();
        } else {
            $folderId = null;
        }

        $processed = $this->contentService->process($rawHtml);

        $note = $user->notes()->create([
            'folder_id' => $folderId,
            'title' => Str::limit(trim((string) $request->input('title', '')) ?: 'Catatan Tanpa Judul', 255, ''),
            'content_html' => $processed['content_html'],
            'content_text' => $processed['content_text'],
            'word_count' => $processed['word_count'],
            'char_count' => $processed['char_count'],
        ]);

        return response()->json(['data' => $this->formatDetail($note)], 201);
    }

    public function show(Request $request, int $id)
    {
        $note = $request->user()->notes()->withTrashed()->with('folder:id,name')->where('id', $id)->firstOrFail();
        return response()->json(['data' => $this->formatDetail($note)]);
    }

    public function update(Request $request, int $id)
    {
        $user = $request->user();
        $note = $user->notes()->where('id', $id)->firstOrFail();

        // Deteksi konflik 2 tab (409 Conflict)
        $clientUpdatedAt = $request->input('last_known_updated_at');
        if ($clientUpdatedAt && !$request->boolean('force_overwrite')) {
            if ($note->updated_at->toIso8601String() !== $clientUpdatedAt) {
                return response()->json([
                    'message' => 'Catatan telah diubah di tab atau perangkat lain.',
                    'server_note' => $this->formatDetail($note->load('folder:id,name')),
                ], 409);
            }
        }

        $updates = [];

        if ($request->has('title')) {
            $updates['title'] = Str::limit(trim((string) $request->input('title')) ?: 'Catatan Tanpa Judul', 255, '');
        }

        if ($request->has('content_html')) {
            $rawHtml = (string) $request->input('content_html');
            if ($this->contentService->isPayloadTooLarge($rawHtml)) {
                return response()->json(['message' => 'Ukuran catatan melebihi batas 100 KB.'], 413);
            }
            $updates = array_merge($updates, $this->contentService->process($rawHtml));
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

        if ($request->has('is_pinned')) {
            $updates['is_pinned'] = $request->boolean('is_pinned');
        }

        $note->update($updates);
        $note->refresh()->load('folder:id,name');

        return response()->json(['data' => $this->formatDetail($note)]);
    }

    public function togglePin(Request $request, int $id)
    {
        $note = $request->user()->notes()->where('id', $id)->firstOrFail();
        $note->update(['is_pinned' => !$note->is_pinned]);

        return response()->json(['data' => $this->formatDetail($note->load('folder:id,name'))]);
    }

    public function destroy(Request $request, int $id)
    {
        $note = $request->user()->notes()->where('id', $id)->firstOrFail();
        $note->delete();

        return response()->json(['message' => 'Catatan dipindahkan ke Sampah.']);
    }

    public function restore(Request $request, int $id)
    {
        $note = $request->user()->notes()->onlyTrashed()->where('id', $id)->firstOrFail();
        $note->restore();

        return response()->json(['data' => $this->formatDetail($note->load('folder:id,name'))]);
    }

    public function permanentDestroy(Request $request, int $id)
    {
        $note = $request->user()->notes()->onlyTrashed()->where('id', $id)->firstOrFail();
        $note->forceDelete();

        return response()->json(['message' => 'Catatan dihapus permanen.']);
    }

    public function emptyTrash(Request $request)
    {
        $count = $request->user()->notes()->onlyTrashed()->forceDelete();
        return response()->json(['message' => "{$count} catatan dihapus permanen."]);
    }

    public function toggleArchive(Request $request, int $id)
    {
        $note = $request->user()->notes()->where('id', $id)->firstOrFail();
        $note->update(['is_archived' => !$note->is_archived, 'is_pinned' => false]);

        return response()->json(['data' => $this->formatDetail($note->load('folder:id,name', 'sprints:id,title'))]);
    }

    public function linkSprint(Request $request, int $id)
    {
        $user = $request->user();
        $note = $user->notes()->where('id', $id)->firstOrFail();
        $sprint = $user->sprints()->findOrFail($request->integer('sprint_id'));

        $note->sprints()->syncWithoutDetaching([$sprint->id]);
        return response()->json(['data' => $this->formatDetail($note->load('folder:id,name', 'sprints:id,title'))]);
    }

    public function unlinkSprint(Request $request, int $id, int $sprintId)
    {
        $note = $request->user()->notes()->where('id', $id)->firstOrFail();
        $note->sprints()->detach($sprintId);

        return response()->json(['data' => $this->formatDetail($note->load('folder:id,name', 'sprints:id,title'))]);
    }

    public function export(Request $request, int $id, string $format)
    {
        $note = $request->user()->notes()->withTrashed()->where('id', $id)->firstOrFail();
        $filename = Str::slug($note->title ?: 'catatan');

        if ($format === 'txt') {
            $body = $note->title . "\n\n" . ($note->content_text ?? '');
            return response($body, 200, [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}.txt\"",
            ]);
        }

        if ($format === 'html') {
            $html = "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>{$note->title}</title></head><body><h1>{$note->title}</h1>{$note->content_html}</body></html>";
            return response($html, 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}.html\"",
            ]);
        }

        if ($format === 'pdf') {
            $title = e($note->title);
            $style = <<<'CSS'
                body { font-family: sans-serif; font-size: 12pt; line-height: 1.5; color: #0f172a; }
                h1 { margin: 0 0 12pt; font-size: 20pt; }
                p { margin: 0 0 6pt; }
                ul, ol { margin: 4pt 0 8pt; padding-left: 16pt; }
                li { margin: 2pt 0; }
                li > p { margin: 0; }
                ul[data-type="taskList"] { list-style: none; padding-left: 0; margin: 4pt 0 8pt; }
                ul[data-type="taskList"] li { margin: 2pt 0; line-height: 1.5; }
                ul[data-type="taskList"] li > label { display: inline-block; width: 14pt; margin-right: 4pt; vertical-align: middle; }
                ul[data-type="taskList"] li > label input[type="checkbox"] { position: relative; top: 2pt; margin: 0; }
                ul[data-type="taskList"] li > div { display: inline; }
                ul[data-type="taskList"] li > div > p { display: inline; margin: 0; }
                ul[data-type="taskList"] li[data-checked="true"] > div { text-decoration: line-through; color: #64748b; }
            CSS;

            $html = "<html><head><meta charset='UTF-8'><style>{$style}</style></head><body><h1>{$title}</h1>{$note->content_html}</body></html>";
            return Pdf::loadHTML($html)->download("{$filename}.pdf");
        }

        abort(404);
    }

    private function formatDetail(Note $n): array
    {
        return [
            'id' => $n->id,
            'title' => $n->title,
            'content_html' => $n->content_html ?? '',
            'is_pinned' => $n->is_pinned,
            'word_count' => $n->word_count,
            'char_count' => $n->char_count,
            'folder_id' => $n->folder_id,
            'folder' => $n->folder ? ['id' => $n->folder->id, 'name' => $n->folder->name] : null,
            'deleted_at' => $n->deleted_at?->toIso8601String(),
            'updated_at' => $n->updated_at->toIso8601String(),
            'is_archived' => $n->is_archived,
            'linked_sprints' => $n->sprints()->get()->map(fn($s) => [
                'id' => $s->id,
                'title' => $s->title,
            ]),
        ];
    }
}