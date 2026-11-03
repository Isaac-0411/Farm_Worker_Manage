<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
