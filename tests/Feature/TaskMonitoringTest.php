<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TaskMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_deleted_worker_filter_returns_to_all_workers_without_losing_other_filters(): void
    {
        $user = User::factory()->create();
        $deletedWorker = Worker::factory()->create();
        $deletedWorker->delete();
        $task = Task::factory()->overdue()->create(['title' => 'Inspect irrigation']);

        $response = $this->actingAs($user)->get(route('tasks.index', [
            'worker_id' => $deletedWorker->id,
            'search' => 'Inspect',
            'status' => TaskStatus::Pending->value,
            'due' => 'overdue',
        ]));

        $response->assertOk()->assertSee($task->title);
        $this->assertSame(0, $response->viewData('workerId'));
        $this->assertSame('Inspect', $response->viewData('search'));
        $this->assertSame(TaskStatus::Pending->value, $response->viewData('status'));
        $this->assertSame('overdue', $response->viewData('due'));
        $this->assertSame([$task->id], $response->viewData('tasks')->pluck('id')->all());
    }

    #[DataProvider('statusChanges')]
    public function test_status_changes_update_both_monitoring_summaries(
        TaskStatus $originalStatus,
        TaskStatus $newStatus,
        int $pendingTasks,
        int $inProgressTasks,
        int $completedTasks,
        int $completionPercentage,
    ): void {
        $user = User::factory()->create();
        $worker = Worker::factory()->create();
        $task = Task::factory()->for($worker)->create(['status' => $originalStatus]);
        Task::factory()->for($worker)->create(['status' => TaskStatus::Pending]);

        $this->actingAs($user)->from(route('tasks.show', $task))
            ->patch(route('tasks.status.update', $task), ['status' => $newStatus->value])
            ->assertRedirect(route('tasks.show', $task))
            ->assertSessionHasNoErrors();

        $this->assertSame($newStatus, $task->fresh()->status);

        foreach (['dashboard', 'tasks.index'] as $routeName) {
            $response = $this->get(route($routeName));

            $response->assertOk();
            $this->assertSame(2, $response->viewData('totalTasks'));
            $this->assertSame($pendingTasks, $response->viewData('pendingTasks'));
            $this->assertSame($inProgressTasks, $response->viewData('inProgressTasks'));
            $this->assertSame($completedTasks, $response->viewData('completedTasks'));
            $this->assertSame($completionPercentage, $response->viewData('completionPercentage'));
        }
    }

    /**
     * @return array<string, array{TaskStatus, TaskStatus, int, int, int, int}>
     */
    public static function statusChanges(): array
    {
        return [
            'complete pending work' => [TaskStatus::Pending, TaskStatus::Completed, 1, 0, 1, 50],
            'reopen completed work' => [TaskStatus::Completed, TaskStatus::InProgress, 1, 1, 0, 0],
            'reset completed work' => [TaskStatus::Completed, TaskStatus::Pending, 2, 0, 0, 0],
        ];
    }

    public function test_filtered_assignments_keep_the_farm_wide_summary(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create();
        $pendingTask = Task::factory()->for($worker)->create(['status' => TaskStatus::Pending]);
        Task::factory()->for($worker)->completed()->create();

        $response = $this->actingAs($user)->get(route('tasks.index', ['status' => TaskStatus::Pending->value]));

        $response->assertOk();
        $this->assertSame([$pendingTask->id], $response->viewData('tasks')->pluck('id')->all());
        $this->assertSame(2, $response->viewData('totalTasks'));
        $this->assertSame(1, $response->viewData('completedTasks'));
        $this->assertSame(50, $response->viewData('completionPercentage'));
    }
}
