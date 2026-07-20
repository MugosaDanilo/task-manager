<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\Task;
use App\Models\Comment;

class TaskCommentNotification extends Notification
{
    use Queueable;

    public $task;
    public $comment;

    /**
     * Create a new notification instance.
     */
    public function __construct(Task $task, Comment $comment)
    {
        $this->task = $task;
        $this->comment = $comment;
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
        $userName = $this->comment->user ? $this->comment->user->name : 'Neko';
        $url = $this->task->sprint_id 
            ? route('sprints.show', $this->task->sprint_id, false) . '?task=' . $this->task->task_id . '&comment=' . $this->comment->id
            : route('projects.show', $this->task->project_id, false) . '?task=' . $this->task->task_id . '&comment=' . $this->comment->id;

        return [
            'kind' => 'task_comment',
            'sprint_id' => $this->task->sprint_id,
            'task_id' => $this->task->task_id,
            'comment_id' => $this->comment->id,
            'message' => "{$userName} mentioned you in comment on task: {$this->task->name}",
            'url' => $url,
        ];
    }
}
