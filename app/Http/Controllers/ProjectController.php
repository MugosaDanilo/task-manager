<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    /**
     * Store a newly created project in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:projects'],
            'description' => ['nullable', 'string'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        Project::create([
            'name' => $request->name,
            'description' => $request->description,
            'owner_id' => auth()->id(),
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
        ]);

        return redirect()->route('dashboard')->with('status', 'Project created successfully.');
    }

    /**
     * Display the specified project.
     */
    public function show(Project $project): Response
    {
        $project->load('users', 'owner');
        $availableUsers = User::where('role', 'user')->whereNotIn('id', $project->users->pluck('id'))->get();

        // Load sprints for this project, ordered by date
        $sprints = \App\Models\Sprint::where('project_id', $project->id)
            ->orderBy('date_start', 'asc')
            ->get();

        // Load backlog tasks (excluding cancelled)
        $backlogTasks = \App\Models\Task::with(['assignees', 'creator', 'comments', 'timeTracking.user'])
            ->where('project_id', $project->id)
            ->whereNull('sprint_id')
            ->where('status', '!=', 'cancelled')
            ->get();

        // Load cancelled tasks
        $cancelledTasks = \App\Models\Task::with(['assignees', 'creator', 'comments', 'timeTracking.user'])
            ->where('project_id', $project->id)
            ->where('status', 'cancelled')
            ->get();

        $assignableUsers = collect([$project->owner])
            ->filter()
            ->merge($project->users)
            ->unique('id')
            ->sortBy(function ($user) use ($project) {
                $priority = $user->id === $project->owner_id
                    ? 0
                    : (($user->pivot->role ?? null) === 'Sprint master' ? 1 : 2);

                return sprintf('%d-%s', $priority, strtolower($user->name));
            })
            ->map(function ($user) use ($project) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'project_role' => $user->id === $project->owner_id
                        ? 'Owner'
                        : ($user->pivot->role ?? 'Developer'),
                ];
            })
            ->values();

        return Inertia::render('Projects/Show', [
            'project' => $project,
            'availableUsers' => $availableUsers,
            'assignableUsers' => $assignableUsers,
            'sprints' => $sprints,
            'backlogTasks' => $backlogTasks,
            'cancelledTasks' => $cancelledTasks,
        ]);
    }

    /**
     * Add user to project.
     */
    public function addUser(Request $request, Project $project)
    {
        $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'role' => ['required', 'in:Developer,Sprint master,Project manager'],
        ]);

        if (!$project->users()->where('user_id', $request->user_id)->exists()) {
            $project->users()->attach($request->user_id, ['role' => $request->role]);
        } else {
            $project->users()->updateExistingPivot($request->user_id, ['role' => $request->role]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'User added to project.');
    }

    /**
     * Update user role on project.
     */
    public function updateUserRole(Request $request, Project $project, User $user)
    {
        $request->validate([
            'role' => ['required', 'in:Developer,Sprint master,Project manager'],
        ]);

        if ($project->users()->where('user_id', $user->id)->exists()) {
            $project->users()->updateExistingPivot($user->id, ['role' => $request->role]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'User role updated successfully.');
    }

    /**
     * Remove user from project.
     */
    public function removeUser(Project $project, User $user)
    {
        $project->users()->detach($user->id);

        return redirect()->route('projects.show', $project)->with('status', 'User removed from project.');
    }

    public function destroy(Project $project)
    {
        $project->delete(); // soft delete

        return redirect()->route('dashboard')->with('status', 'Project deleted successfully.');
    }

    public function restore($id)
    {
        $project = Project::onlyTrashed()->findOrFail($id);

        $project->restore();

        return back()->with('status', 'Project restored successfully.');
    }
}
