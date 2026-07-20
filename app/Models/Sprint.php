<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;





class Sprint extends Model
{
    /** @use HasFactory<\Database\Factories\SprintFactory> */
    use HasFactory;
    use SoftDeletes;

    protected $table = 'sprints';
    protected $primaryKey = 'sprint_id';
    public $timestamps = false; // Based on migration having no timestamps

    protected $fillable = [
        'name',
        'date_start',
        'date_end',
        'status',
        'created_by',
        'project_id',
        'comment',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
