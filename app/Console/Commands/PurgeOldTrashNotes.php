<?php

namespace App\Console\Commands;

use App\Models\Note;
use Illuminate\Console\Command;

class PurgeOldTrashNotes extends Command
{
    protected $signature = 'notes:purge-trash';
    protected $description = 'Hapus permanen catatan di Sampah yang sudah lebih dari 30 hari';

    public function handle(): int
    {
        $cutoff = now()->subDays(30);
        $deleted = Note::onlyTrashed()->where('deleted_at', '<', $cutoff)->forceDelete();

        $this->info("Berhasil menghapus permanen {$deleted} catatan.");
        return self::SUCCESS;
    }
}