<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TimeTracking extends Model
{
    use HasFactory;

    protected $table = 'time_tracking';

    protected $fillable = [
        'task_id',
        'user_id',
        'hours',
        'type',
        'comment',
    ];

    protected $casts = [
        'hours' => 'double',
    ];


    public function task()
    {
        return $this->belongsTo(Task::class, 'task_id', 'task_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
