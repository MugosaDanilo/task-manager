<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ProjectPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Project $project): bool
    {
        return $user->role === 'admin' 
            || $project->owner_id === $user->id
            || $project->users->contains($user->id);
    }

    public function create(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function update(User $user, Project $project): bool
    {
        return $user->role === 'admin';
    }

    public function delete(User $user, Project $project): bool
    {
        return $user->role === 'admin';
    }

    public function restore(User $user, Project $project): bool
    {
        if ($user->role === 'admin') return true;
        return $this->isProjectManager($user, $project);
    }

    public function forceDelete(User $user, Project $project): bool
    {
        return $user->role === 'admin';
    }

    private function isProjectManager(User $user, Project $project): bool
    {
        if ($project->owner_id === $user->id) {
            return true;
        }

        $pivotUser = $project->users->where('id', $user->id)->first();
        return $pivotUser && $pivotUser->pivot->role === 'Project manager';
    }

    public function addUser(User $user, Project $project): bool
    {
        return $user->role === 'admin' || $this->isProjectManager($user, $project);
    }

    public function updateUserRole(User $user, Project $project, User $targetUser): bool
    {
        if ($user->role === 'admin' || $project->owner_id === $user->id) {
            return true;
        }

        if ($this->isProjectManager($user, $project)) {
            return $user->id !== $targetUser->id;
        }

        return false;
    }

    public function removeUser(User $user, Project $project, User $targetUser): bool
    {
        if ($user->role === 'admin' || $project->owner_id === $user->id) {
            return true;
        }

        if ($this->isProjectManager($user, $project)) {
            return $user->id !== $targetUser->id;
        }

        return false;
    }
}
