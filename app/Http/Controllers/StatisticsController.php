<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StatisticsController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        if ($user->role === 'admin') {
            $projects = Project::with(['owner', 'users'])->get();
        } else {
            $projects = $user->projects()->with(['owner', 'users'])->get();
        }

        $projectIds = $projects->pluck('id');

        $sprints = $projectIds->isNotEmpty()
            ? Sprint::whereIn('project_id', $projectIds)->get()
            : collect();

        $sprintIds = $sprints->pluck('sprint_id');

        $tasks = $sprintIds->isNotEmpty()
            ? Task::whereIn('sprint_id', $sprintIds)->get()
            : collect();

        $today = Carbon::today()->toDateString();

        $todoCount = $tasks->where('status', 'todo')->count();
        $inProgressCount = $tasks->where('status', 'in_progress')->count();
        $reviewCount = $tasks->where('status', 'review')->count();
        $doneCount = $tasks->where('status', 'done')->count();

        $activeProjectsCount = $projects->filter(function ($project) use ($today) {
            return $project->start_date <= $today && $project->end_date >= $today;
        })->count();

        $completedProjectsCount = $projects->filter(function ($project) use ($today) {
            return $project->end_date < $today;
        })->count();

        $plannedProjectsCount = $projects->filter(function ($project) use ($today) {
            return $project->start_date > $today;
        })->count();

        $overdueTasksCount = $tasks->filter(function ($task) use ($today) {
            return $task->status !== 'done'
                && !empty($task->deadline)
                && $task->deadline < $today;
        })->count();

        $completionRate = $tasks->count() > 0
            ? round(($doneCount / $tasks->count()) * 100)
            : 0;

        if ($user->role === 'admin') {
            $teamMembersCount = User::count();
            $adminCount = User::where('role', 'admin')->count();
            $userCount = User::where('role', 'user')->count();
        } else {
            $teamMemberIds = collect();

            foreach ($projects as $project) {
                if ($project->owner_id) {
                    $teamMemberIds->push($project->owner_id);
                }

                foreach ($project->users as $assignedUser) {
                    $teamMemberIds->push($assignedUser->id);
                }
            }

            $teamMemberIds = $teamMemberIds->unique()->values();

            $teamMembersCount = $teamMemberIds->count();
            $adminCount = User::whereIn('id', $teamMemberIds)->where('role', 'admin')->count();
            $userCount = User::whereIn('id', $teamMemberIds)->where('role', 'user')->count();
        }

        $recentProjects = $projects
            ->sortByDesc('id')
            ->take(5)
            ->values();

        $personalStats = null;
        if ($user->role !== 'admin') {
            $personalStats = $projects->map(function ($project) use ($user) {
                $userTasks = Task::where('project_id', $project->id)
                    ->whereHas('assignees', function($q) use ($user) {
                        $q->where('users.id', $user->id);
                    })
                    ->with('timeTracking')
                    ->get();

                $completedTasksCount = $userTasks->where('status', 'done')->count();
                $trackedHours = $userTasks->sum(fn($t) => $t->timeTracking->where('user_id', $user->id)->sum('hours'));

                $tasks = $userTasks->map(function ($task) use ($user) {
                    return [
                        'task_id' => $task->task_id,
                        'name'    => $task->name,
                        'status'  => $task->status,
                        'tracked_hours' => round($task->timeTracking->where('user_id', $user->id)->sum('hours'), 2),
                    ];
                })->values();

                return [
                    'project_id'      => $project->id,
                    'project_name'    => $project->name,
                    'completed_tasks' => $completedTasksCount,
                    'tracked_hours'   => round($trackedHours, 2),
                    'total_tasks'     => $userTasks->count(),
                    'tasks'           => $tasks,
                ];
            });
        }

        // Gather all team members across visible projects for the report filter
        $allTeamMemberIds = collect();
        foreach ($projects as $project) {
            if ($project->owner_id) {
                $allTeamMemberIds->push($project->owner_id);
            }
            foreach ($project->users as $u) {
                $allTeamMemberIds->push($u->id);
            }
        }
        $teamMembers = User::whereIn('id', $allTeamMemberIds->unique())
            ->select('id', 'name', 'email')
            ->orderBy('name')
            ->get();

        // All tasks for the report table (with assignees, project, tracked hours)
        $reportTasks = Task::whereIn('project_id', $projectIds)
            ->with(['assignees:id,name', 'project:id,name', 'timeTracking'])
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($task) {
                return [
                    'task_id'      => $task->task_id,
                    'name'         => $task->name,
                    'status'       => $task->status,
                    'project'      => $task->project->name ?? '—',
                    'project_id'   => $task->project_id,
                    'priority'     => $task->priority,
                    'story_points' => $task->story_points,
                    'deadline'     => $task->deadline?->format('Y-m-d'),
                    'created_at'   => $task->created_at,
                    'tracked_hours'=> round($task->timeTracking->sum('hours'), 2),
                    'assignees'    => $task->assignees->map(fn($a) => ['id' => $a->id, 'name' => $a->name]),
                ];
            });

        return Inertia::render('Statistics/Statistics', [
            'stats' => [
                'total_projects' => $projects->count(),
                'active_projects' => $activeProjectsCount,
                'completed_projects' => $completedProjectsCount,
                'planned_projects' => $plannedProjectsCount,
                'total_sprints' => $sprints->count(),
                'total_tasks' => $tasks->count(),
                'todo_tasks' => $todoCount,
                'in_progress_tasks' => $inProgressCount,
                'review_tasks' => $reviewCount,
                'done_tasks' => $doneCount,
                'overdue_tasks' => $overdueTasksCount,
                'team_members' => $teamMembersCount,
                'admins' => $adminCount,
                'users' => $userCount,
                'completion_rate' => $completionRate,
                'story_points' => $tasks->sum('story_points'),
            ],
            'recentProjects' => $recentProjects,
            'personalStats' => $personalStats,
            'teamMembers' => $teamMembers,
            'reportTasks' => $reportTasks,
        ]);
    }

    public function project(Project $project)
    {
        $user = auth()->user();

        // Check if the user has permission to view this project's statistics
        if ($user->role !== 'admin' && $project->owner_id !== $user->id && !$project->users->contains($user->id)) {
            abort(403);
        }

        $project->load(['owner', 'users', 'sprints']);
        $tasks = Task::where('project_id', $project->id)->with(['assignees', 'timeTracking', 'sprint'])->get();

        $projectUsers = collect($project->users)
            ->concat($project->owner_id ? [User::find($project->owner_id)] : [])
            ->filter()
            ->unique('id');

        $userStats = $projectUsers->map(function ($pUser) use ($tasks) {
            $userTasks = $tasks->filter(function($t) use ($pUser) {
                return $t->assignees->contains('id', $pUser->id);
            });

            $estimatedHours = $userTasks->sum(function($t) use ($pUser) {
                return $t->timeTracking->where('user_id', $pUser->id)->where('type', 'estimate')->sum('hours');
            });

            $actualHours = $userTasks->sum(function($t) use ($pUser) {
                return $t->timeTracking->where('user_id', $pUser->id)->where('type', 'actual')->sum('hours');
            });

            return [
                'id' => $pUser->id,
                'name' => $pUser->name,
                'completed_tasks' => $userTasks->where('status', 'done')->count(),
                'uncompleted_tasks' => $userTasks->where('status', '!=', 'done')->count(),
                'estimated_hours' => round($estimatedHours, 2),
                'actual_hours' => round($actualHours, 2),
                'efficiency' => $actualHours > 0 && $estimatedHours > 0 ? round(($estimatedHours / $actualHours) * 100) : null,
                'tracked_hours' => round($userTasks->sum(function($t) use ($pUser) {
                    return $t->timeTracking->where('user_id', $pUser->id)->sum('hours');
                }), 2)
            ];
        })->values();

        $today = Carbon::today()->toDateString();
        $doneCount = $tasks->where('status', 'done')->count();
        
        $stats = [
            'total_tasks' => $tasks->count(),
            'todo_tasks' => $tasks->where('status', 'todo')->count(),
            'in_progress_tasks' => $tasks->where('status', 'in_progress')->count(),
            'review_tasks' => $tasks->where('status', 'review')->count(),
            'done_tasks' => $doneCount,
            'overdue_tasks' => $tasks->filter(function ($t) use ($today) {
                return $t->status !== 'done' && !empty($t->deadline) && $t->deadline < $today;
            })->count(),
            'story_points' => $tasks->sum('story_points'),
            'completion_rate' => $tasks->count() > 0 ? round(($doneCount / $tasks->count()) * 100) : 0,
            'total_tracked_hours' => round($tasks->sum(function($t) { return $t->timeTracking->sum('hours'); }), 2)
        ];

        return Inertia::render('Statistics/ProjectStatistics', [
            'project' => $project,
            'stats' => $stats,
            'userStats' => $userStats,
            'sprints' => $project->sprints,
            // Pass all tasks so frontend can filter them
            'tasks' => $tasks->map(function($t) {
                return [
                    'id' => $t->id,
                    'task_id' => $t->task_id,
                    'name' => $t->name,
                    'status' => $t->status,
                    'sprint_id' => $t->sprint_id,
                    'deadline' => $t->deadline?->format('Y-m-d'),
                    'story_points' => $t->story_points,
                    'priority' => $t->priority,
                    'assignees' => $t->assignees->map(fn($a) => ['id' => $a->id, 'name' => $a->name]),
                    'tracked_hours' => round($t->timeTracking->sum('hours'), 2)
                ];
            })
        ]);
    }
}
