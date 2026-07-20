<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectManagerRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_pivot_project_manager_can_update_role()
    {
        $owner = User::factory()->create(['role' => 'user']);
        $project = Project::factory()->create(['owner_id' => $owner->id]);
        
        $pm = User::factory()->create(['role' => 'user']);
        $project->users()->attach($pm->id, ['role' => 'Project manager']);
        
        $targetUser = User::factory()->create(['role' => 'user']);
        $project->users()->attach($targetUser->id, ['role' => 'Developer']);
        
        $response = $this->actingAs($pm)->put(route('projects.update-user-role', [$project, $targetUser]), [
            'role' => 'Sprint master',
        ]);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('project_user', [
            'user_id' => $targetUser->id,
            'role' => 'Sprint master',
        ]);
    }
}
