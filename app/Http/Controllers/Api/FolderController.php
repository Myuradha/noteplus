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
            ->withCount(['notes as notes_count' => fn ($q) => $q->where('status', 'active')])
            ->orderBy('name')
            ->get(['id', 'name', 'created_at', 'updated_at']);

        return response()->json(['data' => $folders]);
    }

    public function store(Request $request)
    {
        $userId = $request->user()->id;

        $validated = $request->validate([
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique('folders', 'name')->where('user_id', $userId),
            ],
        ], [
            'name.unique' => 'Nama folder sudah digunakan.',
        ]);

        $folder = $request->user()->folders()->create([
            'name' => trim($validated['name']),
        ]);

        $folder->notes_count = 0;

        return response()->json(['data' => $folder], 201);
    }

    public function update(Request $request, int $id)
    {
        $user = $request->user();
        $folder = $user->folders()->findOrFail($id);

        $validated = $request->validate([
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique('folders', 'name')
                    ->where('user_id', $user->id)
                    ->ignore($folder->id),
            ],
        ], [
            'name.unique' => 'Nama folder sudah digunakan.',
        ]);

        $folder->update(['name' => trim($validated['name'])]);

        return response()->json(['data' => $folder]);
    }

    public function destroy(Request $request, int $id)
    {
        $folder = $request->user()->folders()->findOrFail($id);
        // ON DELETE SET NULL pada tabel notes otomatis memindahkan catatan ke "Tanpa Folder"
        $folder->delete();

        return response()->json(['message' => 'Folder dihapus. Catatan di dalamnya dipindahkan ke Tanpa Folder.']);
    }
}