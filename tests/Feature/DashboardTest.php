<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_dashboard_summarises_task_statuses_and_completion_percentage(): void
    {
        $user = User::factory()->create(['name' => 'Grace Achieng']);
        $worker = Worker::factory()->create(['name' => 'Daniel Mwangi']);

        Task::factory()->for($worker)->create([
            'title' => 'Harvest tomatoes',
            'status' => TaskStatus::Pending,
            'due_date' => today()->addDay()->toDateString(),
        ]);
        Task::factory()->for($worker)->create([
            'title' => 'Irrigate field B',
            'status' => TaskStatus::InProgress,
            'due_date' => today()->addDays(2)->toDateString(),
        ]);
        Task::factory()->for($worker)->completed()->create([
            'title' => 'Deliver to the market',
            'due_date' => today()->subDays(5)->toDateString(),
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Task completion')
            ->assertSee('Harvest tomatoes')
            ->assertSee('Irrigate field B')
            ->assertSee($worker->name);

        $this->assertSame(3, $response->viewData('totalTasks'));
        $this->assertSame(1, $response->viewData('pendingTasks'));
        $this->assertSame(1, $response->viewData('inProgressTasks'));
        $this->assertSame(1, $response->viewData('completedTasks'));
        $this->assertSame(0, $response->viewData('overdueTasks'));
        $this->assertSame(33, $response->viewData('completionPercentage'));
    }

    public function test_dashboard_counts_overdue_open_tasks_only(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create();

        Task::factory()->for($worker)->overdue()->create([
            'title' => 'Inspect drip lines',
        ]);
        Task::factory()->for($worker)->completed()->create([
            'title' => 'Completed but past due',
            'due_date' => today()->subDays(3)->toDateString(),
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Inspect drip lines')
            ->assertSee('Overdue');

        $this->assertSame(1, $response->viewData('overdueTasks'));
    }

    public function test_dashboard_handles_an_empty_farm_without_dividing_by_zero(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('The queue is clear')
            ->assertSee('No active workers');

        $this->assertSame(0, $response->viewData('totalTasks'));
        $this->assertSame(0, $response->viewData('completionPercentage'));
    }

    public function test_dashboard_focus_includes_open_tasks_due_within_seven_days_and_overdue_work(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 5)->setTime(12, 0));
        $user = User::factory()->create();
        $worker = Worker::factory()->create();
        $overdueTask = Task::factory()->for($worker)->overdue()->create();
        $todayTask = Task::factory()->for($worker)->create([
            'due_date' => '2026-11-05',
            'status' => TaskStatus::InProgress,
        ]);
        $seventhDayTask = Task::factory()->for($worker)->create([
            'due_date' => '2026-11-12',
            'status' => TaskStatus::Pending,
        ]);
        Task::factory()->for($worker)->create(['due_date' => '2026-11-13', 'status' => TaskStatus::Pending]);
        Task::factory()->for($worker)->completed()->create(['due_date' => '2026-11-04']);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $this->assertSame([$overdueTask->id, $todayTask->id, $seventhDayTask->id], $response->viewData('focusTasks')->pluck('id')->all());
        $this->assertSame(1, $response->viewData('overdueTasks'));
    }

    public function test_dashboard_counts_workers_independently_of_its_five_worker_preview(): void
    {
        $user = User::factory()->create();
        Worker::factory()->count(6)->create();
        Worker::factory()->inactive()->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $this->assertSame(6, $response->viewData('activeWorkerCount'));
        $this->assertSame(7, $response->viewData('totalWorkerCount'));
        $this->assertCount(5, $response->viewData('activeWorkers'));
    }
}
