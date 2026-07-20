<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\Task;

class TaskAssignedNotification extends Notification
{
    use Queueable;

    public $task;

    /**
     * Create a new notification instance.
     */
    public function __construct(Task $task)
    {
        $this->task = $task;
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

        return [
            'kind' => 'task_assigned',
            'sprint_id' => $this->task->sprint_id,
            'task_id' => $this->task->task_id,
            'message' => "New task assigned: {$this->task->name}",
            'url' => $url,
        ];
    }
}
