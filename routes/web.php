<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\SprintController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\StatisticsController;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\HomeController;

Route::get('/projects', function () {
    $user = auth()->user();
    if ($user->role === 'admin') {
        $projects = Project::with('owner')->get();
    } else {
        $projects = $user->projects()->with('owner')->get();
    }

    return Inertia::render('Dashboard', [
        'projects' => $projects,
    ]);
})->middleware(['auth', 'verified'])->name('projects.index');

Route::get('/', [HomeController::class, 'index'])->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/dashboard', function () {
    return redirect('/');
});

Route::middleware('auth')->group(function () {
    Route::get('/statistics', [StatisticsController::class, 'index'])->name('statistics');

    Route::get('/statistics/projects/{project}', [StatisticsController::class, 'project'])->name('statistics.project');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::prefix('api')->group(function () {
        Route::get('/notifications', [NotificationController::class, 'index'])->name('api.notifications.index');
        Route::delete('/notifications/{notificationId}', [NotificationController::class, 'destroy'])->name('api.notifications.destroy');
    });

    Route::middleware('can:manage-users')->group(function () {
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });

    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store')->middleware('can:create,App\Models\Project');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show')->middleware('can:view,project');
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy')->middleware('can:delete,project');
    Route::post('/projects/{project}/users', [ProjectController::class, 'addUser'])->name('projects.add-user')->middleware('can:addUser,project');
    Route::put('/projects/{project}/users/{user}', [ProjectController::class, 'updateUserRole'])->name('projects.update-user-role')->middleware('can:updateUserRole,project,user');
    Route::delete('/projects/{project}/users/{user}', [ProjectController::class, 'removeUser'])->name('projects.remove-user')->middleware('can:removeUser,project,user');
    Route::patch('/projects/{id}/restore', [ProjectController::class, 'restore'])
        ->name('projects.restore');

    Route::post('/sprints', [SprintController::class, 'store'])->name('sprints.store');
    Route::put('/sprints/{sprint}', [SprintController::class, 'update'])->name('sprints.update')->middleware('can:update,sprint');
    Route::delete('/sprints/{sprint}', [SprintController::class, 'destroy'])->name('sprints.destroy')->middleware('can:delete,sprint');
    Route::get('/sprints/{sprint}', [SprintController::class, 'show'])->name('sprints.show')->middleware('can:view,sprint');
    Route::patch('/sprints/{id}/restore', [SprintController::class, 'restore'])
        ->name('sprints.restore');

    Route::post('/projects/{project}/tasks', [TaskController::class, 'storeProjectTask'])->name('projects.tasks.store');
    Route::post('/sprints/{sprint}/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update')->middleware('can:update,task');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy')->middleware('can:delete,task');
    Route::patch('/tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.update-status')->middleware('can:updateStatus,task');
    Route::patch('/tasks/{task}/sprint', [TaskController::class, 'updateSprint'])->name('tasks.update-sprint')->middleware('can:updateSprint,task');
    Route::post('/tasks/{task}/assign', [TaskController::class, 'assignUser'])->name('tasks.assign')->middleware('can:assign,task');
    Route::post('/tasks/{task}/log-time', [TaskController::class, 'logTime'])->name('tasks.log-time')->middleware('can:logTime,task');
    Route::post('/tasks/{task}/comments', [TaskController::class, 'addComment'])->name('tasks.add-comment')->middleware('can:addComment,task');
    Route::delete('/comments/{comment}', [TaskController::class, 'deleteComment'])->name('comments.destroy')->middleware('can:delete,comment');
    Route::put('/comments/{comment}', [TaskController::class, 'updateComment'])->name('comments.update')->middleware('can:update,comment');
    Route::patch('/tasks/{id}/restore', [TaskController::class, 'restore'])
        ->name('tasks.restore');
    Route::get('/tasks/{task}/activity', [TaskController::class, 'activityLog'])
        ->name('tasks.activity')
        ->middleware('can:view,task');


    Route::get('/archived', [ArchiveController::class, 'index'])->name('archive.index');
    // RESTORE
    Route::patch('/archive/tasks/{id}/restore', [ArchiveController::class, 'restoreTask']);
    Route::patch('/archive/projects/{id}/restore', [ArchiveController::class, 'restoreProject']);
    Route::patch('/archive/sprints/{id}/restore', [ArchiveController::class, 'restoreSprint']);
    // FORCE DELETE
    Route::delete('/archive/tasks/{id}', [ArchiveController::class, 'forceDeleteTask']);
    Route::delete('/archive/projects/{id}', [ArchiveController::class, 'forceDeleteProject']);
    Route::delete('/archive/sprints/{id}', [ArchiveController::class, 'forceDeleteSprint']);
});

require __DIR__ . '/auth.php';
