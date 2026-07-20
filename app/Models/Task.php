<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Sprint;
use App\Models\User;
use App\Models\TimeTracking;
use App\Models\Comment;
use App\Models\TaskHistory;

class Task extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'tasks';
    protected $primaryKey = 'task_id';
    public $timestamps = false;

    protected $fillable = [
        'name',
        'description',
        'priority',
        'status',
        'story_points',
        'deadline',
        'created_by',
        'sprint_id',
        'project_id',
        'pb_id',
        'estimated_time',
        'is_due',
        'task_type',
    ];

    protected $casts = [
        'deadline' => 'date:Y-m-d',
        'story_points' => 'integer',
        'pb_id' => 'integer',
        'project_id' => 'integer',
        'estimated_time' => 'float',
        'is_due' => 'boolean',
    ];

    /*
    |----------------------------------------
    | RELATIONS
    |----------------------------------------
    */

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function sprint()
    {
        return $this->belongsTo(Sprint::class, 'sprint_id', 'sprint_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignees()
    {
        return $this->belongsToMany(
            User::class,
            'task_assignees',
            'task_id',
            'user_id'
        );
    }

    public function timeTracking()
    {
        return $this->hasMany(
            TimeTracking::class,
            'task_id',
            'task_id'
        );
    }

    public function comments()
    {
        return $this->hasMany(
            Comment::class,
            'task_id',
            'task_id'
        );
    }

    public function history()
    {
        return $this->hasMany(
            TaskHistory::class,
            'task_id',
            'task_id'
        );
    }
}
