<?php

namespace App\Policies;

use App\Models\Sprint;
use App\Models\User;
use App\Models\Project;
use Illuminate\Auth\Access\HandlesAuthorization;

class SprintPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Sprint $sprint): bool
    {
        if ($user->role === 'admin') return true;
        
        $project = $sprint->project;
        if (!$project) return false;
        return $project->owner_id === $user->id || $project->users->contains($user->id);
    }

    public function create(User $user, Project $project): bool
    {
        if ($user->role === 'admin') return true;
        if ($project->owner_id === $user->id) return true;

        $hasRole = $project->users()
            ->where('user_id', $user->id)
            ->whereIn('project_user.role', ['Sprint master', 'Project manager'])
            ->exists();

        return $hasRole;
    }

    public function update(User $user, Sprint $sprint): bool
    {
        if ($user->role === 'admin') return true;
        
        $project = $sprint->project;
        if (!$project) return false;

        if ($project->owner_id === $user->id) return true;

        $hasRole = $project->users()
            ->where('user_id', $user->id)
            ->whereIn('project_user.role', ['Sprint master', 'Project manager'])
            ->exists();

        return $hasRole;
    }

    public function delete(User $user, Sprint $sprint): bool
    {
        return $this->update($user, $sprint);
    }

    public function restore(User $user, Sprint $sprint): bool
    {
        return $this->update($user, $sprint);
    }

    public function forceDelete(User $user, Sprint $sprint): bool
    {
        return $user->role === 'admin';
    }
}
