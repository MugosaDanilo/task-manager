<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;
use App\Models\Sprint;
use Illuminate\Auth\Access\HandlesAuthorization;

class TaskPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Task $task): bool
    {
        if ($user->role === 'admin') return true;
        
        $project = $task->project;
        if (!$project) return false;
        
        return $project->owner_id === $user->id || $project->users->contains($user->id);
    }

    public function create(User $user, Sprint $sprint): bool
    {
        if ($user->role === 'admin') return true;
        
        $project = $sprint->project;
        if (!$project) return false;
        
        return $project->owner_id === $user->id || $project->users->contains($user->id);
    }

    public function createProjectTask(User $user, \App\Models\Project $project): bool
    {
        if ($user->role === 'admin') return true;
        
        return $project->owner_id === $user->id || $project->users->contains($user->id);
    }

    public function update(User $user, Task $task): bool
    {
        return $this->view($user, $task);
    }

    public function updateSprint(User $user, Task $task): bool
    {
        if ($user->role === 'admin') return true;

        $project = $task->project;
        if (!$project) return false;

        $hasRole = $project->users()
            ->where('user_id', $user->id)
            ->whereIn('project_user.role', ['Sprint master', 'Project manager'])
            ->exists();

        return $project->owner_id === $user->id || $hasRole;
    }

    public function delete(User $user, Task $task): bool
    {
        if ($user->role === 'admin') return true;

        // Task creator can archive their own task
        if ($task->created_by === $user->id) return true;

        // Project Manager or Sprint Master on the task's project
        $project = $task->project;
        if (!$project) return false;

        return $project->users()
            ->where('user_id', $user->id)
            ->whereIn('project_user.role', ['Project manager', 'Sprint master'])
            ->exists();
    }

    public function restore(User $user, Task $task): bool
    {
        if ($user->role === 'admin') return true;

        // Task creator can restore their own task
        if ($task->created_by === $user->id) return true;

        // Project Manager or Sprint Master on the task's project
        $project = $task->project;
        if (!$project) return false;

        return $project->users()
            ->where('user_id', $user->id)
            ->whereIn('project_user.role', ['Project manager', 'Sprint master'])
            ->exists();
    }

    public function forceDelete(User $user, Task $task): bool
    {
        return $user->role === 'admin';
    }

    public function updateStatus(User $user, Task $task): bool
    {
        return $this->view($user, $task);
    }

    public function cancel(User $user, Task $task): bool
    {
        if ($user->role === 'admin') return true;

        $project = $task->project;
        if (!$project) return false;

        $hasRole = $project->users()
            ->where('user_id', $user->id)
            ->whereIn('project_user.role', ['Sprint master', 'Project manager'])
            ->exists();

        return $project->owner_id === $user->id || $hasRole;
    }

    public function assign(User $user, Task $task): bool
    {
        if ($user->role === 'admin') return true;

        $project = $task->project;
        if (!$project) return false;

        $hasRole = $project->users()
            ->where('user_id', $user->id)
            ->whereIn('project_user.role', ['Sprint master', 'Developer', 'Project manager'])
            ->exists();

        return $project->owner_id === $user->id || $hasRole;
    }

    public function logTime(User $user, Task $task): bool
    {
        return $this->view($user, $task);
    }

    public function addComment(User $user, Task $task): bool
    {
        return $this->view($user, $task);
    }
}
