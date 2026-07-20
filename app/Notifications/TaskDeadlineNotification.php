<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use App\Models\Task;

class TaskDeadlineNotification extends Notification
{
    use Queueable;

    public Task $task;
    public string $type; // 'overdue' or 'due_tomorrow'

    /**
     * Create a new notification instance.
     */
    public function __construct(Task $task, string $type)
    {
        $this->task = $task;
        $this->type = $type;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $url = $this->task->sprint_id 
            ? route('sprints.show', $this->task->sprint_id, false) . '?task=' . $this->task->task_id
            : route('projects.show', $this->task->project_id, false) . '?task=' . $this->task->task_id;

        $message = $this->type === 'overdue'
            ? "Task overdue: {$this->task->name} (deadline was {$this->task->deadline->format('d.m.Y')})"
            : "Task due tomorrow: {$this->task->name} (deadline {$this->task->deadline->format('d.m.Y')})";

        return [
            'kind' => 'task_deadline',
            'type' => $this->type,
            'sprint_id' => $this->task->sprint_id,
            'task_id' => $this->task->task_id,
            'deadline' => $this->task->deadline->toDateString(),
            'message' => $message,
            'url' => $url,
        ];
    }
}
