<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sprint extends Model
{
    protected $fillable = ['user_id', 'title', 'goal', 'start_date', 'end_date', 'status'];

    protected $casts = [
        'start_date' => 'date:Y-m-d',
        'end_date' => 'date:Y-m-d',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function items()
    {
        return $this->hasMany(SprintItem::class)->orderBy('order_index');
    }
    public function notes()
    {
        return $this->belongsToMany(Note::class, 'note_links')->withTimestamps();
    }
}