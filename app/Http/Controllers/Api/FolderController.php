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
            'name' => ['required', 'string', 'max:50'],
        ]);

        $cleanName = trim($validated['name']);
        $exists = $user->folders()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($cleanName)])
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'Nama folder sudah digunakan.',
                'errors'  => ['name' => ['Nama folder sudah digunakan.']],
            ], 422);
        }

        $folder = $user->folders()->create(['name' => $cleanName]);
        $folder->notes_count = 0;

        return response()->json(['data' => $folder], 201);
    }

        public function update(Request $request, int $id)
    {
        $user = $request->user();
        $folder = $user->folders()->where('id', $id)->firstOrFail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
        ]);

        $cleanName = trim($validated['name']);
        $exists = $user->folders()
            ->where('id', '!=', $folder->id)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($cleanName)])
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'Nama folder sudah digunakan.',
                'errors'  => ['name' => ['Nama folder sudah digunakan.']],
            ], 422);
        }

        $folder->update(['name' => $cleanName]);
        return response()->json(['data' => $folder]);
    }

    public function destroy(Request $request, int $id)
    {
        $folder = $request->user()->folders()->where('id', $id)->firstOrFail();
        $folder->delete();

        return response()->json(['message' => 'Folder dihapus.']);
    }
}
