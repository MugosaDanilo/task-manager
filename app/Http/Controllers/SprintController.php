<?php

namespace App\Http\Controllers;

use App\Models\Sprint;
use App\Models\Task;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SprintController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'date_start' => ['required', 'date'],
            'date_end' => ['required', 'date', 'after_or_equal:date_start'],
            'status' => ['required', 'in:planned,active,completed,cancelled'],
            'project_id' => ['required', 'exists:projects,id'],
            'comment' => ['nullable', 'string'],
        ]);

        $project = \App\Models\Project::findOrFail($validated['project_id']);
        \Illuminate\Support\Facades\Gate::authorize('create', [\App\Models\Sprint::class, $project]);

        $validated['created_by'] = auth()->id();

        Sprint::create($validated);

        return back()->with('status', 'Sprint created successfully.');
    }

    public function show(Sprint $sprint)
    {
        $sprint->load(['project.owner', 'project.users', 'creator']);

        $tasks = Task::with(['timeTracking.user', 'comments.user', 'assignees'])
            ->where('sprint_id', $sprint->sprint_id)
            ->orderBy('task_id', 'asc')
            ->get();

        $assignableUsers = collect([$sprint->project->owner])
            ->filter()
            ->merge($sprint->project->users)
            ->unique('id')
            ->sortBy(function ($user) use ($sprint) {
                $priority = $user->id === $sprint->project->owner_id
                    ? 0
                    : (($user->pivot->role ?? null) === 'Sprint master' ? 1 : 2);

                return sprintf('%d-%s', $priority, strtolower($user->name));
            })
            ->map(function ($user) use ($sprint) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'project_role' => $user->id === $sprint->project->owner_id
                        ? 'Owner'
                        : ($user->pivot->role ?? 'Developer'),
                ];
            })
            ->values();

        return Inertia::render('Sprints/Show', [
            'sprint' => $sprint,
            'tasks' => $tasks,
            'assignableUsers' => $assignableUsers,
        ]);
    }

    public function update(Request $request, Sprint $sprint)
    {
        \Illuminate\Support\Facades\Gate::authorize('update', $sprint);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'date_start' => ['sometimes', 'required', 'date'],
            'date_end' => ['sometimes', 'required', 'date', 'after_or_equal:date_start'],
            'status' => ['sometimes', 'required', 'in:planned,active,completed,cancelled'],
            'project_id' => ['sometimes', 'required', 'exists:projects,id'],
            'comment' => ['nullable', 'string'],
        ]);

        $sprint->update($validated);

        return back()->with('status', 'Sprint updated successfully.');
    }

    public function destroy(Sprint $sprint)
    {
        \Illuminate\Support\Facades\Gate::authorize('delete', $sprint);

        $sprint->delete();

        return back()->with('status', 'Sprint deleted successfully.');
    }

    public function restore($id)
    {
        $sprint = Sprint::onlyTrashed()->findOrFail($id);

        \Illuminate\Support\Facades\Gate::authorize('restore', $sprint);

        $sprint->restore();

        return back()->with('status', 'Sprint restored successfully.');
    }
}
