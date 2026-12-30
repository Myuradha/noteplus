<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Folder;
use App\Models\Note;
use App\Models\Sprint;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class AdminController extends Controller
{
    public function stats()
    {
        return response()->json([
            'data' => [
                'total_users' => User::count(),
                'active_notes' => Note::count(),
                'trashed_notes' => Note::onlyTrashed()->count(),
                'total_folders' => Folder::count(),
                'total_sprints' => class_exists(Sprint::class) ? Sprint::count() : 0,
            ],
        ]);
    }

    public function users(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $query = User::query()->select('id', 'name', 'email', 'is_admin', 'is_active', 'created_at')
            ->withCount(['notes', 'folders']);

        if ($q !== '') {
            $query->where(fn($w) => $w->where('name', 'LIKE', "%{$q}%")->orWhere('email', 'LIKE', "%{$q}%"));
        }

        return response()->json(['data' => $query->latest()->get()]);
    }

    public function toggleActive(Request $request, int $id)
    {
        $target = User::findOrFail($id);
        if ($target->id === $request->user()->id) {
            return response()->json(['message' => 'Tidak dapat menonaktifkan akun sendiri.'], 422);
        }

        $target->update(['is_active' => !$target->is_active]);
        return response()->json(['data' => $target->only('id', 'name', 'email', 'is_active')]);
    }

    public function destroyUser(Request $request, int $id)
    {
        $target = User::findOrFail($id);
        if ($target->id === $request->user()->id) {
            return response()->json(['message' => 'Tidak dapat menghapus akun sendiri.'], 422);
        }

        $target->delete();
        return response()->json(['message' => 'Akun pengguna dihapus.']);
    }

    public function purgeTrash()
    {
        Artisan::call('notes:purge-trash');
        return response()->json(['message' => trim(Artisan::output())]);
    }
}