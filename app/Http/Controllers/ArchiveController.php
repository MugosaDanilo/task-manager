<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\Project;
use App\Models\Sprint;
use Illuminate\Http\Request;

class ArchiveController extends Controller
{
    public function index(Request $request)
    {
        $user      = auth()->user();
        $isAdmin   = $user->role === 'admin';
        $projectId = $request->input('project_id');
        $search    = $request->input('search');

        // ------------------------------------------------------------------
        // TASKS — non-admins see tasks they created OR tasks from projects
        //         where their role is Project manager or Sprint master
        // ------------------------------------------------------------------
        $archivableProjectIds = [];
        if (!$isAdmin) {
            $archivableProjectIds = $user->projects()
                ->whereIn('project_user.role', ['Project manager', 'Sprint master'])
                ->pluck('projects.id')
                ->toArray();
        }

        $tasks = Task::onlyTrashed()
            ->when(!$isAdmin, fn ($q) => $q->where(function ($q2) use ($user, $archivableProjectIds) {
                $q2->where('created_by', $user->id)
                   ->orWhereIn('project_id', $archivableProjectIds);
            }))
            ->when($projectId, fn ($q) => $q->where('pb_id', $projectId))
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->get()
            ->map(function ($task) use ($isAdmin, $user, $archivableProjectIds) {
                $task->user_can_restore      = $isAdmin || $task->created_by === $user->id || in_array($task->project_id, $archivableProjectIds);
                $task->user_can_force_delete = $isAdmin;
                return $task;
            });

        // ------------------------------------------------------------------
        // SPRINTS — non-admins only see sprints belonging to projects
        //           where their role is Sprint master (or owner)
        // ------------------------------------------------------------------
        $sprintMasterProjectIds = [];
        if (!$isAdmin) {
            $sprintMasterProjectIds = $user->projects()
                ->where(function ($q) use ($user) {
                    $q->where('projects.owner_id', $user->id)
                      ->orWhere('project_user.role', 'Sprint master');
                })
                ->pluck('projects.id')
                ->toArray();
        }

        $sprints = Sprint::onlyTrashed()
            ->when(!$isAdmin, fn ($q) => $q->whereIn('project_id', $sprintMasterProjectIds))
            ->when($projectId, fn ($q) => $q->where('project_id', $projectId))
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->get()
            ->map(function ($sprint) use ($isAdmin, $sprintMasterProjectIds) {
                $sprint->user_can_restore      = $isAdmin || in_array($sprint->project_id, $sprintMasterProjectIds);
                $sprint->user_can_force_delete = $isAdmin;
                return $sprint;
            });

        // ------------------------------------------------------------------
        // PROJECTS — non-admins only see projects where they are
        //            the owner or have role = Project manager
        // ------------------------------------------------------------------
        $projectManagerProjectIds = [];
        if (!$isAdmin) {
            $projectManagerProjectIds = Project::onlyTrashed()
                ->where(function ($q) use ($user) {
                    $q->where('owner_id', $user->id)
                      ->orWhereHas('users', function ($q2) use ($user) {
                          $q2->where('users.id', $user->id)
                             ->where('project_user.role', 'Project manager');
                      });
                })
                ->pluck('id')
                ->toArray();
        }

        $projects = Project::onlyTrashed()
            ->when(!$isAdmin, fn ($q) => $q->whereIn('id', $projectManagerProjectIds))
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->get()
            ->map(function ($project) use ($isAdmin, $projectManagerProjectIds) {
                $project->user_can_restore      = $isAdmin || in_array($project->id, $projectManagerProjectIds);
                $project->user_can_force_delete = $isAdmin;
                return $project;
            });

        return inertia('Archive/Index', [
            'tasks'   => $tasks,
            'projects' => $projects,
            'sprints'  => $sprints,
            'filters'  => [
                'project_id' => $projectId,
                'search'     => $search,
            ],
        ]);
    }


    // =====================================================================
    // RESTORE METHODS
    // =====================================================================

    public function restoreTask($id)
    {
        $task = Task::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $task);

        $task->restore();

        return back()->with('status', 'Task restored.');
    }

    public function restoreProject($id)
    {
        $project = Project::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $project);

        $project->restore();

        return back()->with('status', 'Project restored.');
    }

    public function restoreSprint($id)
    {
        $sprint = Sprint::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $sprint);

        $sprint->restore();

        return back()->with('status', 'Sprint restored.');
    }

    // =====================================================================
    // FORCE DELETE METHODS
    // =====================================================================

    public function forceDeleteTask($id)
    {
        $task = Task::onlyTrashed()->findOrFail($id);
        $this->authorize('forceDelete', $task);

        $task->forceDelete();

        return back()->with('status', 'Task permanently deleted.');
    }

    public function forceDeleteProject($id)
    {
        $project = Project::onlyTrashed()->findOrFail($id);
        $this->authorize('forceDelete', $project);

        $project->forceDelete();

        return back()->with('status', 'Project permanently deleted.');
    }

    public function forceDeleteSprint($id)
    {
        $sprint = Sprint::onlyTrashed()->findOrFail($id);
        $this->authorize('forceDelete', $sprint);

        $sprint->forceDelete();

        return back()->with('status', 'Sprint permanently deleted.');
    }
}
