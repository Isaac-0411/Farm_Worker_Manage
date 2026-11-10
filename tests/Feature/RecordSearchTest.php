<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RecordSearchTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('literalTaskSearches')]
    public function test_task_search_matches_literal_text_in_task_fields(string $field, string $matchingValue, string $otherValue, string $search): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create(['name' => 'Grace Achieng', 'role' => 'Driver']);
        $task = Task::factory()->for($worker)->create([
            'title' => 'Inspect seedlings',
            'description' => null,
            $field => $matchingValue,
        ]);
        Task::factory()->for($worker)->create([
            'title' => 'Inspect seedlings',
            'description' => null,
            $field => $otherValue,
        ]);

        $response = $this->actingAs($user)->get(route('tasks.index', ['search' => $search]));

        $response->assertOk();
        $this->assertSame([$task->id], $response->viewData('tasks')->pluck('id')->all());
    }

    /**
     * @return array<string, array{string, string, string, string}>
     */
    public static function literalTaskSearches(): array
    {
        return [
            'title percent' => ['title', 'Use 100% compost', 'Use 1000 compost', '100%'],
            'title underscore' => ['title', 'Inspect block_A', 'Inspect blockXA', 'block_a'],
            'description percent' => ['description', 'Use 100% compost', 'Use 1000 compost', '100%'],
            'description underscore' => ['description', 'Inspect block_A', 'Inspect blockXA', 'BLOCK_A'],
            'escape character' => ['title', 'Inspect block!_A', 'Inspect block_A', 'block!_a'],
            'single percent' => ['title', 'Use 100% compost', 'Inspect seedlings', '%'],
        ];
    }

    #[DataProvider('literalAssignedWorkerSearches')]
    public function test_task_search_matches_literal_assigned_worker_details(string $field, string $matchingValue, string $otherValue, string $search): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create(['name' => 'Grace Achieng', 'role' => 'Driver', $field => $matchingValue]);
        $otherWorker = Worker::factory()->create(['name' => 'Daniel Mwangi', 'role' => 'Driver', $field => $otherValue]);
        $task = Task::factory()->for($worker)->create(['title' => 'Inspect seedlings', 'description' => null]);
        Task::factory()->for($otherWorker)->create(['title' => 'Inspect seedlings', 'description' => null]);

        $response = $this->actingAs($user)->get(route('tasks.index', ['search' => $search]));

        $response->assertOk();
        $this->assertSame([$task->id], $response->viewData('tasks')->pluck('id')->all());
    }

    /**
     * @return array<string, array{string, string, string, string}>
     */
    public static function literalAssignedWorkerSearches(): array
    {
        return [
            'worker name underscore' => ['name', 'Team_A', 'TeamXA', 'team_a'],
            'worker role percent' => ['role', '100% Harvester', '1000 Harvester', '100%'],
            'worker role escape character' => ['role', 'Team!_A', 'Team_A', 'team!_a'],
        ];
    }

    #[DataProvider('literalWorkerSearches')]
    public function test_worker_search_matches_literal_text_in_worker_fields(string $field, string $matchingValue, string $otherValue, string $search): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create([
            'name' => 'Grace Achieng',
            'role' => 'Driver',
            'email' => 'grace@example.test',
            'phone' => '+254 712 345 678',
            $field => $matchingValue,
        ]);
        Worker::factory()->create([
            'name' => 'Daniel Mwangi',
            'role' => 'Driver',
            'email' => 'daniel@example.test',
            'phone' => '+254 723 456 789',
            $field => $otherValue,
        ]);

        $response = $this->actingAs($user)->get(route('workers.index', ['search' => $search]));

        $response->assertOk();
        $this->assertSame([$worker->id], $response->viewData('workers')->pluck('id')->all());
    }

    /**
     * @return array<string, array{string, string, string, string}>
     */
    public static function literalWorkerSearches(): array
    {
        return [
            'name percent' => ['name', '100% Team', '1000 Team', '100%'],
            'role underscore' => ['role', 'Team_A', 'TeamXA', 'TEAM_A'],
            'email underscore' => ['email', 'team_a@example.test', 'teamxa@example.test', 'TEAM_A@'],
            'name escape character' => ['name', 'Team!_A', 'Team_A', 'team!_a'],
            'phone substring' => ['phone', '+254 712 345 678', '+254 723 456 789', '712 345'],
        ];
    }

    public function test_literal_task_search_remains_grouped_with_status_worker_and_due_filters(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 5)->setTime(12, 0));
        $user = User::factory()->create();
        $worker = Worker::factory()->create(['name' => 'Team_A', 'role' => 'Driver']);
        $otherWorker = Worker::factory()->create(['name' => 'Team_A', 'role' => 'Driver']);
        $task = Task::factory()->for($worker)->overdue()->create(['title' => 'Inspect seedlings', 'description' => null]);
        Task::factory()->for($worker)->overdue()->completed()->create(['title' => 'Inspect seedlings', 'description' => null]);
        Task::factory()->for($otherWorker)->overdue()->create(['title' => 'Inspect seedlings', 'description' => null]);
        Task::factory()->for($worker)->create([
            'title' => 'Inspect seedlings',
            'description' => null,
            'assigned_date' => '2026-11-05',
            'due_date' => '2026-11-12',
            'status' => TaskStatus::Pending,
        ]);

        $response = $this->actingAs($user)->get(route('tasks.index', [
            'search' => 'team_a',
            'status' => TaskStatus::Pending->value,
            'worker_id' => $worker->id,
            'due' => 'overdue',
        ]));

        $response->assertOk();
        $this->assertSame([$task->id], $response->viewData('tasks')->pluck('id')->all());
    }

    public function test_literal_worker_search_remains_grouped_with_active_status(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create(['role' => 'Team_A']);
        Worker::factory()->inactive()->create(['role' => 'Team_A']);

        $response = $this->actingAs($user)->get(route('workers.index', ['search' => 'team_a', 'status' => 'active']));

        $response->assertOk();
        $this->assertSame([$worker->id], $response->viewData('workers')->pluck('id')->all());
    }
}
