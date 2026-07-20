<?php

namespace Tests\Unit;

use App\Http\Controllers\TaskController;
use App\Services\TaskHistoryService;
use App\Models\Sprint;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Mockery;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class TaskControllerTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_store_creates_task_and_redirects_to_sprint_show(): void
    {
        $user = new User();
        $user->id = 1;
        $this->be($user);

        $payload = [
            'name' => 'New task',
            'description' => 'Task description',
            'priority' => 'high',
            'status' => 'todo',
            'story_points' => 5,
            'deadline' => '2026-05-10',
        ];

        $request = Request::create('/dummy', 'POST', $payload);

        $sprint = new Sprint();
        $sprint->sprint_id = 1;

        $taskAlias = Mockery::mock('alias:App\Models\Task');
        $taskAlias->shouldReceive('create')
            ->once()
            ->with([
                'name' => 'New task',
                'description' => 'Task description',
                'priority' => 'high',
                'status' => 'todo',
                'task_type' => null,
                'story_points' => 5,
                'deadline' => '2026-05-10',
                'estimated_time' => null,
                'created_by' => 1,
                'project_id' => null,
                'sprint_id' => 1,
            ])
            ->andReturn($taskAlias);

        $taskAlias->shouldIgnoreMissing();

        $historyService = Mockery::mock(TaskHistoryService::class)->shouldIgnoreMissing();
        $controller = new TaskController($historyService);

        \Illuminate\Support\Facades\Gate::shouldReceive('authorize')->andReturn(true);

        $response = $controller->store($request, $sprint);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(route('sprints.show', 1), $response->getTargetUrl());
    }

    public function test_update_updates_task_and_redirects_to_sprint_show(): void
    {
        $payload = [
            'name' => 'Updated task',
            'description' => 'Updated description',
            'priority' => 'critical',
            'status' => 'in_progress',
            'story_points' => 8,
            'deadline' => '2026-06-01',
        ];

        $request = Request::create('/dummy', 'POST', $payload);

        $task = Mockery::mock(\App\Models\Task::class)->makePartial();
        $task->task_id = 4;
        $task->sprint_id = 2;
        $task->estimated_time = null;
        $task->task_type = null;
        $task->is_due = false;
        $task->shouldReceive('update')
            ->once()
            ->with([
                'name' => 'Updated task',
                'description' => 'Updated description',
                'priority' => 'critical',
                'status' => 'in_progress',
                'task_type' => null,
                'story_points' => 8,
                'deadline' => '2026-06-01',
                'estimated_time' => null,
                'sprint_id' => 2,
                'is_due' => false,
            ]);

        $historyService = Mockery::mock(TaskHistoryService::class)->shouldIgnoreMissing();
        $controller = new TaskController($historyService);

        $response = $controller->update($request, $task);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(route('sprints.show', 2), $response->getTargetUrl());
    }

    public function test_update_accepts_done_status(): void
    {
        $payload = [
            'name' => 'Finish task',
            'description' => 'Done now',
            'priority' => 'medium',
            'status' => 'done',
            'story_points' => 3,
            'deadline' => null,
        ];

        $request = Request::create('/dummy', 'POST', $payload);

        $task = Mockery::mock(\App\Models\Task::class)->makePartial();
        $task->sprint_id = 3;
        $task->estimated_time = null;
        $task->task_type = null;
        $task->is_due = false;
        $task->shouldReceive('update')
            ->once()
            ->with([
                'name' => 'Finish task',
                'description' => 'Done now',
                'priority' => 'medium',
                'status' => 'done',
                'task_type' => null,
                'story_points' => 3,
                'deadline' => null,
                'estimated_time' => null,
                'sprint_id' => 3,
                'is_due' => false,
            ]);

        $historyService = Mockery::mock(TaskHistoryService::class)->shouldIgnoreMissing();
        $controller = new TaskController($historyService);

        $response = $controller->update($request, $task);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(route('sprints.show', 3), $response->getTargetUrl());
    }

    public function test_destroy_deletes_task_and_redirects_to_sprint_show(): void
    {
        $task = Mockery::mock(\App\Models\Task::class)->makePartial();
        $task->sprint_id = 6;
        $task->shouldReceive('delete')->once();

        \Illuminate\Support\Facades\Gate::shouldReceive('authorize')->andReturn(true);

        $historyService = Mockery::mock(TaskHistoryService::class)->shouldIgnoreMissing();
        $controller = new TaskController($historyService);

        $request = Request::create('/dummy', 'DELETE');
        $response = $controller->destroy($request, $task);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(route('sprints.show', 6), $response->getTargetUrl());
    }

    public function test_update_status_updates_only_status_and_redirects(): void
    {
        $payload = [
            'status' => 'review',
        ];

        $request = Request::create('/dummy', 'POST', $payload);

        $task = Mockery::mock(\App\Models\Task::class)->makePartial();
        $task->sprint_id = 7;
        $task->shouldReceive('update')
            ->once()
            ->with([
                'status' => 'review',
            ]);

        \Illuminate\Support\Facades\Gate::shouldReceive('authorize')->andReturn(true);

        $historyService = Mockery::mock(TaskHistoryService::class)->shouldIgnoreMissing();
        $controller = new TaskController($historyService);

        $response = $controller->updateStatus($request, $task);

        $this->assertInstanceOf(RedirectResponse::class, $response);
    }
}
