<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_project()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        
        $response = $this->actingAs($admin)->post(route('projects.store'), [
            'name' => 'Project Alpha',
            'description' => 'A test project',
            'start_date' => now()->format('Y-m-d'),
            'end_date' => now()->addDays(10)->format('Y-m-d'),
        ]);
        
        $response->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('projects', ['name' => 'Project Alpha']);
    }

    public function test_regular_user_cannot_create_a_project()
    {
        $user = User::factory()->create(['role' => 'user']);
        
        $response = $this->actingAs($user)->post(route('projects.store'), [
            'name' => 'Project Alpha',
            'start_date' => now()->format('Y-m-d'),
            'end_date' => now()->addDays(10)->format('Y-m-d'),
        ]);
        
        $response->assertStatus(403);
    }

    public function test_admin_can_view_any_project()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create(['owner_id' => $owner->id]);
        
        $response = $this->actingAs($admin)->get(route('projects.show', $project));
        
        $response->assertStatus(200);
    }

    public function test_user_can_view_assigned_project()
    {
        $user = User::factory()->create(['role' => 'user']);
        $owner = User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create(['owner_id' => $owner->id]);
        $project->users()->attach($user->id, ['role' => 'Developer']);
        
        $response = $this->actingAs($user)->get(route('projects.show', $project));
        
        $response->assertStatus(200);
    }

    public function test_user_cannot_view_unassigned_project()
    {
        $user = User::factory()->create(['role' => 'user']);
        $owner = User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create(['owner_id' => $owner->id]);
        
        $response = $this->actingAs($user)->get(route('projects.show', $project));
        
        $response->assertStatus(403);
    }

    public function test_admin_can_add_user_to_project()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create(['owner_id' => $admin->id]);
        $user = User::factory()->create(['role' => 'user']);
        
        $response = $this->actingAs($admin)->post(route('projects.add-user', $project), [
            'user_id' => $user->id,
            'role' => 'Developer',
        ]);
        
        $response->assertRedirect(route('projects.show', $project));
        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $user->id,
            'role' => 'Developer',
        ]);
    }

    public function test_admin_can_update_user_role_in_project()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create(['owner_id' => $admin->id]);
        $user = User::factory()->create(['role' => 'user']);
        $project->users()->attach($user->id, ['role' => 'Developer']);
        
        $response = $this->actingAs($admin)->put(route('projects.update-user-role', [$project, $user]), [
            'role' => 'Sprint master',
        ]);
        
        $response->assertRedirect(route('projects.show', $project));
        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $user->id,
            'role' => 'Sprint master',
        ]);
    }

    public function test_admin_can_remove_user_from_project()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create(['owner_id' => $admin->id]);
        $user = User::factory()->create(['role' => 'user']);
        $project->users()->attach($user->id, ['role' => 'Developer']);
        
        $response = $this->actingAs($admin)->delete(route('projects.remove-user', [$project, $user]));
        
        $response->assertRedirect(route('projects.show', $project));
        $this->assertDatabaseMissing('project_user', [
            'project_id' => $project->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_project_manager_can_add_user_to_project()
    {
        $owner = User::factory()->create(['role' => 'user']);
        $project = Project::factory()->create(['owner_id' => $owner->id]);
        $user = User::factory()->create(['role' => 'user']);
        
        $response = $this->actingAs($owner)->post(route('projects.add-user', $project), [
            'user_id' => $user->id,
            'role' => 'Developer',
        ]);
        
        $response->assertRedirect(route('projects.show', $project));
        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $user->id,
            'role' => 'Developer',
        ]);
    }

    public function test_project_manager_can_update_user_role_in_project()
    {
        $owner = User::factory()->create(['role' => 'user']);
        $project = Project::factory()->create(['owner_id' => $owner->id]);
        $user = User::factory()->create(['role' => 'user']);
        $project->users()->attach($user->id, ['role' => 'Developer']);
        
        $response = $this->actingAs($owner)->put(route('projects.update-user-role', [$project, $user]), [
            'role' => 'Sprint master',
        ]);
        
        $response->assertRedirect(route('projects.show', $project));
        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $user->id,
            'role' => 'Sprint master',
        ]);
    }

    public function test_project_manager_can_remove_user_from_project()
    {
        $owner = User::factory()->create(['role' => 'user']);
        $project = Project::factory()->create(['owner_id' => $owner->id]);
        $user = User::factory()->create(['role' => 'user']);
        $project->users()->attach($user->id, ['role' => 'Developer']);
        
        $response = $this->actingAs($owner)->delete(route('projects.remove-user', [$project, $user]));
        
        $response->assertRedirect(route('projects.show', $project));
        $this->assertDatabaseMissing('project_user', [
            'project_id' => $project->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_regular_user_cannot_add_user_to_project()
    {
        $owner = User::factory()->create(['role' => 'user']);
        $project = Project::factory()->create(['owner_id' => $owner->id]);
        
        $regularUser = User::factory()->create(['role' => 'user']);
        $targetUser = User::factory()->create(['role' => 'user']);
        
        $response = $this->actingAs($regularUser)->post(route('projects.add-user', $project), [
            'user_id' => $targetUser->id,
            'role' => 'Developer',
        ]);
        
        $response->assertStatus(403);
    }
}
