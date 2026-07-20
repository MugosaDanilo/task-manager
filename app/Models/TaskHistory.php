<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaskHistory extends Model
{
    protected $table = 'task_history';
    protected $primaryKey = 'history_id';
    public $timestamps = false;

    protected $fillable = [
        'task_id',
        'user_id',
        'action_type',
        'field_name',
        'old_value',
        'new_value',
        'comment',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    /*
    |----------------------------------------
    | RELATIONS
    |----------------------------------------
    */

    public function task()
    {
        return $this->belongsTo(Task::class, 'task_id', 'task_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
