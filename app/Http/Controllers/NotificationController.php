<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $notifications = $request->user()
            ->unreadNotifications()
            ->latest()
            ->get();

        $taskIds = $notifications
            ->pluck('data.task_id')
            ->filter()
            ->map(fn ($taskId) => (int) $taskId)
            ->unique()
            ->values();

        $tasksById = $taskIds->isEmpty()
            ? collect()
            : Task::query()
                ->select(['task_id', 'sprint_id'])
                ->whereIn('task_id', $taskIds)
                ->get()
                ->keyBy('task_id');

        return response()->json([
            'notifications' => $notifications->map(
                fn (DatabaseNotification $notification) => $this->serializeNotification($notification, $tasksById)
            )->values(),
        ]);
    }

    public function destroy(Request $request, string $notificationId): JsonResponse
    {
        $notification = $request->user()
            ->notifications()
            ->whereKey($notificationId)
            ->firstOrFail();

        $notification->delete();

        return response()->json([], 204);
    }

    private function serializeNotification(DatabaseNotification $notification, Collection $tasksById): array
    {
        $data = $notification->data;
        $taskId = isset($data['task_id']) ? (int) $data['task_id'] : null;
        $commentId = isset($data['comment_id']) ? (int) $data['comment_id'] : null;
        $task = $taskId ? $tasksById->get($taskId) : null;
        $destinationUrl = $data['url'] ?? $this->buildDestinationUrl($task?->sprint_id, $taskId, $commentId);

        return [
            'id' => $notification->id,
            'type' => $notification->type,
            'kind' => $data['kind'] ?? ($commentId ? 'task_comment' : 'task_assigned'),
            'message' => $data['message'] ?? 'You have a new notification.',
            'task_id' => $taskId,
            'comment_id' => $commentId,
            'destination_url' => $destinationUrl ?: '/',
            'created_at' => optional($notification->created_at)?->toIso8601String(),
        ];
    }

    private function buildDestinationUrl(?int $sprintId, ?int $taskId, ?int $commentId = null): ?string
    {
        if (!$sprintId || !$taskId) {
            return null;
        }

        $query = http_build_query(array_filter([
            'task' => $taskId,
            'comment' => $commentId,
        ]));

        return route('sprints.show', $sprintId, false).($query ? "?{$query}" : '');
    }
}
