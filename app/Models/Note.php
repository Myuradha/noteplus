<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Note extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'folder_id', 'title',
        'content_html', 'content_text',
        'word_count', 'char_count',
        'is_pinned', 'status', 'deleted_at',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function folder()
    {
        return $this->belongsTo(Folder::class);
    }
}