<?php

namespace App\Services;

use App\Models\Task;
use App\Models\TaskHistory;
use App\Models\User;
use App\Models\Sprint;

class TaskHistoryService
{
    /**
     * Core logging method — writes a single entry to task_history.
     */
    public function log(
        Task $task,
        string $actionType,
        ?string $fieldName = null,
        $oldValue = null,
        $newValue = null,
        ?string $comment = null
    ): TaskHistory {
        return TaskHistory::create([
            'task_id'     => $task->task_id,
            'user_id'     => auth()->id(),
            'action_type' => $actionType,
            'field_name'  => $fieldName,
            'old_value'   => $oldValue !== null ? (string) $oldValue : null,
            'new_value'   => $newValue !== null ? (string) $newValue : null,
            'comment'     => $comment,
        ]);
    }

    /**
     * Log task creation event.
     */
    public function logCreation(Task $task): void
    {
        $this->log($task, 'task_created', null, null, null, 'Task created');
    }

    /**
     * Compare original and updated values for tracked fields and log each change.
     *
     * @param Task  $task     The task instance (already updated).
     * @param array $original Key-value pairs of original field values.
     * @param array $updated  Key-value pairs of new field values.
     */
    public function logFieldChanges(Task $task, array $original, array $updated): void
    {
        $trackedFields = [
            'status'       => 'status_changed',
            'priority'     => 'priority_changed',
            'story_points' => 'story_points_changed',
            'name'         => 'name_changed',
            'description'  => 'description_changed',
            'deadline'     => 'deadline_changed',
        ];

        foreach ($trackedFields as $field => $actionType) {
            if (!array_key_exists($field, $original) || !array_key_exists($field, $updated)) {
                continue;
            }

            $oldVal = $this->normalizeValue($original[$field]);
            $newVal = $this->normalizeValue($updated[$field]);

            if ($oldVal !== $newVal) {
                $this->log(
                    $task,
                    $actionType,
                    $field,
                    $original[$field],
                    $updated[$field]
                );
            }
        }
    }

    /**
     * Log a sprint change (sprint ↔ backlog movement).
     */
    public function logSprintChange(Task $task, $oldSprintId, $newSprintId): void
    {
        if ($this->normalizeValue($oldSprintId) === $this->normalizeValue($newSprintId)) {
            return;
        }

        $oldLabel = $this->resolveSprintLabel($oldSprintId);
        $newLabel = $this->resolveSprintLabel($newSprintId);

        $this->log(
            $task,
            'sprint_changed',
            'sprint_id',
            $oldLabel,
            $newLabel
        );
    }

    /**
     * Detect assigned/unassigned users by diffing ID arrays.
     */
    public function logAssigneeChanges(Task $task, array $oldIds, array $newIds): void
    {
        $assigned   = array_values(array_diff($newIds, $oldIds));
        $unassigned = array_values(array_diff($oldIds, $newIds));

        foreach ($assigned as $userId) {
            $userName = $this->resolveUserName($userId);
            $this->log($task, 'user_assigned', 'assignee', null, $userName);
        }

        foreach ($unassigned as $userId) {
            $userName = $this->resolveUserName($userId);
            $this->log($task, 'user_unassigned', 'assignee', $userName, null);
        }
    }

    /**
     * Resolve a sprint ID to a human-readable label.
     */
    private function resolveSprintLabel($sprintId): string
    {
        if (empty($sprintId)) {
            return 'Backlog';
        }

        $sprint = Sprint::find($sprintId);

        return $sprint ? $sprint->name : "Sprint #{$sprintId}";
    }

    /**
     * Resolve a user ID to a name.
     */
    private function resolveUserName($userId): string
    {
        $user = User::find($userId);

        return $user ? $user->name : "User #{$userId}";
    }

    /**
     * Normalize a value for comparison (treats null, '', and empty consistently).
     */
    private function normalizeValue($value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return (string) $value;
    }

    /**
     * Log that the system automatically marked a task as due (no authenticated user).
     */
    public function logSystemDueMarked(Task $task): void
    {
        TaskHistory::create([
            'task_id'     => $task->task_id,
            'user_id'     => null,
            'action_type' => 'due_marked',
            'field_name'  => 'is_due',
            'old_value'   => 'false',
            'new_value'   => 'true',
            'comment'     => 'System marked this task as Due because the deadline was missed.',
        ]);
    }

    /**
     * Log a deadline extension with a required reason.
     */
    public function logDeadlineExtension(Task $task, $oldDeadline, $newDeadline, string $reason, bool $wasDue = false): void
    {
        $oldLabel = $oldDeadline ? (string) $oldDeadline : 'none';
        $newLabel = $newDeadline ? (string) $newDeadline : 'none';

        $comment = $reason;
        if ($wasDue) {
            $comment = "Reason: {$reason}";
        }

        $this->log(
            $task,
            'deadline_extended',
            'deadline',
            $oldLabel,
            $newLabel,
            $comment
        );
    }
}
