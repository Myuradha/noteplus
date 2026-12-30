<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sprint;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SprintController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $query = $request->user()->sprints()->with('items')->orderBy('start_date');

        if (in_array($status, ['planned', 'active', 'completed'], true)) {
            $query->where('status', $status);
        }

        $sprints = $query->get()->map(fn(Sprint $s) => $this->formatSprint($s));
        return response()->json(['data' => $sprints]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'goal' => ['nullable', 'string', 'max:500'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'status' => ['nullable', Rule::in(['planned', 'active'])],
        ]);

        $days = Carbon::parse($validated['start_date'])->diffInDays(Carbon::parse($validated['end_date']));
        if ($days < 7 || $days > 28) {
            return response()->json([
                'message' => 'Durasi sprint harus antara 7 sampai 28 hari.',
                'errors' => ['end_date' => ['Durasi sprint harus antara 7 sampai 28 hari.']],
            ], 422);
        }

        $startDate = Carbon::parse($validated['start_date'])->startOfDay();
        $status = $startDate->gt(Carbon::today()) ? 'planned' : ($validated['status'] ?? 'active');

        $sprint = $request->user()->sprints()->create([
            'title' => trim($validated['title']),
            'goal' => $validated['goal'] ?? null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'status' => $status,
        ]);

        return response()->json(['data' => $this->formatSprint($sprint->load('items'))], 201);
    }

    public function show(Request $request, int $id)
    {
        $sprint = $request->user()->sprints()->with(['items', 'notes:id,title,updated_at'])->findOrFail($id);
        return response()->json(['data' => $this->formatSprint($sprint, true)]);
    }

    public function update(Request $request, int $id)
    {
        $sprint = $request->user()->sprints()->findOrFail($id);
        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:120'],
            'goal' => ['nullable', 'string', 'max:500'],
            'status' => ['sometimes', Rule::in(['planned', 'active', 'completed'])],
        ]);

        $sprint->update($validated);
        return response()->json(['data' => $this->formatSprint($sprint->load('items'))]);
    }

    public function destroy(Request $request, int $id)
    {
        $sprint = $request->user()->sprints()->findOrFail($id);
        $sprint->delete(); // ON DELETE CASCADE menghapus sprint_items
        return response()->json(['message' => 'Sprint dihapus.']);
    }

    public function close(Request $request, int $id)
    {
        $user = $request->user();
        $sprint = $user->sprints()->with('items')->findOrFail($id);

        $validated = $request->validate([
            'carry_over_sprint_id' => ['nullable', 'integer'],
        ]);

        $targetSprint = null;
        if (!empty($validated['carry_over_sprint_id'])) {
            $targetSprint = $user->sprints()
                ->where('id', '!=', $sprint->id)
                ->whereIn('status', ['planned', 'active'])
                ->findOrFail($validated['carry_over_sprint_id']);
        }

        $retroNote = DB::transaction(function () use ($user, $sprint, $targetSprint) {
            $doneItems = $sprint->items->where('status', 'done');
            $undoneItems = $sprint->items->where('status', '!=', 'done');

            if ($targetSprint && $undoneItems->isNotEmpty()) {
                $maxOrder = (int) $targetSprint->items()->max('order_index');
                foreach ($undoneItems as $item) {
                    $maxOrder++;
                    $item->update(['sprint_id' => $targetSprint->id, 'order_index' => $maxOrder]);
                }
            }

            $sprint->update(['status' => 'completed']);

            // Auto-generate catatan Retrospective
            $html = "<h2>Ringkasan {$sprint->title}</h2>"
                . "<p><strong>Periode:</strong> {$sprint->start_date->format('Y-m-d')} s/d {$sprint->end_date->format('Y-m-d')}</p>"
                . "<p><strong>Selesai:</strong> {$doneItems->count()} tugas | <strong>Belum Selesai:</strong> {$undoneItems->count()} tugas</p>"
                . "<h3>Yang Berjalan Baik</h3><ul><li>...</li></ul>"
                . "<h3>Yang Perlu Ditingkatkan</h3><ul><li>...</li></ul>";

            $note = $user->notes()->create([
                'title' => "Retrospective — {$sprint->title}",
                'content_html' => $html,
                'content_text' => trim(strip_tags($html)),
            ]);

            $sprint->notes()->syncWithoutDetaching([$note->id]);
            return $note;
        });

        return response()->json([
            'message' => 'Sprint ditutup dan catatan Retrospective dibuat.',
            'retro_note' => ['id' => $retroNote->id, 'title' => $retroNote->title],
        ]);
    }

    private function formatSprint(Sprint $s, bool $withNotes = false): array
    {
        $total = $s->items->count();
        $done = $s->items->where('status', 'done')->count();
        $today = Carbon::today();
        $daysLeft = (int) $today->diffInDays($s->end_date, false);

        $data = [
            'id' => $s->id,
            'title' => $s->title,
            'goal' => $s->goal,
            'start_date' => $s->start_date->format('Y-m-d'),
            'end_date' => $s->end_date->format('Y-m-d'),
            'status' => $s->status,
            'total_items' => $total,
            'done_items' => $done,
            'progress_pct' => $total > 0 ? (int) round(($done / $total) * 100) : 0,
            'days_left' => $daysLeft,
            'is_overdue' => $s->status !== 'completed' && $daysLeft < 0,
            'items' => $s->items->values(),
        ];

        if ($withNotes) {
            $data['linked_notes'] = $s->notes->map(fn($n) => ['id' => $n->id, 'title' => $n->title]);
        }

        return $data;
    }
}