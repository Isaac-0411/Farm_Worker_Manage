<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Requests\UpdateTaskStatusRequest;
use App\Models\Task;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TaskManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_task_pages(): void
    {
        $task = Task::factory()->create();

        $this->get(route('tasks.index'))->assertRedirect(route('login'));
        $this->get(route('tasks.create'))->assertRedirect(route('login'));
        $this->get(route('tasks.show', $task))->assertRedirect(route('login'));
        $this->get(route('tasks.edit', $task))->assertRedirect(route('login'));
        $this->post(route('tasks.store'))->assertRedirect(route('login'));
        $this->put(route('tasks.update', $task))->assertRedirect(route('login'));
        $this->patch(route('tasks.status.update', $task))->assertRedirect(route('login'));
        $this->delete(route('tasks.destroy', $task))->assertRedirect(route('login'));
    }

    public function test_task_board_renders_tasks_and_search_matches_task_titles_or_workers(): void
    {
        $user = User::factory()->create();
        $grace = Worker::factory()->create(['name' => 'Grace Achieng']);
        $daniel = Worker::factory()->create(['name' => 'Daniel Mwangi']);

        $graceTask = Task::factory()->for($grace)->create(['title' => 'Harvest tomatoes']);
        $danielTask = Task::factory()->for($daniel)->create(['title' => 'Repair the north fence']);

        $this->actingAs($user)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertSee($graceTask->title)
            ->assertSee($danielTask->title);

        $this->actingAs($user)
            ->get(route('tasks.index', ['search' => 'Grace']))
            ->assertOk()
            ->assertSee($graceTask->title)
            ->assertDontSee($danielTask->title);

        $this->actingAs($user)
            ->get(route('tasks.index', ['search' => 'north fence']))
            ->assertOk()
            ->assertSee($danielTask->title)
            ->assertDontSee($graceTask->title);
    }

    public function test_task_board_filters_by_status(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create();

        $pendingTask = Task::factory()->for($worker)->create([
            'title' => 'Collect soil samples',
            'status' => TaskStatus::Pending,
        ]);
        $completedTask = Task::factory()->for($worker)->completed()->create([
            'title' => 'Deliver to the market',
        ]);

        $this->actingAs($user)
            ->get(route('tasks.index', ['status' => TaskStatus::Completed->value]))
            ->assertOk()
            ->assertSee($completedTask->title)
            ->assertDontSee($pendingTask->title);
    }

    public function test_task_board_filters_by_due_window_and_worker(): void
    {
        $user = User::factory()->create();
        $grace = Worker::factory()->create();
        $daniel = Worker::factory()->create();

        $overdueTask = Task::factory()->for($grace)->overdue()->create([
            'title' => 'Inspect drip lines',
        ]);
        $upcomingTask = Task::factory()->for($daniel)->create([
            'title' => 'Prepare seedbeds',
            'assigned_date' => today()->toDateString(),
            'due_date' => today()->addDays(10)->toDateString(),
            'status' => TaskStatus::Pending,
        ]);

        $this->actingAs($user)
            ->get(route('tasks.index', ['due' => 'overdue']))
            ->assertOk()
            ->assertSee($overdueTask->title)
            ->assertDontSee($upcomingTask->title);

        $this->actingAs($user)
            ->get(route('tasks.index', ['worker_id' => $daniel->id]))
            ->assertOk()
            ->assertSee($upcomingTask->title)
            ->assertDontSee($overdueTask->title);
    }

    public function test_task_board_includes_due_window_boundary_dates(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create();

        $startOfWeekTask = Task::factory()->for($worker)->create([
            'title' => 'Start of week boundary',
            'assigned_date' => today()->startOfWeek()->toDateString(),
            'due_date' => today()->startOfWeek()->toDateString(),
            'status' => TaskStatus::Pending,
        ]);

        $startOfMonthTask = Task::factory()->for($worker)->create([
            'title' => 'Start of month boundary',
            'assigned_date' => today()->startOfMonth()->toDateString(),
            'due_date' => today()->startOfMonth()->toDateString(),
            'status' => TaskStatus::Pending,
        ]);

        $this->actingAs($user)
            ->get(route('tasks.index', ['due' => 'this_week']))
            ->assertOk()
            ->assertSee($startOfWeekTask->title);

        $this->actingAs($user)
            ->get(route('tasks.index', ['due' => 'this_month']))
            ->assertOk()
            ->assertSee($startOfMonthTask->title);
    }

    public function test_task_board_summarises_status_counts(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create();

        Task::factory()->for($worker)->create(['status' => TaskStatus::Pending]);
        Task::factory()->for($worker)->create(['status' => TaskStatus::InProgress]);
        Task::factory()->for($worker)->completed()->create();

        $response = $this->actingAs($user)->get(route('tasks.index'));

        $response->assertOk();
        $this->assertSame(1, $response->viewData('pendingTasks'));
        $this->assertSame(1, $response->viewData('inProgressTasks'));
        $this->assertSame(1, $response->viewData('completedTasks'));
        $this->assertSame(3, $response->viewData('totalTasks'));
    }

    public function test_task_board_rounds_completion_percentage_across_all_pages(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create();
        Task::factory()->count(6)->for($worker)->completed()->create();
        Task::factory()->count(3)->for($worker)->create(['status' => TaskStatus::InProgress]);

        $response = $this->actingAs($user)->get(route('tasks.index'));

        $response->assertOk()->assertSee('67%');
        $this->assertSame(67, $response->viewData('completionPercentage'));
        $this->assertSame(9, $response->viewData('totalTasks'));
        $this->assertCount(8, $response->viewData('tasks')->items());
    }

    public function test_task_board_shows_zero_completion_when_no_tasks_exist(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('tasks.index'));

        $response->assertOk()->assertSee('0%');
        $this->assertSame(0, $response->viewData('completionPercentage'));
        $this->assertSame(0, $response->viewData('totalTasks'));
    }

    public function test_create_task_page_only_offers_active_workers(): void
    {
        $user = User::factory()->create();
        $activeWorker = Worker::factory()->create(['name' => 'Grace Achieng']);
        $inactiveWorker = Worker::factory()->inactive()->create(['name' => 'Retired Ruto']);

        $this->actingAs($user)
            ->get(route('tasks.create'))
            ->assertOk()
            ->assertSee('Assign a task')
            ->assertSee($activeWorker->name)
            ->assertDontSee($inactiveWorker->name);
    }

    public function test_new_task_cannot_be_assigned_to_an_inactive_worker(): void
    {
        $user = User::factory()->create();
        $inactiveWorker = Worker::factory()->inactive()->create();

        $response = $this->actingAs($user)
            ->from(route('tasks.create'))
            ->post(route('tasks.store'), [
                'worker_id' => $inactiveWorker->id,
                'title' => 'Repair the north fence',
                'assigned_date' => '2026-11-03',
                'due_date' => '2026-11-05',
                'status' => TaskStatus::Pending->value,
            ]);

        $response->assertRedirect(route('tasks.create'))
            ->assertSessionHasErrors('worker_id');

        $this->assertSame(0, Task::query()->count());
    }

    public function test_existing_task_can_be_reassigned_to_an_inactive_worker(): void
    {
        $user = User::factory()->create();
        $originalWorker = Worker::factory()->create();
        $inactiveWorker = Worker::factory()->inactive()->create();
        $task = Task::factory()->for($originalWorker)->create();

        $response = $this->actingAs($user)->put(route('tasks.update', $task), [
            'worker_id' => $inactiveWorker->id,
            'title' => 'Repair the north fence',
            'assigned_date' => '2026-11-03',
            'due_date' => '2026-11-05',
            'status' => TaskStatus::Pending->value,
        ]);

        $response->assertRedirect(route('tasks.show', $task))
            ->assertSessionHas('success');

        $this->assertSame($inactiveWorker->id, $task->refresh()->worker_id);
    }

    public function test_valid_task_payload_creates_the_task(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create();

        $response = $this->actingAs($user)->post(route('tasks.store'), [
            'worker_id' => $worker->id,
            'title' => '  Harvest   tomatoes ',
            'description' => 'Pick the ripe fruit from greenhouse 2.',
            'assigned_date' => '2026-11-03',
            'due_date' => '2026-11-10',
            'status' => TaskStatus::InProgress->value,
        ]);

        $task = Task::query()->firstOrFail();

        $response->assertRedirect(route('tasks.show', $task))
            ->assertSessionHas('success');

        $this->assertSame($worker->id, $task->worker_id);
        $this->assertSame('Harvest tomatoes', $task->title);
        $this->assertSame('Pick the ripe fruit from greenhouse 2.', $task->description);
        $this->assertSame(TaskStatus::InProgress, $task->status);
        $this->assertSame('2026-11-10', $task->due_date->toDateString());
    }

    public function test_task_payload_requires_fields_and_a_due_date_on_or_after_the_assigned_date(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('tasks.create'))
            ->post(route('tasks.store'), [
                'worker_id' => '',
                'title' => '',
                'assigned_date' => '2026-11-10',
                'due_date' => '2026-11-03',
                'status' => 'not-a-status',
            ]);

        $response->assertRedirect(route('tasks.create'))
            ->assertSessionHasErrors(['worker_id', 'title', 'due_date', 'status']);

        $this->assertSame(0, Task::query()->count());
    }

    public function test_task_show_page_displays_the_task_and_worker(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create(['name' => 'Grace Achieng']);
        $task = Task::factory()->for($worker)->create([
            'title' => 'Harvest tomatoes',
            'description' => 'Start at sunrise.',
        ]);

        $this->actingAs($user)
            ->get(route('tasks.show', $task))
            ->assertOk()
            ->assertSee($task->title)
            ->assertSee($worker->name)
            ->assertSee('Start at sunrise.');
    }

    #[DataProvider('taskDueMessages')]
    public function test_task_details_show_the_due_message_for_the_date_and_status(TaskStatus $status, string $dueDate, string $message): void
    {
        $this->travelTo(now()->setDate(2026, 11, 5)->setTime(12, 0));
        $user = User::factory()->create();
        $task = Task::factory()->create([
            'title' => 'Inspect drip lines',
            'description' => null,
            'assigned_date' => '2026-11-01',
            'due_date' => $dueDate,
            'status' => $status,
        ]);

        $this->actingAs($user)->get(route('tasks.show', $task))
            ->assertOk()
            ->assertSee($message);
    }

    /**
     * @return array<string, array{TaskStatus, string, string}>
     */
    public static function taskDueMessages(): array
    {
        return [
            'pending past due' => [TaskStatus::Pending, '2026-11-04', 'Overdue by 1 day'],
            'in progress past due' => [TaskStatus::InProgress, '2026-11-03', 'Overdue by 2 days'],
            'pending due today' => [TaskStatus::Pending, '2026-11-05', 'Due today'],
            'completed past due' => [TaskStatus::Completed, '2026-11-04', 'Task completed'],
            'pending due tomorrow' => [TaskStatus::Pending, '2026-11-06', 'Due in 1 day'],
        ];
    }

    public function test_task_edit_page_renders_the_current_record(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create(['name' => 'Grace Achieng']);
        $task = Task::factory()->for($worker)->create([
            'title' => 'Harvest tomatoes',
            'status' => TaskStatus::InProgress,
        ]);

        $this->actingAs($user)
            ->get(route('tasks.edit', $task))
            ->assertOk()
            ->assertSee('Edit task')
            ->assertSee('Harvest tomatoes')
            ->assertSee('Grace Achieng')
            ->assertSee('Save changes');
    }

    public function test_task_edit_page_lists_inactive_workers_for_reassignment(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create(['name' => 'Grace Achieng']);
        $inactiveWorker = Worker::factory()->inactive()->create(['name' => 'Retired Ruto']);
        $task = Task::factory()->for($worker)->create();

        $this->actingAs($user)
            ->get(route('tasks.edit', $task))
            ->assertOk()
            ->assertSee($inactiveWorker->name)
            ->assertSee('Existing tasks can stay with, or be reassigned to, an inactive worker.');
    }

    public function test_task_can_be_updated(): void
    {
        $user = User::factory()->create();
        $originalWorker = Worker::factory()->create();
        $newWorker = Worker::factory()->create();
        $task = Task::factory()->for($originalWorker)->create();

        $response = $this->actingAs($user)->put(route('tasks.update', $task), [
            'worker_id' => $newWorker->id,
            'title' => 'Repair the north fence',
            'description' => 'Use the spare posts.',
            'assigned_date' => '2026-11-03',
            'due_date' => '2026-11-05',
            'status' => TaskStatus::Completed->value,
        ]);

        $response->assertRedirect(route('tasks.show', $task))
            ->assertSessionHas('success');

        $task->refresh();

        $this->assertSame($newWorker->id, $task->worker_id);
        $this->assertSame('Repair the north fence', $task->title);
        $this->assertSame(TaskStatus::Completed, $task->status);
        $this->assertSame('2026-11-05', $task->due_date->toDateString());
    }

    public function test_task_status_can_be_updated_inline(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['status' => TaskStatus::Pending]);

        $response = $this->actingAs($user)
            ->from(route('tasks.show', $task))
            ->patch(route('tasks.status.update', $task), [
                'status' => TaskStatus::Completed->value,
            ]);

        $response->assertRedirect(route('tasks.show', $task))
            ->assertSessionHas('success');

        $this->assertSame(TaskStatus::Completed, $task->refresh()->status);
    }

    public function test_task_status_rejects_an_invalid_value(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['status' => TaskStatus::Pending]);

        $response = $this->actingAs($user)
            ->from(route('tasks.show', $task))
            ->patch(route('tasks.status.update', $task), [
                'status' => 'archived',
            ]);

        $response->assertRedirect(route('tasks.show', $task))
            ->assertSessionHasErrors('status');

        $this->assertSame(TaskStatus::Pending, $task->refresh()->status);
    }

    public function test_task_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create();

        $response = $this->actingAs($user)->delete(route('tasks.destroy', $task));

        $response->assertRedirect(route('tasks.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($task);
    }

    #[DataProvider('malformedFilters')]
    public function test_task_board_ignores_malformed_filters(string $field, mixed $value): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create();
        Task::factory()->count(2)->for($worker)->create();

        $response = $this->actingAs($user)->get(route('tasks.index', [$field => $value]));

        $response->assertOk();
        $this->assertSame(2, $response->viewData('tasks')->total());
    }

    /**
     * @return array<string, array{string, mixed}>
     */
    public static function malformedFilters(): array
    {
        return [
            'array search' => ['search', ['Harvest']],
            'array status' => ['status', ['completed']],
            'array due window' => ['due', ['today']],
            'array worker' => ['worker_id', [1]],
            'invalid worker' => ['worker_id', '1invalid'],
            'invalid status' => ['status', 'archived'],
            'invalid due window' => ['due', 'yesterday'],
        ];
    }

    public function test_malformed_worker_preselection_does_not_select_the_first_worker(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create();

        $response = $this->actingAs($user)->get(route('tasks.create', ['worker_id' => [$worker->id]]));

        $response->assertOk();
        $this->assertNull($response->viewData('selectedWorkerId'));
    }

    #[DataProvider('invalidTaskInputs')]
    public function test_creating_a_task_rejects_malformed_fields(string $field, mixed $value, string $message): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create();
        $payload = [
            'worker_id' => $worker->id,
            'title' => 'Harvest tomatoes',
            'description' => 'Pick the ripe fruit.',
            'assigned_date' => '2026-11-03',
            'due_date' => '2026-11-10',
            'status' => TaskStatus::Pending->value,
        ];
        $payload[$field] = $value;

        $this->actingAs($user)->postJson(route('tasks.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonPath("errors.{$field}.0", $message);

        $this->assertDatabaseCount('tasks', 0);
    }

    #[DataProvider('invalidTaskInputs')]
    public function test_updating_a_task_rejects_malformed_fields_without_changing_it(string $field, mixed $value, string $message): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create();
        $originalAttributes = $task->fresh()->getAttributes();
        $payload = [
            'worker_id' => $task->worker_id,
            'title' => 'Harvest tomatoes',
            'description' => 'Pick the ripe fruit.',
            'assigned_date' => '2026-11-03',
            'due_date' => '2026-11-10',
            'status' => TaskStatus::Pending->value,
        ];
        $payload[$field] = $value;

        $this->actingAs($user)->putJson(route('tasks.update', $task), $payload)
            ->assertUnprocessable()
            ->assertJsonPath("errors.{$field}.0", $message);

        $this->assertSame($originalAttributes, $task->fresh()->getAttributes());
    }

    /**
     * @return array<string, array{string, mixed, string}>
     */
    public static function invalidTaskInputs(): array
    {
        return [
            'array title' => ['title', ['Harvest'], 'The title field must be a string.'],
            'numeric title' => ['title', 123, 'The title field must be a string.'],
            'array description' => ['description', ['Instructions'], 'The description field must be a string.'],
            'numeric description' => ['description', 123, 'The description field must be a string.'],
            'timestamp assigned date' => ['assigned_date', '2026-11-03 08:00:00', 'The assigned date field must match the format Y-m-d.'],
            'timestamp due date' => ['due_date', '2026-11-10 08:00:00', 'The due date field must match the format Y-m-d.'],
            'invalid calendar date' => ['due_date', '2026-11-31', 'The due date field must match the format Y-m-d.'],
        ];
    }

    public function test_a_task_can_have_the_same_assigned_and_due_date(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create();

        $response = $this->actingAs($user)->post(route('tasks.store'), [
            'worker_id' => $worker->id,
            'title' => 'Harvest tomatoes',
            'assigned_date' => '2026-11-03',
            'due_date' => '2026-11-03',
            'status' => TaskStatus::Pending->value,
        ]);

        $task = Task::query()->sole();

        $response->assertRedirect(route('tasks.show', $task))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tasks', [
            'worker_id' => $worker->id,
            'description' => null,
        ]);
        $this->assertSame('2026-11-03', $task->assigned_date->toDateString());
        $this->assertSame('2026-11-03', $task->due_date->toDateString());
    }

    public function test_inline_status_update_ignores_other_task_fields(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['title' => 'Harvest tomatoes', 'status' => TaskStatus::Pending]);

        $this->actingAs($user)->from(route('tasks.show', $task))
            ->patch(route('tasks.status.update', $task), [
                'status' => TaskStatus::InProgress->value,
                'title' => 'Unexpected replacement',
                'worker_id' => 999999,
            ])->assertRedirect(route('tasks.show', $task))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Harvest tomatoes',
            'worker_id' => $task->worker_id,
            'status' => TaskStatus::InProgress->value,
        ]);
    }

    #[DataProvider('dueWindows')]
    public function test_due_filters_include_boundaries_and_exclude_outside_dates(string $due, array $expectedTitles): void
    {
        $this->travelTo(now()->setDate(2026, 11, 5)->setTime(12, 0));
        $user = User::factory()->create();
        $worker = Worker::factory()->create();
        Task::factory()->count(6)->for($worker)->state([
            'assigned_date' => '2026-11-01',
            'status' => TaskStatus::Pending,
        ])->sequence(
            ['title' => 'Yesterday', 'due_date' => '2026-11-04'],
            ['title' => 'Today', 'due_date' => '2026-11-05'],
            ['title' => 'Week end', 'due_date' => '2026-11-08'],
            ['title' => 'Month end', 'due_date' => '2026-11-30'],
            ['title' => 'Next month', 'due_date' => '2026-12-01'],
            ['title' => 'Completed yesterday', 'due_date' => '2026-11-04', 'status' => TaskStatus::Completed],
        )->create();

        $response = $this->actingAs($user)->get(route('tasks.index', ['due' => $due]));

        $response->assertOk();
        $this->assertSame($expectedTitles, $response->viewData('tasks')->pluck('title')->all());
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function dueWindows(): array
    {
        return [
            'overdue excludes completed and today' => ['overdue', ['Yesterday']],
            'today excludes past and future' => ['today', ['Today']],
            'week includes Sunday' => ['this_week', ['Yesterday', 'Today', 'Week end', 'Completed yesterday']],
            'month includes last day' => ['this_month', ['Yesterday', 'Today', 'Week end', 'Month end', 'Completed yesterday']],
        ];
    }

    public function test_task_search_and_filters_are_applied_together(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 5)->setTime(12, 0));
        $user = User::factory()->create();
        $worker = Worker::factory()->create(['name' => 'Grace Achieng', 'role' => 'Driver']);
        $otherWorker = Worker::factory()->create();
        $task = Task::factory()->for($worker)->overdue()->create(['title' => 'Harvest tomatoes']);
        Task::factory()->for($worker)->overdue()->create(['title' => 'Repair fence', 'description' => null]);
        Task::factory()->for($worker)->overdue()->completed()->create(['title' => 'Harvest completed']);
        Task::factory()->for($otherWorker)->overdue()->create(['title' => 'Harvest other field']);
        Task::factory()->for($worker)->create([
            'title' => 'Harvest next week',
            'due_date' => '2026-11-12',
            'status' => TaskStatus::Pending,
        ]);

        $response = $this->actingAs($user)->get(route('tasks.index', [
            'search' => 'Harvest',
            'status' => TaskStatus::Pending->value,
            'worker_id' => $worker->id,
            'due' => 'overdue',
        ]));

        $response->assertOk();
        $this->assertSame([$task->id], $response->viewData('tasks')->pluck('id')->all());
    }

    public function test_extreme_task_page_number_falls_back_to_the_first_page(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create();

        $response = $this->actingAs($user)->get(route('tasks.index', ['page' => PHP_INT_MAX]));

        $response->assertOk();
        $this->assertSame(1, $response->viewData('tasks')->currentPage());
        $this->assertSame([$task->id], $response->viewData('tasks')->pluck('id')->all());
    }

    public function test_stale_task_page_redirects_to_the_last_page_with_filters_retained(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 5)->setTime(12, 0));
        $user = User::factory()->create();
        $worker = Worker::factory()->create();
        Task::factory()->count(9)->for($worker)->overdue()->create(['title' => 'Harvest tomatoes']);
        $filters = [
            'search' => 'Harvest',
            'status' => TaskStatus::Pending->value,
            'worker_id' => $worker->id,
            'due' => 'overdue',
        ];

        $this->actingAs($user)->get(route('tasks.index', [...$filters, 'page' => 3]))
            ->assertRedirect(route('tasks.index', [...$filters, 'page' => 2]));

        $response = $this->get(route('tasks.index', [...$filters, 'page' => 2]));

        $response->assertOk();
        $this->assertSame(9, $response->viewData('tasks')->total());
        $this->assertCount(1, $response->viewData('tasks')->items());
    }

    public function test_task_creation_rechecks_a_worker_deactivated_after_validation(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create();
        $payload = Task::factory()->for($worker)->raw(['status' => TaskStatus::Pending->value]);
        $this->app->afterResolving(StoreTaskRequest::class, function (StoreTaskRequest $request) use ($worker): void {
            $worker->update(['is_active' => false]);
        });

        $this->actingAs($user)->from(route('tasks.create'))->post(route('tasks.store'), $payload)
            ->assertRedirect(route('tasks.create'))
            ->assertSessionHasErrors(['worker_id' => 'Choose an active worker for a new task.']);

        $this->assertFalse($worker->fresh()->is_active);
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_task_creation_rechecks_a_worker_deleted_after_validation(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create();
        $payload = Task::factory()->for($worker)->raw(['status' => TaskStatus::Pending->value]);
        $this->app->afterResolving(StoreTaskRequest::class, function (StoreTaskRequest $request) use ($worker): void {
            $worker->delete();
        });

        $this->actingAs($user)->from(route('tasks.create'))->post(route('tasks.store'), $payload)
            ->assertRedirect(route('tasks.create'))
            ->assertSessionHasErrors(['worker_id' => 'Choose an active worker for a new task.']);

        $this->assertModelMissing($worker);
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_task_reassignment_rechecks_a_destination_deleted_after_validation(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create();
        $originalAttributes = $task->fresh()->getAttributes();
        $newWorker = Worker::factory()->create();
        $payload = Task::factory()->for($newWorker)->raw(['status' => TaskStatus::Pending->value]);
        $this->app->afterResolving(UpdateTaskRequest::class, function (UpdateTaskRequest $request) use ($newWorker): void {
            $newWorker->delete();
        });

        $this->actingAs($user)->from(route('tasks.edit', $task))->put(route('tasks.update', $task), $payload)
            ->assertRedirect(route('tasks.edit', $task))
            ->assertSessionHasErrors(['worker_id' => 'This worker is no longer available. Choose another worker for this task.']);

        $this->assertModelMissing($newWorker);
        $this->assertSame($originalAttributes, $task->fresh()->getAttributes());
    }

    public function test_updating_a_task_deleted_after_validation_returns_not_found(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create();
        $payload = Task::factory()->raw(['worker_id' => $task->worker_id, 'status' => TaskStatus::Pending->value]);
        $this->app->afterResolving(UpdateTaskRequest::class, function (UpdateTaskRequest $request) use ($task): void {
            $task->delete();
        });

        $this->actingAs($user)->put(route('tasks.update', $task), $payload)
            ->assertNotFound();

        $this->assertModelMissing($task);
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_status_update_for_a_task_deleted_after_validation_returns_not_found(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['status' => TaskStatus::Pending]);
        $this->app->afterResolving(UpdateTaskStatusRequest::class, function (UpdateTaskStatusRequest $request) use ($task): void {
            $task->delete();
        });

        $this->actingAs($user)->from(route('tasks.show', $task))
            ->patch(route('tasks.status.update', $task), ['status' => TaskStatus::Completed->value])
            ->assertNotFound()
            ->assertSessionMissing('success');

        $this->assertModelMissing($task);
        $this->assertDatabaseCount('tasks', 0);
    }
}
