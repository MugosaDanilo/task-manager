<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Task;
use App\Notifications\TaskDeadlineNotification;
use App\Services\TaskHistoryService;
use Carbon\Carbon;

class CheckTaskDeadlines extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tasks:check-deadlines';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check task deadlines and notify assignees about overdue or upcoming tasks';

    /**
     * Execute the console command.
     */
    public function handle(TaskHistoryService $historyService): int
    {
        $today = Carbon::today();
        $tomorrow = Carbon::tomorrow();

        // --- 1. Overdue tasks: deadline < today, status != done, is_due = false ---
        $overdueTasks = Task::where('deadline', '<', $today)
            ->where('status', '!=', 'done')
            ->where('is_due', false)
            ->whereNotNull('deadline')
            ->with('assignees')
            ->get();

        $overdueTasksCount = 0;
        $overdueNotificationsCount = 0;
        foreach ($overdueTasks as $task) {
            // Flag task as due in the database
            $task->update(['is_due' => true]);
            $overdueTasksCount++;

            // Log to Activity Log
            $historyService->logSystemDueMarked($task);

            foreach ($task->assignees as $user) {
                $user->notify(new TaskDeadlineNotification($task, 'overdue'));
                $overdueNotificationsCount++;
            }
        }

        // --- 2. Due tomorrow: deadline == tomorrow, status != done ---
        $dueTomorrowTasks = Task::whereDate('deadline', $tomorrow)
            ->where('status', '!=', 'done')
            ->with('assignees')
            ->get();

        $dueTomorrowNotificationsCount = 0;
        foreach ($dueTomorrowTasks as $task) {
            foreach ($task->assignees as $user) {
                $user->notify(new TaskDeadlineNotification($task, 'due_tomorrow'));
                $dueTomorrowNotificationsCount++;
            }
        }

        $this->info("Deadline check complete:");
        $this->info("- {$overdueTasksCount} task(s) moved to 'due' status.");
        $this->info("- {$overdueNotificationsCount} overdue notification(s) sent.");
        $this->info("- {$dueTomorrowNotificationsCount} due-tomorrow notification(s) sent.");

        return Command::SUCCESS;
    }
}
