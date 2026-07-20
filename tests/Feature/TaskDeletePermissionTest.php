<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskDeletePermissionTest extends TestCase
{
    use RefreshDatabase;

    private function seedProjectWithTask(): array
    {
        $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $pm    = User::factory()->create(['role' => 'user', 'email_verified_at' => now()]);
        $sm    = User::factory()->create(['role' => 'user', 'email_verified_at' => now()]);
        $dev   = User::factory()->create(['role' => 'user', 'email_verified_at' => now()]);
        $outsider = User::factory()->create(['role' => 'user', 'email_verified_at' => now()]);

        $project = Project::create([
            'name'       => 'Project A',
            'description' => 'Test',
            'owner_id'   => $admin->id,
            'start_date' => '2026-05-01',
            'end_date'   => '2026-06-01',
        ]);

        $project->users()->attach($pm->id, ['role' => 'Project manager']);
        $project->users()->attach($sm->id, ['role' => 'Sprint master']);
        $project->users()->attach($dev->id, ['role' => 'Developer']);

        $sprint = Sprint::create([
            'name'       => 'Sprint 1',
            'date_start' => '2026-05-01',
            'date_end'   => '2026-05-14',
            'status'     => 'active',
            'created_by' => $admin->id,
            'project_id' => $project->id,
            'comment'    => 'Test',
        ]);

        $task = Task::create([
            'name'       => 'Test Task',
            'priority'   => 'medium',
            'status'     => 'todo',
            'created_by' => $dev->id,
            'project_id' => $project->id,
            'sprint_id'  => $sprint->sprint_id,
        ]);

        return compact('admin', 'pm', 'sm', 'dev', 'outsider', 'project', 'sprint', 'task');
    }

    // =====================================================================
    // ARCHIVE (SOFT DELETE) TESTS
    // =====================================================================

    public function test_admin_can_archive_any_task(): void
    {
        $data = $this->seedProjectWithTask();

        $response = $this->actingAs($data['admin'])->delete(route('tasks.destroy', $data['task']->task_id));

        $response->assertRedirect();
        $this->assertSoftDeleted('tasks', ['task_id' => $data['task']->task_id]);
    }

    public function test_project_manager_can_archive_task_on_their_project(): void
    {
        $data = $this->seedProjectWithTask();

        $response = $this->actingAs($data['pm'])->delete(route('tasks.destroy', $data['task']->task_id));

        $response->assertRedirect();
        $this->assertSoftDeleted('tasks', ['task_id' => $data['task']->task_id]);
    }

    public function test_sprint_master_can_archive_task_on_their_project(): void
    {
        $data = $this->seedProjectWithTask();

        $response = $this->actingAs($data['sm'])->delete(route('tasks.destroy', $data['task']->task_id));

        $response->assertRedirect();
        $this->assertSoftDeleted('tasks', ['task_id' => $data['task']->task_id]);
    }

    public function test_task_creator_can_archive_their_own_task(): void
    {
        $data = $this->seedProjectWithTask();

        // dev created the task
        $response = $this->actingAs($data['dev'])->delete(route('tasks.destroy', $data['task']->task_id));

        $response->assertRedirect();
        $this->assertSoftDeleted('tasks', ['task_id' => $data['task']->task_id]);
    }

    public function test_developer_who_did_not_create_task_cannot_archive(): void
    {
        $data = $this->seedProjectWithTask();

        // Create another developer on the same project who did NOT create this task
        $otherDev = User::factory()->create(['role' => 'user', 'email_verified_at' => now()]);
        $data['project']->users()->attach($otherDev->id, ['role' => 'Developer']);

        $response = $this->actingAs($otherDev)->delete(route('tasks.destroy', $data['task']->task_id));

        $response->assertStatus(403);
        $this->assertDatabaseHas('tasks', [
            'task_id'    => $data['task']->task_id,
            'deleted_at' => null,
        ]);
    }

    public function test_user_with_no_project_role_cannot_archive_task(): void
    {
        $data = $this->seedProjectWithTask();

        $response = $this->actingAs($data['outsider'])->delete(route('tasks.destroy', $data['task']->task_id));

        $response->assertStatus(403);
    }

    public function test_pm_on_project_a_cannot_archive_task_on_project_b(): void
    {
        $data = $this->seedProjectWithTask();

        // Create project B — PM is NOT assigned to it
        $projectB = Project::create([
            'name'       => 'Project B',
            'description' => 'Other',
            'owner_id'   => $data['admin']->id,
            'start_date' => '2026-05-01',
            'end_date'   => '2026-06-01',
        ]);

        $sprintB = Sprint::create([
            'name'       => 'Sprint B1',
            'date_start' => '2026-05-01',
            'date_end'   => '2026-05-14',
            'status'     => 'active',
            'created_by' => $data['admin']->id,
            'project_id' => $projectB->id,
            'comment'    => 'Test',
        ]);

        $taskB = Task::create([
            'name'       => 'Task on Project B',
            'priority'   => 'low',
            'status'     => 'todo',
            'created_by' => $data['admin']->id,
            'project_id' => $projectB->id,
            'sprint_id'  => $sprintB->sprint_id,
        ]);

        // PM is on Project A, NOT Project B
        $response = $this->actingAs($data['pm'])->delete(route('tasks.destroy', $taskB->task_id));

        $response->assertStatus(403);
    }

    // =====================================================================
    // PERMANENT DELETE (FORCE DELETE) TESTS
    // =====================================================================

    public function test_admin_can_force_delete_archived_task(): void
    {
        $data = $this->seedProjectWithTask();
        $data['task']->delete(); // soft delete first

        $response = $this->actingAs($data['admin'])->delete("/archive/tasks/{$data['task']->task_id}");

        $response->assertRedirect();
        $this->assertDatabaseMissing('tasks', ['task_id' => $data['task']->task_id]);
    }

    public function test_pm_cannot_force_delete_archived_task(): void
    {
        $data = $this->seedProjectWithTask();
        $data['task']->delete();

        $response = $this->actingAs($data['pm'])->delete("/archive/tasks/{$data['task']->task_id}");

        $response->assertStatus(403);
    }

    public function test_sm_cannot_force_delete_archived_task(): void
    {
        $data = $this->seedProjectWithTask();
        $data['task']->delete();

        $response = $this->actingAs($data['sm'])->delete("/archive/tasks/{$data['task']->task_id}");

        $response->assertStatus(403);
    }

    public function test_task_creator_cannot_force_delete_archived_task(): void
    {
        $data = $this->seedProjectWithTask();
        $data['task']->delete();

        $response = $this->actingAs($data['dev'])->delete("/archive/tasks/{$data['task']->task_id}");

        $response->assertStatus(403);
    }

    public function test_regular_user_cannot_force_delete_archived_task(): void
    {
        $data = $this->seedProjectWithTask();
        $data['task']->delete();

        $response = $this->actingAs($data['outsider'])->delete("/archive/tasks/{$data['task']->task_id}");

        $response->assertStatus(403);
    }

    // =====================================================================
    // RESTORE TESTS
    // =====================================================================

    public function test_admin_can_restore_archived_task(): void
    {
        $data = $this->seedProjectWithTask();
        $data['task']->delete();

        $response = $this->actingAs($data['admin'])->patch("/archive/tasks/{$data['task']->task_id}/restore");

        $response->assertRedirect();
        $this->assertDatabaseHas('tasks', [
            'task_id'    => $data['task']->task_id,
            'deleted_at' => null,
        ]);
    }

    public function test_task_creator_can_restore_archived_task(): void
    {
        $data = $this->seedProjectWithTask();
        $data['task']->delete();

        $response = $this->actingAs($data['dev'])->patch("/archive/tasks/{$data['task']->task_id}/restore");

        $response->assertRedirect();
        $this->assertDatabaseHas('tasks', [
            'task_id'    => $data['task']->task_id,
            'deleted_at' => null,
        ]);
    }

    public function test_pm_can_restore_archived_task_on_their_project(): void
    {
        $data = $this->seedProjectWithTask();
        $data['task']->delete();

        $response = $this->actingAs($data['pm'])->patch("/archive/tasks/{$data['task']->task_id}/restore");

        $response->assertRedirect();
        $this->assertDatabaseHas('tasks', [
            'task_id'    => $data['task']->task_id,
            'deleted_at' => null,
        ]);
    }

    public function test_outsider_cannot_restore_archived_task(): void
    {
        $data = $this->seedProjectWithTask();
        $data['task']->delete();

        $response = $this->actingAs($data['outsider'])->patch("/archive/tasks/{$data['task']->task_id}/restore");

        $response->assertStatus(403);
    }
}
