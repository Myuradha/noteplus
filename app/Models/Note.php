<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Note extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'folder_id',
        'title',
        'content_html',
        'content_text',
        'is_pinned',
        'word_count',
        'char_count',
        'is_archived',
    ];

    protected $casts = [
        'is_pinned' => 'boolean',
        'word_count' => 'integer',
        'char_count' => 'integer',
        'deleted_at' => 'datetime',
        'is_archived' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function folder()
    {
        return $this->belongsTo(Folder::class);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        $like = '%' . addcslashes($term, '%_\\') . '%';

        return $query->where(function (Builder $q) use ($term, $like) {
            $q->whereFullText(['title', 'content_text'], $term)
                ->orWhere('title', 'like', $like)
                ->orWhere('content_text', 'like', $like);
        });
    }

    public function scopeOrderedForNotes(Builder $query): Builder
    {
        return $query->orderByDesc('is_pinned')->latest('updated_at');
    }

    public function sprints()
    {
        return $this->belongsToMany(Sprint::class, 'note_links')->withTimestamps();
    }
}