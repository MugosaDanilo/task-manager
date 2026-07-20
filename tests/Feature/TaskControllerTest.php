<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TaskControllerTest extends TestCase
{
    use RefreshDatabase;

    private function createProject(User $user): Project
    {
        return Project::create([
            'name' => 'Project Alpha',
            'description' => 'Test project',
            'owner_id' => $user->id,
            'start_date' => '2026-05-01',
            'end_date' => '2026-06-01',
        ]);
    }

    private function createSprint(User $user, Project $project): Sprint
    {
        return Sprint::create([
            'name' => 'Sprint 1',
            'date_start' => '2026-05-01',
            'date_end' => '2026-05-14',
            'status' => 'active',
            'created_by' => $user->id,
            'project_id' => $project->id,
            'comment' => 'Test sprint',
        ]);
    }

    public function test_authenticated_user_can_create_task_in_sprint(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $project = $this->createProject($user);
        $sprint = $this->createSprint($user, $project);

        $response = $this->actingAs($user)->post(route('tasks.store', $sprint->sprint_id), [
            'name' => 'Create login page',
            'description' => 'Frontend and backend login flow',
            'priority' => 'high',
            'status' => 'todo',
            'story_points' => 5,
            'deadline' => '2026-05-10',
        ]);

        $response->assertRedirect(route('sprints.show', $sprint->sprint_id));

        $this->assertDatabaseHas('tasks', [
            'name' => 'Create login page',
            'priority' => 'high',
            'status' => 'todo',
            'story_points' => 5,
            'deadline' => '2026-05-10',
            'created_by' => $user->id,
            'sprint_id' => $sprint->sprint_id,
        ]);
    }

    public function test_task_can_be_updated(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $project = $this->createProject($user);
        $sprint = $this->createSprint($user, $project);

        $task = Task::create([
            'name' => 'Old task',
            'description' => 'Old description',
            'priority' => 'medium',
            'status' => 'todo',
            'story_points' => 2,
            'deadline' => null,
            'created_by' => $user->id,
            'project_id' => $project->id,
            'sprint_id' => $sprint->sprint_id,
        ]);

        $response = $this->actingAs($user)->put(route('tasks.update', $task->task_id), [
            'name' => 'Updated task',
            'description' => 'Updated description',
            'priority' => 'critical',
            'status' => 'in_progress',
            'story_points' => 8,
            'deadline' => '2026-06-01',
        ]);

        $response->assertRedirect(route('sprints.show', $sprint->sprint_id));

        $this->assertDatabaseHas('tasks', [
            'task_id' => $task->task_id,
            'name' => 'Updated task',
            'description' => 'Updated description',
            'priority' => 'critical',
            'status' => 'in_progress',
            'story_points' => 8,
            'deadline' => '2026-06-01',
        ]);
    }

    public function test_task_can_be_deleted(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $project = $this->createProject($user);
        $sprint = $this->createSprint($user, $project);

        $task = Task::create([
            'name' => 'Task to delete',
            'description' => null,
            'priority' => 'low',
            'status' => 'review',
            'story_points' => 1,
            'deadline' => null,
            'created_by' => $user->id,
            'project_id' => $project->id,
            'sprint_id' => $sprint->sprint_id,
        ]);

        $response = $this->actingAs($user)->delete(route('tasks.destroy', $task->task_id));

        $response->assertRedirect(route('sprints.show', $sprint->sprint_id));

        $this->assertSoftDeleted('tasks', [
            'task_id' => $task->task_id,
        ]);
    }

    public function test_task_status_can_be_updated_with_patch(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $project = $this->createProject($user);
        $sprint = $this->createSprint($user, $project);

        $task = Task::create([
            'name' => 'Move task',
            'description' => null,
            'priority' => 'medium',
            'status' => 'todo',
            'story_points' => 3,
            'deadline' => null,
            'created_by' => $user->id,
            'project_id' => $project->id,
            'sprint_id' => $sprint->sprint_id,
        ]);

        $response = $this->actingAs($user)->patch(route('tasks.update-status', $task->task_id), [
            'status' => 'done',
        ]);

        $response->assertRedirect(route('sprints.show', $sprint->sprint_id));

        $this->assertDatabaseHas('tasks', [
            'task_id' => $task->task_id,
            'status' => 'done',
        ]);
    }

    public function test_task_comment_can_be_added_and_deleted_via_web(): void
    {
        $user = User::factory()->create(['email_verified_at' => now(), 'role' => 'user']);
        $project = $this->createProject($user);
        $sprint = $this->createSprint($user, $project);
        $task = Task::create([
            'name' => 'Task for comments',
            'priority' => 'low',
            'status' => 'todo',
            'created_by' => $user->id,
            'project_id' => $project->id,
            'sprint_id' => $sprint->sprint_id,
        ]);

        // Add comment
        $response = $this->actingAs($user)->post(route('tasks.add-comment', $task->task_id), [
            'content' => 'This is a test comment',
        ]);
        $response->assertRedirect();

        $this->assertDatabaseHas('comments', [
            'task_id' => $task->task_id,
            'user_id' => $user->id,
            'content' => 'This is a test comment',
        ]);

        $comment = \App\Models\Comment::where('task_id', $task->task_id)->first();

        // Delete comment
        $responseDelete = $this->actingAs($user)->delete(route('comments.destroy', $comment->id));
        $responseDelete->assertRedirect();

        $this->assertDatabaseMissing('comments', [
            'id' => $comment->id,
        ]);
    }

    public function test_task_comment_can_be_added_updated_and_deleted_via_json(): void
    {
        $user = User::factory()->create(['email_verified_at' => now(), 'role' => 'user']);
        $project = $this->createProject($user);
        $sprint = $this->createSprint($user, $project);
        $task = Task::create([
            'name' => 'Task for JSON comments',
            'priority' => 'low',
            'status' => 'todo',
            'created_by' => $user->id,
            'project_id' => $project->id,
            'sprint_id' => $sprint->sprint_id,
        ]);

        // Add comment
        $response = $this->actingAs($user)->postJson(route('tasks.add-comment', $task->task_id), [
            'content' => 'First JSON comment',
        ]);
        
        $response->assertSuccessful();
        $response->assertJsonPath('comment.content', 'First JSON comment');

        $this->assertDatabaseHas('comments', [
            'task_id' => $task->task_id,
            'user_id' => $user->id,
            'content' => 'First JSON comment',
        ]);

        $comment = \App\Models\Comment::where('task_id', $task->task_id)->first();

        // Update comment
        $responseUpdate = $this->actingAs($user)->putJson(route('comments.update', $comment->id), [
            'content' => 'Updated JSON comment',
        ]);
        $responseUpdate->assertSuccessful();
        $responseUpdate->assertJsonPath('comment.content', 'Updated JSON comment');

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'content' => 'Updated JSON comment',
        ]);

        // Delete comment
        $responseDelete = $this->actingAs($user)->deleteJson(route('comments.destroy', $comment->id));
        $responseDelete->assertSuccessful();
        $responseDelete->assertJsonPath('status', 'Comment deleted successfully.');

        $this->assertDatabaseMissing('comments', [
            'id' => $comment->id,
        ]);
    }

    public function test_task_time_can_be_logged_via_web(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $project = $this->createProject($user);
        $sprint = $this->createSprint($user, $project);
        $task = Task::create([
            'name' => 'Task for time logging',
            'priority' => 'low',
            'status' => 'todo',
            'created_by' => $user->id,
            'project_id' => $project->id,
            'sprint_id' => $sprint->sprint_id,
        ]);

        $response = $this->actingAs($user)->post(route('tasks.log-time', $task->task_id), [
            'hours' => 2.5,
            'comment' => 'Web time log',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('time_tracking', [
            'task_id' => $task->task_id,
            'user_id' => $user->id,
            'hours' => 2.5,
            'comment' => 'Web time log',
        ]);
    }

    public function test_task_can_be_assigned_to_user_and_dispatches_event(): void
    {
        \Illuminate\Support\Facades\Event::fake();

        $user = User::factory()->create([
            'email_verified_at' => now(),
            'role' => 'admin'
        ]);
        $assignee = User::factory()->create(['email_verified_at' => now()]);
        
        $project = $this->createProject($user);
        $sprint = $this->createSprint($user, $project);
        $task = Task::create([
            'name' => 'Task for assignment',
            'priority' => 'low',
            'status' => 'todo',
            'created_by' => $user->id,
            'project_id' => $project->id,
            'sprint_id' => $sprint->sprint_id,
        ]);

        $response = $this->actingAs($user)->post(route('tasks.assign', $task->task_id), [
            'user_id' => $assignee->id,
        ]);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('task_assignees', [
            'task_id' => $task->task_id,
            'user_id' => $assignee->id,
        ]);

        \Illuminate\Support\Facades\Event::assertDispatched(\App\Events\TaskAssigned::class, function ($event) use ($task, $assignee) {
            return $event->task->task_id === $task->task_id && $event->userId == $assignee->id;
        });
    }

    public function test_task_comment_dispatches_event(): void
    {
        \Illuminate\Support\Facades\Event::fake();

        $user = User::factory()->create(['email_verified_at' => now()]);
        $project = $this->createProject($user);
        $sprint = $this->createSprint($user, $project);
        $task = Task::create([
            'name' => 'Task for comment event',
            'priority' => 'low',
            'status' => 'todo',
            'created_by' => $user->id,
            'project_id' => $project->id,
            'sprint_id' => $sprint->sprint_id,
        ]);

        $response = $this->actingAs($user)->postJson(route('tasks.add-comment', $task->task_id), [
            'content' => 'Trigger event comment',
        ]);

        $response->assertSuccessful();

        \Illuminate\Support\Facades\Event::assertDispatched(\App\Events\TaskCommented::class, function ($event) use ($task) {
            return $event->task->task_id === $task->task_id && $event->comment->content === 'Trigger event comment';
        });
    }

    public function test_comment_mention_notifies_project_owner_with_spaces_in_name(): void
    {
        Notification::fake();

        $owner = User::factory()->create([
            'name' => 'Admin User',
            'email_verified_at' => now(),
            'role' => 'admin',
        ]);
        $commenter = User::factory()->create([
            'email_verified_at' => now(),
            'role' => 'user',
        ]);

        $project = $this->createProject($owner);
        $project->users()->attach($commenter->id, ['role' => 'Developer']);

        $sprint = $this->createSprint($owner, $project);
        $task = Task::create([
            'name' => 'Mention task',
            'priority' => 'medium',
            'status' => 'todo',
            'created_by' => $commenter->id,
            'project_id' => $project->id,
            'sprint_id' => $sprint->sprint_id,
        ]);

        $response = $this->actingAs($commenter)->postJson(route('tasks.add-comment', $task->task_id), [
            'content' => '@Admin User please check this task.',
        ]);

        $response->assertSuccessful();

        Notification::assertSentToTimes($owner, \App\Notifications\TaskCommentNotification::class, 1);
        Notification::assertNotSentTo($commenter, \App\Notifications\TaskCommentNotification::class);
    }

    public function test_mentioned_assignee_receives_single_comment_notification(): void
    {
        Notification::fake();

        $owner = User::factory()->create([
            'email_verified_at' => now(),
            'role' => 'admin',
        ]);
        $commenter = User::factory()->create([
            'email_verified_at' => now(),
            'role' => 'user',
        ]);
        $assignee = User::factory()->create([
            'name' => 'Jane Doe',
            'email_verified_at' => now(),
            'role' => 'user',
        ]);

        $project = $this->createProject($owner);
        $project->users()->attach($commenter->id, ['role' => 'Developer']);
        $project->users()->attach($assignee->id, ['role' => 'Developer']);

        $sprint = $this->createSprint($owner, $project);
        $task = Task::create([
            'name' => 'Assignee mention task',
            'priority' => 'high',
            'status' => 'todo',
            'created_by' => $owner->id,
            'project_id' => $project->id,
            'sprint_id' => $sprint->sprint_id,
        ]);
        $task->assignees()->attach($assignee->id);

        $response = $this->actingAs($commenter)->postJson(route('tasks.add-comment', $task->task_id), [
            'content' => '@Jane Doe can you review this?',
        ]);

        $response->assertSuccessful();

        Notification::assertSentToTimes($assignee, \App\Notifications\TaskCommentNotification::class, 1);
    }

    public function test_regular_user_without_project_role_cannot_assign_task(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now(), 'role' => 'admin']);
        $user = User::factory()->create(['email_verified_at' => now(), 'role' => 'user']);
        $assignee = User::factory()->create(['email_verified_at' => now()]);

        $project = $this->createProject($owner);
        $sprint = $this->createSprint($owner, $project);
        $task = Task::create([
            'name' => 'Secure task',
            'priority' => 'low',
            'status' => 'todo',
            'created_by' => $owner->id,
            'project_id' => $project->id,
            'sprint_id' => $sprint->sprint_id,
        ]);

        $response = $this->actingAs($user)->post(route('tasks.assign', $task->task_id), [
            'user_id' => $assignee->id,
        ]);

        $response->assertStatus(403);

        $this->assertDatabaseMissing('task_assignees', [
            'task_id' => $task->task_id,
            'user_id' => $assignee->id,
        ]);
    }

    public function test_developer_on_project_can_assign_task(): void
    {
        \Illuminate\Support\Facades\Event::fake();

        $owner = User::factory()->create(['email_verified_at' => now(), 'role' => 'admin']);
        $developer = User::factory()->create(['email_verified_at' => now(), 'role' => 'user']);
        $assignee = User::factory()->create(['email_verified_at' => now()]);

        $project = $this->createProject($owner);
        $project->users()->attach($developer->id, ['role' => 'Developer']);

        $sprint = $this->createSprint($owner, $project);
        $task = Task::create([
            'name' => 'Task for developer assignment',
            'priority' => 'medium',
            'status' => 'todo',
            'created_by' => $owner->id,
            'project_id' => $project->id,
            'sprint_id' => $sprint->sprint_id,
        ]);

        $response = $this->actingAs($developer)->post(route('tasks.assign', $task->task_id), [
            'user_id' => $assignee->id,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('task_assignees', [
            'task_id' => $task->task_id,
            'user_id' => $assignee->id,
        ]);
    }

    public function test_status_can_be_set_to_cancelled_with_reason(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $project = $this->createProject($user);
        $sprint = $this->createSprint($user, $project);
        $task = Task::create([
            'name' => 'Task to cancel',
            'priority' => 'medium',
            'status' => 'in_progress',
            'created_by' => $user->id,
            'project_id' => $project->id,
            'sprint_id' => $sprint->sprint_id,
        ]);

        $response = $this->actingAs($user)->patch(route('tasks.update-status', $task->task_id), [
            'status' => 'cancelled',
            'cancellation_reason' => 'No longer needed.',
        ]);

        $response->assertRedirect(route('projects.show', $project->id));

        $this->assertDatabaseHas('tasks', [
            'task_id' => $task->task_id,
            'status' => 'cancelled',
        ]);

        $this->assertDatabaseHas('task_history', [
            'task_id' => $task->task_id,
            'user_id' => $user->id,
            'action_type' => 'status_changed',
            'field_name' => 'status',
            'old_value' => 'in_progress',
            'new_value' => 'cancelled',
            'comment' => 'Reason: No longer needed.',
        ]);
    }

    public function test_status_cannot_be_set_to_cancelled_without_reason(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $project = $this->createProject($user);
        $sprint = $this->createSprint($user, $project);
        $task = Task::create([
            'name' => 'Task to cancel',
            'priority' => 'medium',
            'status' => 'in_progress',
            'created_by' => $user->id,
            'project_id' => $project->id,
            'sprint_id' => $sprint->sprint_id,
        ]);

        $response = $this->actingAs($user)->patch(route('tasks.update-status', $task->task_id), [
            'status' => 'cancelled',
        ]);

        $response->assertSessionHasErrors('cancellation_reason');

        $this->assertDatabaseHas('tasks', [
            'task_id' => $task->task_id,
            'status' => 'in_progress',
        ]);
    }
}
