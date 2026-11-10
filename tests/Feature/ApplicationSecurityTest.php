<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ApplicationSecurityTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('protectedRoutes')]
    public function test_guests_cannot_access_farm_records(string $method, string $routeName, ?string $record): void
    {
        $worker = Worker::factory()->create();
        $task = Task::factory()->for($worker)->create(['status' => TaskStatus::Pending]);
        $parameters = match ($record) {
            'worker' => $worker,
            'task' => $task,
            default => [],
        };

        $this->call($method, route($routeName, $parameters), ['status' => 'completed'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('workers', 1);
        $this->assertDatabaseCount('tasks', 1);
        $this->assertDatabaseHas('workers', ['id' => $worker->id, 'name' => $worker->name]);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => 'pending']);
    }

    public static function protectedRoutes(): array
    {
        return [
            'worker list' => ['GET', 'workers.index', null],
            'worker creation form' => ['GET', 'workers.create', null],
            'worker details' => ['GET', 'workers.show', 'worker'],
            'worker edit form' => ['GET', 'workers.edit', 'worker'],
            'worker creation' => ['POST', 'workers.store', null],
            'worker update' => ['PUT', 'workers.update', 'worker'],
            'worker deletion' => ['DELETE', 'workers.destroy', 'worker'],
            'task list' => ['GET', 'tasks.index', null],
            'task creation form' => ['GET', 'tasks.create', null],
            'task details' => ['GET', 'tasks.show', 'task'],
            'task edit form' => ['GET', 'tasks.edit', 'task'],
            'task creation' => ['POST', 'tasks.store', null],
            'task update' => ['PUT', 'tasks.update', 'task'],
            'task deletion' => ['DELETE', 'tasks.destroy', 'task'],
            'task status update' => ['PATCH', 'tasks.status.update', 'task'],
        ];
    }

    public function test_authenticated_accounts_can_manage_shared_farm_records(): void
    {
        $firstAccount = User::factory()->create();
        $otherAccount = User::factory()->create();
        $worker = Worker::factory()->create();

        $this->actingAs($firstAccount)->post('/tasks', [
            'worker_id' => $worker->id, 'title' => 'Harvest tomatoes',
            'assigned_date' => '2026-11-05', 'due_date' => '2026-11-07', 'status' => 'pending',
        ])->assertSessionHasNoErrors();
        $task = Task::query()->sole();

        $this->actingAs($otherAccount)->get(route('tasks.show', $task))->assertOk();
        $this->patch(route('tasks.status.update', $task), ['status' => 'completed'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => 'completed']);
    }

    public function test_worker_content_is_escaped_in_details_and_edit_forms(): void
    {
        $name = '<script>alert("name")</script>';
        $role = '<img src=x onerror=alert("role")>';
        $phone = '"><svg onload=alert("phone")>';
        $worker = Worker::factory()->create(['name' => $name, 'role' => $role, 'phone' => $phone]);

        $this->actingAs(User::factory()->create());

        foreach (['workers.show', 'workers.edit'] as $routeName) {
            $this->get(route($routeName, $worker))->assertOk()
                ->assertSee($name)->assertSee($role)->assertSee($phone)
                ->assertDontSee($name, false)->assertDontSee($role, false)->assertDontSee($phone, false);
        }
    }

    public function test_task_content_is_escaped_in_details_and_edit_forms(): void
    {
        $title = '<script>alert("title")</script>';
        $description = '</textarea><img src=x onerror=alert("description")>';
        $task = Task::factory()->create(['title' => $title, 'description' => $description]);

        $this->actingAs(User::factory()->create());

        foreach (['tasks.show', 'tasks.edit'] as $routeName) {
            $this->get(route($routeName, $task))->assertOk()
                ->assertSee($title)->assertSee($description)
                ->assertDontSee($title, false)->assertDontSee($description, false);
        }
    }
}
