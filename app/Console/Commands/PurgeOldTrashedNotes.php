<?php

namespace App\Console\Commands;

use App\Models\Note;
use Illuminate\Console\Command;

class PurgeOldTrashedNotes extends Command
{
    protected $signature = 'notes:purge-trash';
    protected $description = 'Menghapus permanen catatan di Trash yang melewati retensi 30 hari.';

    public function handle(): int
    {
        $deleted = Note::where('status', 'trashed')
            ->where('deleted_at', '<=', now()->subDays(30))
            ->delete();

        $this->info("Berhasil menghapus permanen {$deleted} catatan kedaluwarsa dari Trash.");

        return self::SUCCESS;
    }
}