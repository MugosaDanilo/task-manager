<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskHistory;
use Illuminate\Http\Request;
use Inertia\Inertia;

class HomeController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        if ($user->role === 'admin') {
            return redirect()->route('statistics');
        }

        $projectIds = $user->projects()->pluck('projects.id');

        $myTasks = Task::whereIn('project_id', $projectIds)
            ->where('status', '!=', 'done')
            ->whereHas('assignees', function($q) use ($user) {
                $q->where('users.id', $user->id);
            })
            ->with(['project:id,name', 'timeTracking'])
            ->get()
            ->map(function ($task) use ($user) {
                return [
                    'task_id'       => $task->task_id,
                    'name'          => $task->name,
                    'status'        => $task->status,
                    'priority'      => $task->priority,
                    'deadline'      => $task->deadline ? $task->deadline->format('Y-m-d') : null,
                    'story_points'  => $task->story_points,
                    'project_id'    => $task->project_id,
                    'project_name'  => $task->project->name ?? 'Unknown',
                    'tracked_hours' => round($task->timeTracking->where('user_id', $user->id)->sum('hours'), 2),
                ];
            })
            ->sortBy(function($t) {
                return $t['deadline'] ? $t['deadline'] : '9999-12-31';
            })->values();

        $updates = TaskHistory::whereHas('task', function($q) use ($projectIds) {
                $q->whereIn('project_id', $projectIds);
            })
            ->where('user_id', '!=', $user->id)
            ->with(['user:id,name', 'task:task_id,name,project_id', 'task.project:id,name'])
            ->orderBy('created_at', 'desc')
            ->take(3)
            ->get()
            ->map(function($history) {
                return [
                    'id'           => $history->history_id,
                    'user_name'    => $history->user->name ?? 'System',
                    'action_type'  => $history->action_type,
                    'field_name'   => $history->field_name,
                    'old_value'    => $history->old_value,
                    'new_value'    => $history->new_value,
                    'task_name'    => $history->task->name ?? 'Unknown task',
                    'project_id'   => $history->task->project_id ?? null,
                    'project_name' => $history->task->project->name ?? 'Unknown project',
                    'created_at'   => $history->created_at->diffForHumans(),
                ];
            });

        return Inertia::render('Home', [
            'myTasks' => $myTasks,
            'updates' => $updates,
        ]);
    }
}
