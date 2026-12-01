<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_read_public_worker_details_and_workload_counts(): void
    {
        $worker = Worker::factory()->create([
            'name' => 'Grace Achieng',
            'role' => 'Harvester',
            'email' => 'private@example.test',
            'phone' => '+66 81 234 5678',
        ]);
        Task::factory()->for($worker)->create(['status' => TaskStatus::Pending]);
        Task::factory()->for($worker)->completed()->create();

        $response = $this->get('/api/v1/workers');

        $response->assertOk()->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('meta.total', 1);
        $this->assertSame([
            'id' => $worker->id,
            'name' => 'Grace Achieng',
            'role' => 'Harvester',
            'is_active' => true,
            'tasks_count' => 2,
            'open_tasks_count' => 1,
            'completed_tasks_count' => 1,
        ], $response->json('data.0'));
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_guests_can_read_task_assignments_with_public_worker_details(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 29)->setTime(12, 0));
        $worker = Worker::factory()->create([
            'name' => 'Grace Achieng',
            'role' => 'Harvester',
            'email' => 'private@example.test',
            'phone' => '+66 81 234 5678',
        ]);
        $task = Task::factory()->for($worker)->create([
            'title' => 'Harvest tomatoes',
            'description' => 'Pick ripe tomatoes in field A.',
            'assigned_date' => '2026-11-27',
            'due_date' => '2026-11-28',
            'status' => TaskStatus::Pending,
        ]);

        $response = $this->get('/api/v1/tasks');

        $response->assertOk()->assertHeader('Content-Type', 'application/json');
        $this->assertSame([
            'id' => $task->id,
            'title' => 'Harvest tomatoes',
            'description' => 'Pick ripe tomatoes in field A.',
            'assigned_date' => '2026-11-27',
            'due_date' => '2026-11-28',
            'status' => 'pending',
            'is_overdue' => true,
            'worker' => [
                'id' => $worker->id,
                'name' => 'Grace Achieng',
                'role' => 'Harvester',
                'is_active' => true,
            ],
        ], $response->json('data.0'));
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    #[DataProvider('publicWorkerSearches')]
    public function test_worker_search_matches_literal_public_fields(
        string $field,
        string $matchingValue,
        string $otherValue,
        string $search,
    ): void {
        $worker = Worker::factory()->create(['name' => 'Grace', 'role' => 'Driver', $field => $matchingValue]);
        Worker::factory()->create(['name' => 'Daniel', 'role' => 'Driver', $field => $otherValue]);

        $response = $this->getJson('/api/v1/workers?'.http_build_query(['search' => $search]));

        $response->assertOk()->assertJsonPath('meta.total', 1);
        $this->assertSame([$worker->id], array_column($response->json('data'), 'id'));
    }

    /**
     * @return array<string, array{string, string, string, string}>
     */
    public static function publicWorkerSearches(): array
    {
        return [
            'name substring ignores case' => ['name', 'Grace Achieng', 'Daniel Mwangi', 'GRACE'],
            'role substring ignores case' => ['role', 'Field Supervisor', 'Driver', 'supervisor'],
            'percent is literal' => ['name', '100% Crew', '1000 Crew', '100%'],
            'underscore is literal' => ['role', 'Team_A', 'TeamXA', 'team_a'],
        ];
    }

    #[DataProvider('privateWorkerSearches')]
    public function test_worker_search_does_not_reveal_private_contact_information(string $field, string $value): void
    {
        Worker::factory()->create(['name' => 'Grace', 'role' => 'Harvester', $field => $value]);

        $this->getJson('/api/v1/workers?'.http_build_query(['search' => $value]))
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 0);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function privateWorkerSearches(): array
    {
        return [
            'email' => ['email', 'private@example.test'],
            'phone' => ['phone', '+66 81 234 5678'],
        ];
    }

    #[DataProvider('workerStatuses')]
    public function test_worker_search_and_status_filters_apply_together(string $status): void
    {
        $workers = [
            'active' => Worker::factory()->create(['role' => 'Team_A']),
            'inactive' => Worker::factory()->inactive()->create(['role' => 'Team_A']),
        ];
        Worker::factory()->create(['role' => 'TeamXA']);

        $response = $this->getJson('/api/v1/workers?'.http_build_query(['search' => 'team_a', 'status' => $status]));

        $response->assertOk();
        $this->assertSame([$workers[$status]->id], array_column($response->json('data'), 'id'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function workerStatuses(): array
    {
        return ['active workers' => ['active'], 'inactive workers' => ['inactive']];
    }

    public function test_task_filters_combine_without_changing_the_farm_wide_summary(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 29)->setTime(12, 0));
        $worker = Worker::factory()->create();
        $matchingTask = Task::factory()->for($worker)->overdue()->create(['title' => 'Harvest tomatoes']);
        Task::factory()->for($worker)->overdue()->completed()->create(['title' => 'Harvest tomatoes']);
        Task::factory()->overdue()->create(['title' => 'Harvest tomatoes']);
        Task::factory()->for($worker)->create([
            'title' => 'Harvest tomatoes',
            'assigned_date' => '2026-11-29',
            'due_date' => '2026-12-05',
            'status' => TaskStatus::InProgress,
        ]);

        $response = $this->getJson('/api/v1/tasks?'.http_build_query([
            'search' => 'harvest',
            'status' => 'pending',
            'worker_id' => $worker->id,
            'due' => 'overdue',
        ]));

        $response->assertOk()->assertJsonPath('meta.total', 1);
        $this->assertSame([$matchingTask->id], array_column($response->json('data'), 'id'));
        $this->assertSame([
            'total_tasks' => 4,
            'pending_tasks' => 2,
            'in_progress_tasks' => 1,
            'completed_tasks' => 1,
            'completion_percentage' => 25,
        ], $response->json('summary'));
    }

    public function test_task_search_finds_assigned_workers_by_role(): void
    {
        $worker = Worker::factory()->create(['name' => 'Grace', 'role' => 'Field Supervisor']);
        $otherWorker = Worker::factory()->create(['name' => 'Daniel', 'role' => 'Harvester']);
        $matchingTask = Task::factory()->for($worker)->create(['title' => 'Inspect field A', 'description' => null]);
        Task::factory()->for($otherWorker)->create(['title' => 'Inspect field B', 'description' => null]);

        $response = $this->getJson('/api/v1/tasks?search=SUPERVISOR');

        $response->assertOk();
        $this->assertSame([$matchingTask->id], array_column($response->json('data'), 'id'));
    }

    #[DataProvider('dueWindows')]
    public function test_task_due_date_filters_include_the_expected_boundaries(string $due, array $expectedTitles): void
    {
        $this->travelTo(now()->setDate(2026, 11, 29)->setTime(12, 0));
        $worker = Worker::factory()->create();
        foreach ([
            ['Week start', '2026-11-23', TaskStatus::Pending],
            ['Yesterday', '2026-11-28', TaskStatus::Pending],
            ['Today', '2026-11-29', TaskStatus::InProgress],
            ['Month end', '2026-11-30', TaskStatus::Pending],
            ['Next month', '2026-12-01', TaskStatus::Pending],
            ['Completed yesterday', '2026-11-28', TaskStatus::Completed],
        ] as [$title, $date, $status]) {
            Task::factory()->for($worker)->create([
                'title' => $title,
                'assigned_date' => '2026-11-22',
                'due_date' => $date,
                'status' => $status,
            ]);
        }

        $response = $this->getJson('/api/v1/tasks?due='.$due);

        $response->assertOk();
        $this->assertSame($expectedTitles, array_column($response->json('data'), 'title'));
    }

    /**
     * @return array<string, array{string, array<int, string>}>
     */
    public static function dueWindows(): array
    {
        return [
            'overdue excludes today and completed tasks' => ['overdue', ['Week start', 'Yesterday']],
            'today includes the current date' => ['today', ['Today']],
            'week includes Monday and Sunday' => ['this_week', ['Week start', 'Yesterday', 'Today', 'Completed yesterday']],
            'month includes its final day' => ['this_month', ['Week start', 'Yesterday', 'Today', 'Month end', 'Completed yesterday']],
        ];
    }

    public function test_worker_pagination_retains_search_parameters(): void
    {
        Worker::factory()->count(4)->sequence(
            ['name' => 'Crew A'],
            ['name' => 'Crew B'],
            ['name' => 'Crew C'],
            ['name' => 'Crew D'],
        )->create();

        $response = $this->getJson('/api/v1/workers?search=Crew&per_page=2&page=2');

        $response->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 4);
        $this->assertSame(['Crew C', 'Crew D'], array_column($response->json('data'), 'name'));
        $this->assertStringContainsString('search=Crew', $response->json('links.prev'));
        $this->assertStringContainsString('per_page=2', $response->json('links.prev'));
    }

    public function test_task_pagination_retains_filters_and_includes_worker_details(): void
    {
        $worker = Worker::factory()->create();
        $tasks = Task::factory()->count(3)->for($worker)->create([
            'title' => 'Inspect field',
            'assigned_date' => '2026-11-28',
            'due_date' => '2026-11-29',
            'status' => TaskStatus::Pending,
        ]);

        $response = $this->getJson('/api/v1/tasks?status=pending&per_page=2&page=2');

        $response->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('data.0.id', $tasks[2]->id)
            ->assertJsonPath('data.0.worker.id', $worker->id);
        $this->assertStringContainsString('status=pending', $response->json('links.prev'));
        $this->assertStringContainsString('per_page=2', $response->json('links.prev'));
    }

    #[DataProvider('invalidQueryParameters')]
    public function test_invalid_query_parameters_return_422_json_without_accept_headers(string $path, array $query, string $field): void
    {
        $this->get($path.'?'.http_build_query($query))
            ->assertStatus(422)
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonValidationErrors($field);
    }

    /**
     * @return array<string, array{string, array<string, mixed>, string}>
     */
    public static function invalidQueryParameters(): array
    {
        return [
            'worker search array' => ['/api/v1/workers', ['search' => ['bad']], 'search'],
            'worker search too long' => ['/api/v1/workers', ['search' => str_repeat('x', 256)], 'search'],
            'worker status' => ['/api/v1/workers', ['status' => 'archived'], 'status'],
            'zero worker page size' => ['/api/v1/workers', ['per_page' => 0], 'per_page'],
            'excessive worker page size' => ['/api/v1/workers', ['per_page' => 101], 'per_page'],
            'zero worker page' => ['/api/v1/workers', ['page' => 0], 'page'],
            'excessive worker page' => ['/api/v1/workers', ['page' => '9223372036854775807'], 'page'],
            'task search array' => ['/api/v1/tasks', ['search' => ['bad']], 'search'],
            'task status' => ['/api/v1/tasks', ['status' => 'finished'], 'status'],
            'task status array' => ['/api/v1/tasks', ['status' => ['pending']], 'status'],
            'task due window' => ['/api/v1/tasks', ['due' => 'next_year'], 'due'],
            'task due window array' => ['/api/v1/tasks', ['due' => ['today']], 'due'],
            'zero worker selection' => ['/api/v1/tasks', ['worker_id' => 0], 'worker_id'],
            'worker selection array' => ['/api/v1/tasks', ['worker_id' => [1]], 'worker_id'],
            'excessive task page size' => ['/api/v1/tasks', ['per_page' => 101], 'per_page'],
            'zero task page' => ['/api/v1/tasks', ['page' => 0], 'page'],
        ];
    }

    #[DataProvider('unsupportedWriteMethods')]
    public function test_public_api_rejects_write_methods_without_changing_records(string $method, string $path): void
    {
        $worker = Worker::factory()->create(['name' => 'Grace']);
        $task = Task::factory()->for($worker)->create(['status' => TaskStatus::Pending]);

        $this->call($method, $path, ['name' => 'Changed', 'status' => 'completed'])
            ->assertStatus(405)
            ->assertHeader('Content-Type', 'application/json');

        $this->assertDatabaseCount('workers', 1);
        $this->assertDatabaseCount('tasks', 1);
        $this->assertDatabaseHas('workers', ['id' => $worker->id, 'name' => 'Grace']);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => 'pending']);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function unsupportedWriteMethods(): array
    {
        $requests = [];
        foreach (['workers', 'tasks'] as $resource) {
            foreach (['POST', 'PUT', 'PATCH', 'DELETE'] as $method) {
                $requests["{$method} {$resource}"] = [$method, '/api/v1/'.$resource];
            }
        }

        return $requests;
    }

    public function test_empty_worker_directory_returns_a_json_collection(): void
    {
        $this->get('/api/v1/workers')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 0);
    }

    public function test_empty_task_list_returns_zero_summary_counts(): void
    {
        $response = $this->get('/api/v1/tasks');

        $response->assertOk()->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 0);
        $this->assertSame([
            'total_tasks' => 0,
            'pending_tasks' => 0,
            'in_progress_tasks' => 0,
            'completed_tasks' => 0,
            'completion_percentage' => 0,
        ], $response->json('summary'));
    }
}
