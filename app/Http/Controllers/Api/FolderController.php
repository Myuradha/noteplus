<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FolderController extends Controller
{
    public function index(Request $request)
    {
        $folders = $request->user()
            ->folders()
            ->withCount('notes')
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $folders]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique('folders', 'name')->where(fn ($q) => $q->where('user_id', $user->id)),
            ],
        ], [
            'name.unique' => 'Nama folder sudah digunakan.',
        ]);

        $folder = $user->folders()->create(['name' => trim($validated['name'])]);
        $folder->notes_count = 0;

        return response()->json(['data' => $folder], 201);
    }

    public function destroy(Request $request, int $id)
    {
        $folder = $request->user()->folders()->where('id', $id)->firstOrFail();
        $folder->delete();

        return response()->json(['message' => 'Folder dihapus.']);
    }
}
