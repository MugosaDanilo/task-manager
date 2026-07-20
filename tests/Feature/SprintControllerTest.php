<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Sprint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SprintControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_sprint()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create(['owner_id' => $admin->id]);

        $response = $this->actingAs($admin)->post(route('sprints.store'), [
            'name' => 'Sprint 1',
            'date_start' => now()->format('Y-m-d'),
            'date_end' => now()->addDays(14)->format('Y-m-d'),
            'status' => 'planned',
            'project_id' => $project->id,
            'comment' => 'Initial sprint',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('sprints', [
            'name' => 'Sprint 1',
            'project_id' => $project->id,
        ]);
    }

    public function test_sprint_master_can_create_a_sprint()
    {
        $owner = User::factory()->create(['role' => 'user']);
        $project = Project::factory()->create(['owner_id' => $owner->id]);

        $sprintMaster = User::factory()->create(['role' => 'user']);
        $project->users()->attach($sprintMaster, ['role' => 'Sprint master']);

        $response = $this->actingAs($sprintMaster)->post(route('sprints.store'), [
            'name' => 'Sprint Master Sprint',
            'date_start' => now()->format('Y-m-d'),
            'date_end' => now()->addDays(14)->format('Y-m-d'),
            'status' => 'planned',
            'project_id' => $project->id,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sprints', ['name' => 'Sprint Master Sprint']);
    }

    public function test_developer_cannot_create_a_sprint()
    {
        $owner = User::factory()->create(['role' => 'user']);
        $project = Project::factory()->create(['owner_id' => $owner->id]);

        $developer = User::factory()->create(['role' => 'user']);
        $project->users()->attach($developer, ['role' => 'Developer']);

        $response = $this->actingAs($developer)->post(route('sprints.store'), [
            'name' => 'Developer Sprint',
            'date_start' => now()->format('Y-m-d'),
            'date_end' => now()->addDays(14)->format('Y-m-d'),
            'status' => 'planned',
            'project_id' => $project->id,
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('sprints', ['name' => 'Developer Sprint']);
    }

    public function test_admin_can_update_a_sprint()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create(['owner_id' => $admin->id]);

        $sprint = Sprint::create([
            'name' => 'Sprint 1',
            'date_start' => now()->format('Y-m-d'),
            'date_end' => now()->addDays(14)->format('Y-m-d'),
            'status' => 'planned',
            'project_id' => $project->id,
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->put(route('sprints.update', $sprint), [
            'name' => 'Updated Sprint',
            'status' => 'active',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sprints', ['name' => 'Updated Sprint']);
    }

    public function test_sprint_master_can_update_a_sprint()
    {
        $owner = User::factory()->create(['role' => 'user']);
        $project = Project::factory()->create(['owner_id' => $owner->id]);

        $sprintMaster = User::factory()->create(['role' => 'user']);
        $project->users()->attach($sprintMaster, ['role' => 'Sprint master']);

        $sprint = Sprint::create([
            'name' => 'Original Sprint',
            'date_start' => now()->format('Y-m-d'),
            'date_end' => now()->addDays(14)->format('Y-m-d'),
            'status' => 'planned',
            'project_id' => $project->id,
            'created_by' => $owner->id,
        ]);

        $response = $this->actingAs($sprintMaster)->put(route('sprints.update', $sprint), [
            'name' => 'Sprint Master Updated Sprint',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sprints', ['name' => 'Sprint Master Updated Sprint']);
    }

    public function test_developer_cannot_update_a_sprint()
    {
        $owner = User::factory()->create(['role' => 'user']);
        $project = Project::factory()->create(['owner_id' => $owner->id]);

        $developer = User::factory()->create(['role' => 'user']);
        $project->users()->attach($developer, ['role' => 'Developer']);

        $sprint = Sprint::create([
            'name' => 'Original Sprint',
            'date_start' => now()->format('Y-m-d'),
            'date_end' => now()->addDays(14)->format('Y-m-d'),
            'status' => 'planned',
            'project_id' => $project->id,
            'created_by' => $owner->id,
        ]);

        $response = $this->actingAs($developer)->put(route('sprints.update', $sprint), [
            'name' => 'Developer Updated Sprint',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('sprints', ['name' => 'Developer Updated Sprint']);
    }

    public function test_admin_can_delete_a_sprint()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create(['owner_id' => $admin->id]);

        $sprint = Sprint::create([
            'name' => 'Sprint 1',
            'date_start' => now()->format('Y-m-d'),
            'date_end' => now()->addDays(14)->format('Y-m-d'),
            'status' => 'planned',
            'project_id' => $project->id,
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->delete(route('sprints.destroy', $sprint));

        $response->assertRedirect();
        $this->assertSoftDeleted('sprints', ['sprint_id' => $sprint->sprint_id]);
    }

    public function test_sprint_master_can_delete_a_sprint()
    {
        $owner = User::factory()->create(['role' => 'user']);
        $project = Project::factory()->create(['owner_id' => $owner->id]);

        $sprintMaster = User::factory()->create(['role' => 'user']);
        $project->users()->attach($sprintMaster, ['role' => 'Sprint master']);

        $sprint = Sprint::create([
            'name' => 'Sprint to be deleted',
            'date_start' => now()->format('Y-m-d'),
            'date_end' => now()->addDays(14)->format('Y-m-d'),
            'status' => 'planned',
            'project_id' => $project->id,
            'created_by' => $owner->id,
        ]);

        $response = $this->actingAs($sprintMaster)->delete(route('sprints.destroy', $sprint));

        $response->assertRedirect();
        $this->assertSoftDeleted('sprints', ['sprint_id' => $sprint->sprint_id]);
    }

    public function test_developer_cannot_delete_a_sprint()
    {
        $owner = User::factory()->create(['role' => 'user']);
        $project = Project::factory()->create(['owner_id' => $owner->id]);

        $developer = User::factory()->create(['role' => 'user']);
        $project->users()->attach($developer, ['role' => 'Developer']);

        $sprint = Sprint::create([
            'name' => 'Sprint not to be deleted',
            'date_start' => now()->format('Y-m-d'),
            'date_end' => now()->addDays(14)->format('Y-m-d'),
            'status' => 'planned',
            'project_id' => $project->id,
            'created_by' => $owner->id,
        ]);

        $response = $this->actingAs($developer)->delete(route('sprints.destroy', $sprint));

        $response->assertForbidden();
        $this->assertDatabaseHas('sprints', ['sprint_id' => $sprint->sprint_id, 'deleted_at' => null]);
    }

    public function test_user_can_view_a_sprint()
    {
        $user = User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create(['owner_id' => $user->id]);

        $sprint = Sprint::create([
            'name' => 'Sprint 1',
            'date_start' => '2026-05-01',
            'date_end' => '2026-05-15',
            'status' => 'planned',
            'project_id' => $project->id,
            'created_by' => $user->id,
        ]);

        $response = $this->actingAs($user)->get(route('sprints.show', $sprint));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) =>
            $page->has('sprint')
                 ->where('sprint.name', 'Sprint 1')
                 ->where('sprint.status', 'planned')
        );
    }
}
