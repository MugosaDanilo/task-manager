<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatisticsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_dashboard_button_on_projects_page(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        Project::create([
            'name' => 'Admin Project',
            'description' => 'Test project',
            'owner_id' => $admin->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]);

        $response = $this->actingAs($admin)->get(route('projects.index'));

        $response->assertOk();
        $response->assertSee('"component":"Dashboard"', false);
        $response->assertSee('"role":"admin"', false);
        $response->assertSee('"name":"Admin Project"', false);
    }

    public function test_regular_user_does_not_see_dashboard_button_on_projects_page(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $user = User::factory()->create([
            'role' => 'user',
            'email_verified_at' => now(),
        ]);

        $project = Project::create([
            'name' => 'Assigned Project',
            'description' => 'Visible to user',
            'owner_id' => $admin->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]);

        $project->users()->attach($user->id, ['role' => 'Developer']);

        $response = $this->actingAs($user)->get(route('projects.index'));

        $response->assertOk();
        $response->assertSee('"component":"Dashboard"', false);
        $response->assertSee('"role":"user"', false);
        $response->assertSee('"name":"Assigned Project"', false);
    }

    public function test_admin_can_open_statistics_page(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $project = Project::create([
            'name' => 'Project Alpha',
            'description' => 'Admin statistics project',
            'owner_id' => $admin->id,
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
        ]);

        $sprint = Sprint::create([
            'name' => 'Sprint 1',
            'date_start' => now()->subDays(2)->toDateString(),
            'date_end' => now()->addDays(3)->toDateString(),
            'status' => 'active',
            'created_by' => $admin->id,
            'project_id' => $project->id,
            'comment' => 'Test sprint',
        ]);

        Task::create([
            'name' => 'Task one',
            'description' => 'Todo task',
            'priority' => 'medium',
            'status' => 'todo',
            'story_points' => 3,
            'deadline' => now()->addDay()->toDateString(),
            'created_by' => $admin->id,
            'sprint_id' => $sprint->sprint_id,
        ]);

        Task::create([
            'name' => 'Task two',
            'description' => 'Done task',
            'priority' => 'high',
            'status' => 'done',
            'story_points' => 5,
            'deadline' => now()->subDay()->toDateString(),
            'created_by' => $admin->id,
            'sprint_id' => $sprint->sprint_id,
        ]);

        $response = $this->actingAs($admin)->get(route('statistics'));

        $response->assertOk();
        $response->assertSee('"component":"Statistics\/Statistics"', false);
        $response->assertSee('"role":"admin"', false);
        $response->assertSee('"total_projects":1', false);
        $response->assertSee('"total_sprints":1', false);
        $response->assertSee('"total_tasks":2', false);
        $response->assertSee('"todo_tasks":1', false);
        $response->assertSee('"done_tasks":1', false);
        $response->assertSee('"story_points":8', false);
        $response->assertSee('"name":"Project Alpha"', false);
    }

    public function test_regular_user_can_open_statistics_page_for_assigned_projects_only(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $user = User::factory()->create([
            'role' => 'user',
            'email_verified_at' => now(),
        ]);

        $visibleProject = Project::create([
            'name' => 'Visible Project',
            'description' => 'Assigned to user',
            'owner_id' => $admin->id,
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
        ]);

        $hiddenProject = Project::create([
            'name' => 'Hidden Project',
            'description' => 'Not assigned to user',
            'owner_id' => $admin->id,
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
        ]);

        $visibleProject->users()->attach($user->id, ['role' => 'Developer']);

        $visibleSprint = Sprint::create([
            'name' => 'Visible Sprint',
            'date_start' => now()->subDays(2)->toDateString(),
            'date_end' => now()->addDays(2)->toDateString(),
            'status' => 'active',
            'created_by' => $admin->id,
            'project_id' => $visibleProject->id,
            'comment' => null,
        ]);

        $hiddenSprint = Sprint::create([
            'name' => 'Hidden Sprint',
            'date_start' => now()->subDays(2)->toDateString(),
            'date_end' => now()->addDays(2)->toDateString(),
            'status' => 'active',
            'created_by' => $admin->id,
            'project_id' => $hiddenProject->id,
            'comment' => null,
        ]);

        Task::create([
            'name' => 'Visible Task',
            'description' => 'Visible task',
            'priority' => 'medium',
            'status' => 'review',
            'story_points' => 2,
            'deadline' => now()->addDay()->toDateString(),
            'created_by' => $admin->id,
            'sprint_id' => $visibleSprint->sprint_id,
        ]);

        Task::create([
            'name' => 'Hidden Task',
            'description' => 'Hidden task',
            'priority' => 'medium',
            'status' => 'done',
            'story_points' => 7,
            'deadline' => now()->addDay()->toDateString(),
            'created_by' => $admin->id,
            'sprint_id' => $hiddenSprint->sprint_id,
        ]);

        $response = $this->actingAs($user)->get(route('statistics'));

        $response->assertOk();
        $response->assertSee('"component":"Statistics\/Statistics"', false);
        $response->assertSee('"role":"user"', false);
        $response->assertSee('"total_projects":1', false);
        $response->assertSee('"total_sprints":1', false);
        $response->assertSee('"total_tasks":1', false);
        $response->assertSee('"review_tasks":1', false);
        $response->assertSee('"done_tasks":0', false);
        $response->assertSee('"story_points":2', false);
        $response->assertSee('"name":"Visible Project"', false);
        $response->assertDontSee('"name":"Hidden Project"', false);
    }
}