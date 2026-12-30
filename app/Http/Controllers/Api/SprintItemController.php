<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SprintItem;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SprintItemController extends Controller
{
    public function store(Request $request, int $sprintId)
    {
        $sprint = $request->user()->sprints()->findOrFail($sprintId);
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', Rule::in(['todo', 'in_progress', 'done'])],
            'priority' => ['nullable', Rule::in(['low', 'medium', 'high'])],
            'due_date' => ['nullable', 'date'],
        ]);

        $order = ((int) $sprint->items()->max('order_index')) + 1;
        $item = $sprint->items()->create([
            'title' => trim($validated['title']),
            'description' => trim($validated['description']) ? trim($validated['description']) : null,
            'status' => $validated['status'] ?? 'todo',
            'priority' => trim($validated['priority']) ?? 'medium',
            'due_date' => trim($validated['due_date']) ?? null,
            'order_index' => $order,
        ]);

        return response()->json(['data' => $item], 201);
    }

    public function update(Request $request, int $itemId)
    {
        $item = SprintItem::whereHas('sprint', fn($q) => $q->where('user_id', $request->user()->id))->findOrFail($itemId);

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['sometimes', Rule::in(['todo', 'in_progress', 'done'])],
            'priority' => ['sometimes', Rule::in(['low', 'medium', 'high'])],
            'due_date' => ['nullable', 'date'],
        ]);

        $item->update($validated);
        return response()->json(['data' => $item]);
    }

    public function reorder(Request $request, int $sprintId)
    {
        $sprint = $request->user()->sprints()->findOrFail($sprintId);
        $validated = $request->validate([
            'ordered_ids' => ['required', 'array'],
            'ordered_ids.*' => ['integer'],
        ]);

        foreach ($validated['ordered_ids'] as $idx => $id) {
            $sprint->items()->where('id', $id)->update(['order_index' => $idx + 1]);
        }

        return response()->json(['message' => 'Urutan tugas diperbarui.']);
    }

    public function destroy(Request $request, int $itemId)
    {
        $item = SprintItem::whereHas('sprint', fn($q) => $q->where('user_id', $request->user()->id))->findOrFail($itemId);
        $item->delete();

        return response()->json(['message' => 'Tugas dihapus.']);
    }
}