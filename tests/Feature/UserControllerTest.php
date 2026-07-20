<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_user_management_page()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $response = $this->actingAs($admin)->get(route('users.create'));
        $response->assertStatus(200);
    }

    public function test_regular_user_cannot_access_user_management_page()
    {
        $user = User::factory()->create(['role' => 'user']);
        $response = $this->actingAs($user)->get(route('users.create'));
        $response->assertStatus(403);
    }

    public function test_admin_can_create_a_new_user()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        
        $response = $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'password123!',
            'password_confirmation' => 'password123!',
            'role' => 'user',
        ]);
        
        $response->assertRedirect(route('users.create'));
        $this->assertDatabaseHas('users', ['email' => 'newuser@example.com']);
    }

    public function test_regular_user_cannot_create_a_new_user()
    {
        $user = User::factory()->create(['role' => 'user']);
        
        $response = $this->actingAs($user)->post(route('users.store'), [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'user',
        ]);
        
        $response->assertStatus(403);
    }

    public function test_admin_can_update_a_user()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $userToUpdate = User::factory()->create(['role' => 'user']);
        
        $response = $this->actingAs($admin)->put(route('users.update', $userToUpdate), [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'role' => 'admin',
        ]);
        
        $response->assertRedirect(route('users.create'));
        $this->assertDatabaseHas('users', [
            'id' => $userToUpdate->id,
            'name' => 'Updated Name',
            'role' => 'admin',
        ]);
    }

    public function test_admin_can_delete_a_user()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $userToDelete = User::factory()->create(['role' => 'user']);
        
        $response = $this->actingAs($admin)->delete(route('users.destroy', $userToDelete));
        
        $response->assertRedirect(route('users.create'));
        $this->assertDatabaseMissing('users', ['id' => $userToDelete->id]);
    }

    public function test_admin_cannot_delete_themselves()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        
        $response = $this->actingAs($admin)->delete(route('users.destroy', $admin));
        
        $response->assertSessionHasErrors('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }
}
