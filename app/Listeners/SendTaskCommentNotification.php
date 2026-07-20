<?php

namespace App\Listeners;

use App\Events\TaskCommented;
use App\Models\Task;
use App\Notifications\TaskCommentNotification;
use Illuminate\Support\Collection;

class SendTaskCommentNotification
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(TaskCommented $event): void
    {
        $task = $event->task->loadMissing([
            'assignees',
            'sprint.project.owner',
            'sprint.project.users',
        ]);
        $comment = $event->comment->loadMissing('user');

        $recipients = $task->assignees
            ->concat($this->mentionedUsers($task, $comment->content))
            ->unique('id')
            ->reject(fn ($user) => $user->id === $comment->user_id)
            ->values();

        foreach ($recipients as $recipient) {
            $recipient->notify(new TaskCommentNotification($task, $comment));
        }
    }

    private function mentionedUsers(Task $task, string $content): Collection
    {
        $project = $task->sprint?->project;

        if (!$project) {
            return collect();
        }

        $candidates = $project->users
            ->concat([$project->owner])
            ->filter(fn ($user) => $user && filled($user->name))
            ->unique('id')
            ->sortByDesc(fn ($user) => strlen($this->normalizeWhitespace($user->name)))
            ->values();

        $workingContent = $content;
        $mentionedUserIds = [];

        foreach ($candidates as $candidate) {
            $pattern = $this->mentionPattern($candidate->name);

            if (!$pattern) {
                continue;
            }

            $matchCount = preg_match_all($pattern, $workingContent, $matches, PREG_OFFSET_CAPTURE);

            if (!$matchCount) {
                continue;
            }

            $mentionedUserIds[] = $candidate->id;

            foreach (array_reverse($matches[0]) as [$matchedText, $offset]) {
                $workingContent = substr_replace(
                    $workingContent,
                    str_repeat(' ', strlen($matchedText)),
                    $offset,
                    strlen($matchedText)
                );
            }
        }

        return $candidates
            ->whereIn('id', $mentionedUserIds)
            ->values();
    }

    private function mentionPattern(?string $name): ?string
    {
        $normalizedName = $this->normalizeWhitespace($name);

        if ($normalizedName === '') {
            return null;
        }

        $nameParts = preg_split('/\s+/u', $normalizedName, -1, PREG_SPLIT_NO_EMPTY);

        if (empty($nameParts)) {
            return null;
        }

        $escapedName = implode('\s+', array_map(
            static fn ($part) => preg_quote($part, '/'),
            $nameParts
        ));

        return '/(?<![\p{L}\p{N}_])@'.$escapedName.'(?=$|[\s\p{P}])/iu';
    }

    private function normalizeWhitespace(?string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $value ?? ''));
    }
}
