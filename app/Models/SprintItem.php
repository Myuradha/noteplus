<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SprintItem extends Model
{
    protected $fillable = ['sprint_id', 'title', 'description', 'status', 'priority', 'due_date', 'order_index'];

    protected $casts = [
        'due_date' => 'date:Y-m-d',
    ];

    public function sprint()
    {
        return $this->belongsTo(Sprint::class);
    }
}