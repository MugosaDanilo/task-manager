<?php

namespace App\Http\Controllers;

use App\Models\Sprint;
use App\Models\Task;
use App\Models\Comment;
use App\Events\TaskAssigned;
use App\Events\TaskCommented;
use App\Services\TaskHistoryService;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    protected TaskHistoryService $historyService;

    public function __construct(TaskHistoryService $historyService)
    {
        $this->historyService = $historyService;
    }

    public function storeProjectTask(Request $request, \App\Models\Project $project)
    {
        \Illuminate\Support\Facades\Gate::authorize('createProjectTask', [Task::class, $project]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'priority' => ['required', 'in:low,medium,high,critical'],
            'status' => ['required', 'in:todo,in_progress,review,done,due'],
            'task_type' => ['nullable', 'in:Feature,Bug,Technical Debt'],
            'story_points' => ['nullable', 'integer', 'min:0', 'max:100'],
            'deadline' => ['nullable', 'date'],
            'estimated_time' => ['nullable', 'numeric'],
            'assignees' => ['nullable', 'array'],
            'assignees.*' => ['exists:users,id'],
            'cancellation_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $assigneeIds = array_values(array_unique(array_map('intval', $validated['assignees'] ?? [])));

        $task = Task::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'priority' => $validated['priority'],
            'status' => $validated['status'],
            'task_type' => $validated['task_type'] ?? null,
            'story_points' => $validated['story_points'] ?? null,
            'deadline' => $validated['deadline'] ?? null,
            'estimated_time' => $validated['estimated_time'] ?? null,
            'created_by' => auth()->id(),
            'project_id' => $project->id,
            'sprint_id' => null,
        ]);

        $this->historyService->logCreation($task);

        if (!empty($assigneeIds)) {
            $task->assignees()->attach($assigneeIds);
            $this->dispatchTaskAssignedEvents($task, $assigneeIds);
            $this->historyService->logAssigneeChanges($task, [], $assigneeIds);
        }

        if (!empty($validated['estimated_time'])) {
            $task->timeTracking()->create([
                'user_id' => auth()->id(),
                'hours' => $validated['estimated_time'],
                'type' => 'estimate',
                'comment' => 'Initial estimate',
            ]);
        }

        return redirect()
            ->route('projects.show', $project->id)
            ->with('status', 'Task created successfully in Backlog.');
    }

    public function store(Request $request, Sprint $sprint)
    {
        \Illuminate\Support\Facades\Gate::authorize('create', [Task::class, $sprint]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'priority' => ['required', 'in:low,medium,high,critical'],
            'status' => ['required', 'in:todo,in_progress,review,done,due'],
            'task_type' => ['nullable', 'in:Feature,Bug,Technical Debt'],
            'story_points' => ['nullable', 'integer', 'min:0', 'max:100'],
            'deadline' => ['nullable', 'date'],
            'estimated_time' => ['nullable', 'numeric'],
            'assignees' => ['nullable', 'array'],
            'assignees.*' => ['exists:users,id'],
            'cancellation_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $assigneeIds = array_values(array_unique(array_map('intval', $validated['assignees'] ?? [])));

        $task = Task::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'priority' => $validated['priority'],
            'status' => $validated['status'],
            'task_type' => $validated['task_type'] ?? null,
            'story_points' => $validated['story_points'] ?? null,
            'deadline' => $validated['deadline'] ?? null,
            'estimated_time' => $validated['estimated_time'] ?? null,
            'created_by' => auth()->id(),
            'project_id' => $sprint->project_id,
            'sprint_id' => $sprint->sprint_id,
        ]);

        $this->historyService->logCreation($task);

        if (!empty($assigneeIds)) {
            $task->assignees()->attach($assigneeIds);
            $this->dispatchTaskAssignedEvents($task, $assigneeIds);
            $this->historyService->logAssigneeChanges($task, [], $assigneeIds);
        }

        if (!empty($validated['estimated_time'])) {
            $task->timeTracking()->create([
                'user_id' => auth()->id(),
                'hours' => $validated['estimated_time'],
                'type' => 'estimate',
                'comment' => 'Initial estimate',
            ]);
        }

        return redirect()
            ->route('sprints.show', $sprint->sprint_id)
            ->with('status', 'Task created successfully.');
    }

    public function update(Request $request, Task $task)
    {
        $wasDue = (bool) $task->is_due;
        $oldDeadline = $task->deadline ? $task->deadline->format('Y-m-d') : null;
        $originalEstimate = $task->estimated_time;

        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'priority' => ['required', 'in:low,medium,high,critical'],
            'status' => ['required', 'in:todo,in_progress,review,done,due,cancelled'],
            'task_type' => ['nullable', 'in:Feature,Bug,Technical Debt'],
            'story_points' => ['nullable', 'integer', 'min:0', 'max:100'],
            'deadline' => ['nullable', 'date'],
            'estimated_time' => ['nullable', 'numeric'],
            'sprint_id' => ['nullable', 'exists:sprints,sprint_id'],
            'assignees' => ['nullable', 'array'],
            'assignees.*' => ['exists:users,id'],
            'cancellation_reason' => ['required_if:status,cancelled', 'nullable', 'string', 'max:1000'],
            'deadline_extension_reason' => ['nullable', 'string', 'max:500'],
        ];

        $newDeadline = $request->input('deadline');

        $deadlineIsChanging = array_key_exists('deadline', $request->all())
            && $this->normalizeDate($newDeadline) !== $this->normalizeDate($oldDeadline);

        if ($wasDue && $deadlineIsChanging) {
            $rules['deadline_extension_reason'] = ['required', 'string', 'max:500'];
        }

        // Block all changes on due tasks until the deadline is extended
        if ($wasDue && !$deadlineIsChanging) {
            return back()->withErrors([
                'deadline' => 'This task is overdue. You must extend the deadline before making any other changes.',
            ]);
        }

        $validated = $request->validate($rules);
        
        // Capture original values before any changes
        $originalValues = [
            'name' => $task->name,
            'description' => $task->description,
            'priority' => $task->priority,
            'status' => $task->status,
            'story_points' => $task->story_points,
            'deadline' => $oldDeadline,
        ];

        $originalSprintId = $task->sprint_id;

        if (array_key_exists('sprint_id', $validated)) {
            if ($validated['sprint_id'] !== $task->sprint_id) {
                \Illuminate\Support\Facades\Gate::authorize('updateSprint', $task);

                if ($validated['sprint_id']) {
                    $newSprint = Sprint::findOrFail($validated['sprint_id']);

                    if ($newSprint->project_id !== $task->project_id) {
                        abort(403, 'Cannot move task to a sprint in another project.');
                    }
                }

                $task->sprint_id = $validated['sprint_id'];
            }
        }

        $assigneeIds = array_values(array_unique(array_map('intval', $validated['assignees'] ?? [])));

        $previousAssigneeIds = $task->assignees()
            ->pluck('users.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $resolvedDeadline = array_key_exists('deadline', $validated)
            ? $validated['deadline']
            : $task->deadline;

        $shouldClearDue = false;

        if ($wasDue && $deadlineIsChanging && $resolvedDeadline) {
            if (\Carbon\Carbon::parse($resolvedDeadline)->gte(\Carbon\Carbon::today())) {
                $shouldClearDue = true;
            }
        }

        $task->update([
            'name' => $validated['name'],
            'description' => array_key_exists('description', $validated)
                ? $validated['description']
                : $task->description,
            'priority' => $validated['priority'],
            'status' => $validated['status'],
            'task_type' => array_key_exists('task_type', $validated) ? $validated['task_type'] : $task->task_type,
            'story_points' => array_key_exists('story_points', $validated) ? $validated['story_points'] : $task->story_points,
            'deadline' => $resolvedDeadline,
            'estimated_time' => $validated['estimated_time'] ?? $task->estimated_time,
            'sprint_id' => $task->sprint_id,
            'is_due' => $shouldClearDue ? false : $task->is_due,
        ]);

        $deadlineExtensionLogged = false;

        if ($deadlineIsChanging && $wasDue && !empty($validated['deadline_extension_reason'])) {
            $this->historyService->logDeadlineExtension(
                $task,
                $oldDeadline,
                $validated['deadline'] ?? null,
                $validated['deadline_extension_reason'],
                true
            );

            $deadlineExtensionLogged = true;

            if ($shouldClearDue) {
                $this->historyService->log(
                    $task,
                    'due_cleared',
                    'is_due',
                    'true',
                    'false',
                    'Task is no longer due after deadline extension.'
                );
            }
        }

        $updatedValues = [
            'name' => $validated['name'],
            'description' => array_key_exists('description', $validated)
                ? $validated['description']
                : $originalValues['description'],
            'priority' => $validated['priority'],
            'status' => $validated['status'],
            'story_points' => array_key_exists('story_points', $validated)
                ? $validated['story_points']
                : $originalValues['story_points'],
            'deadline' => array_key_exists('deadline', $validated)
                ? $validated['deadline']
                : $originalValues['deadline'],
        ];

        if ($deadlineExtensionLogged) {
            unset($originalValues['deadline'], $updatedValues['deadline']);
        }

        $this->historyService->logFieldChanges($task, $originalValues, $updatedValues);

        $this->historyService->logSprintChange($task, $originalSprintId, $task->sprint_id);

        if (array_key_exists('assignees', $validated)) {
            $task->assignees()->sync($assigneeIds);

            $this->dispatchTaskAssignedEvents(
                $task,
                array_values(array_diff($assigneeIds, $previousAssigneeIds))
            );

            $this->historyService->logAssigneeChanges($task, $previousAssigneeIds, $assigneeIds);
        }

        // Keep File 1 behavior: only create estimate history when estimate actually changed.
        if (array_key_exists('estimated_time', $validated) && !empty($validated['estimated_time'])) {
            if ((float) $validated['estimated_time'] !== (float) $originalEstimate) {
                $task->timeTracking()->create([
                    'user_id' => auth()->id(),
                    'hours' => $validated['estimated_time'],
                    'type' => 'estimate',
                    'comment' => 'Estimate updated',
                ]);
            }
        }



        if ($request->wantsJson()) {
            return response()->json(['status' => 'Task updated successfully.']);
        }

        if ($task->sprint_id) {
            return redirect()
                ->route('sprints.show', $task->sprint_id)
                ->with('status', 'Task updated successfully.');
        }

        return redirect()
            ->route('projects.show', $task->project_id)
            ->with('status', 'Task updated successfully.');
    }

    /**
     * Normalize a date value for comparison.
     */
    private function normalizeDate($value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        try {
            return \Carbon\Carbon::parse($value)->format('Y-m-d');
        } catch (\Exception $e) {
            return (string) $value;
        }
    }

    public function updateSprint(Request $request, Task $task)
    {
        $validated = $request->validate([
            'sprint_id' => ['nullable', 'exists:sprints,sprint_id'],
        ]);

        $oldSprintId = $task->sprint_id;
        $oldStatus = $task->status;

        if ($validated['sprint_id']) {
            $newSprint = Sprint::findOrFail($validated['sprint_id']);

            if ($newSprint->project_id !== $task->project_id) {
                abort(403, 'Cannot move task to a sprint in another project.');
            }
        }

        $task->update([
            'sprint_id' => $validated['sprint_id'],
            'status' => $oldStatus === 'cancelled' ? 'todo' : $oldStatus,
        ]);

        if ($oldStatus === 'cancelled') {
            $this->historyService->log(
                $task,
                'status_changed',
                'status',
                'cancelled',
                'todo'
            );
        }

        $this->historyService->logSprintChange($task, $oldSprintId, $validated['sprint_id']);

        return back()->with('status', 'Task moved successfully.');
    }

    public function destroy(Request $request, Task $task)
    {
        $this->authorize('delete', $task);

        $sprintId = $task->sprint_id;
        $projectId = $task->project_id;

        $task->delete();

        if ($sprintId) {
            return redirect()
                ->route('sprints.show', $sprintId)
                ->with('status', 'Task removed successfully.');
        }

        return redirect()
            ->route('projects.show', $projectId)
            ->with('status', 'Task removed successfully.');
    }

    public function updateStatus(Request $request, Task $task)
    {
        // Block status changes on overdue tasks until the deadline is extended
        if ($task->is_due) {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'This task is overdue. You must extend the deadline before changing its status.',
                ], 422);
            }
            return back()->withErrors([
                'status' => 'This task is overdue. You must extend the deadline before changing its status.',
            ]);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:todo,in_progress,review,done,due,cancelled'],
            'cancellation_reason' => ['required_if:status,cancelled', 'nullable', 'string', 'max:1000'],
        ]);

        if ($validated['status'] === 'cancelled') {
            $this->authorize('cancel', $task);
        } else {
            $this->authorize('updateStatus', $task);
        }

        $oldStatus = $task->status;
        $oldSprintId = $task->sprint_id;

        $updateData = ['status' => $validated['status']];
        if ($validated['status'] === 'cancelled' && $task->sprint_id !== null) {
            $updateData['sprint_id'] = null;
        }

        $task->update($updateData);



        if ($oldStatus !== $validated['status']) {
            $comment = null;
            if ($validated['status'] === 'cancelled' && !empty($validated['cancellation_reason'])) {
                $comment = 'Reason: ' . $validated['cancellation_reason'];
            }

            $this->historyService->log(
                $task,
                'status_changed',
                'status',
                $oldStatus,
                $validated['status'],
                $comment
            );

            if ($validated['status'] === 'done') {
                $task->load(['timeTracking', 'assignees']);

                $estimatedHours = $task->timeTracking->where('type', 'estimate')->sum('hours');
                $actualHours    = $task->timeTracking->where('type', 'actual')->sum('hours');
                $efficiency     = $estimatedHours > 0 && $actualHours > 0 ? round(($estimatedHours / $actualHours) * 100) : null;

                $this->historyService->log(
                    $task,
                    'task_closed',
                    'closure_report',
                    null,
                    json_encode([
                        'estimated_hours' => round($estimatedHours, 2),
                        'actual_hours'    => round($actualHours, 2),
                        'efficiency'      => $efficiency,
                        'completed_at'    => now()->toIso8601String(),
                        'was_overdue'     => (bool) $task->is_due,
                    ]),
                    'Task completed — final efficiency report generated.'
                );
            }
        }



        if ($request->wantsJson()) {
            return response()->json(['status' => 'Status updated successfully.']);
        }

        if ($task->sprint_id) {
            return redirect()->route('sprints.show', $task->sprint_id);
        }

        return redirect()->route('projects.show', $task->project_id);
    }

    public function logTime(Request $request, Task $task)
    {
        $validated = $request->validate([
            'hours' => ['required', 'numeric', 'min:0.25'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        $task->timeTracking()->create([
            'user_id' => auth()->id(),
            'hours' => $validated['hours'],
            'type' => 'actual',
            'comment' => $validated['comment'] ?? null,
        ]);

        return back()->with('status', 'Time logged successfully.');
    }

    public function addComment(Request $request, Task $task)
    {
        $validated = $request->validate([
            'content' => ['required', 'string', 'max:1000'],
            'parent_id' => ['nullable', 'exists:comments,id'],
        ]);

        $comment = $task->comments()->create([
            'user_id' => auth()->id(),
            'content' => $validated['content'],
            'parent_id' => $validated['parent_id'] ?? null,
        ]);

        $comment->load('user');

        event(new TaskCommented($task, $comment));

        if ($request->wantsJson()) {
            return response()->json([
                'comment' => $comment,
                'status' => 'Comment added successfully.',
            ]);
        }

        return back()->with('status', 'Comment added successfully.');
    }

    public function deleteComment(Request $request, Comment $comment)
    {
        $comment->delete();

        if ($request->wantsJson()) {
            return response()->json(['status' => 'Comment deleted successfully.']);
        }

        return back()->with('status', 'Comment deleted successfully.');
    }

    public function updateComment(Request $request, Comment $comment)
    {
        $validated = $request->validate([
            'content' => ['required', 'string', 'max:1000'],
        ]);

        $comment->update([
            'content' => $validated['content'],
        ]);

        $comment->load('user');

        if ($request->wantsJson()) {
            return response()->json([
                'comment' => $comment,
                'status' => 'Comment updated successfully.',
            ]);
        }

        return back()->with('status', 'Comment updated successfully.');
    }

    public function assignUser(Request $request, Task $task)
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
        ]);

        $wasAlreadyAssigned = $task->assignees()
            ->where('users.id', $validated['user_id'])
            ->exists();

        $task->assignees()->syncWithoutDetaching([$validated['user_id']]);

        if (!$wasAlreadyAssigned) {
            event(new TaskAssigned($task, $validated['user_id']));

            $this->historyService->logAssigneeChanges(
                $task,
                [],
                [(int) $validated['user_id']]
            );
        }

        if ($request->wantsJson()) {
            return response()->json(['status' => 'Task assigned successfully.']);
        }

        return back()->with('status', 'Task assigned successfully.');
    }

    /**
     * Return the activity log for a specific task.
     */
    public function activityLog(Task $task)
    {
        $this->authorize('view', $task);

        $history = $task->history()
            ->with('user:id,name,email')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($history);
    }

    private function dispatchTaskAssignedEvents(Task $task, array $userIds): void
    {
        foreach (array_unique($userIds) as $userId) {
            event(new TaskAssigned($task, $userId));
        }
    }

    public function restore($id)
    {
        $task = Task::onlyTrashed()->findOrFail($id);

        $task->restore();

        return back()->with('status', 'Task restored successfully.');
    }
}