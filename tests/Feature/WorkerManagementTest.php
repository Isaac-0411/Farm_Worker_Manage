<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Http\Requests\StoreWorkerRequest;
use App\Http\Requests\UpdateWorkerRequest;
use App\Models\Task;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WorkerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_worker_pages(): void
    {
        $worker = Worker::factory()->create();

        $this->get(route('workers.index'))->assertRedirect(route('login'));
        $this->get(route('workers.create'))->assertRedirect(route('login'));
        $this->get(route('workers.show', $worker))->assertRedirect(route('login'));
        $this->get(route('workers.edit', $worker))->assertRedirect(route('login'));
        $this->post(route('workers.store'))->assertRedirect(route('login'));
        $this->put(route('workers.update', $worker))->assertRedirect(route('login'));
        $this->delete(route('workers.destroy', $worker))->assertRedirect(route('login'));
    }

    public function test_worker_register_renders_workers_and_supports_search_and_status_filters(): void
    {
        $user = User::factory()->create();
        $activeWorker = Worker::factory()->create([
            'name' => 'Grace Achieng',
            'role' => 'Harvester',
        ]);
        $inactiveWorker = Worker::factory()->inactive()->create([
            'name' => 'Daniel Mwangi',
            'role' => 'Driver',
        ]);

        $this->actingAs($user)
            ->get(route('workers.index'))
            ->assertOk()
            ->assertSee($activeWorker->name)
            ->assertSee($inactiveWorker->name);

        $this->actingAs($user)
            ->get(route('workers.index', ['search' => 'Grace']))
            ->assertOk()
            ->assertSee($activeWorker->name)
            ->assertDontSee($inactiveWorker->name);

        $this->actingAs($user)
            ->get(route('workers.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee($inactiveWorker->name)
            ->assertDontSee($activeWorker->name);
    }

    public function test_create_worker_page_renders_role_options(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('workers.create'))
            ->assertOk()
            ->assertSee('Add a farm worker')
            ->assertSee('Irrigation Technician');
    }

    #[DataProvider('workerSummaryCounts')]
    public function test_worker_summary_counts_all_active_and_inactive_records_despite_filters_and_pagination(int $activeCount, int $inactiveCount, int $totalCount): void
    {
        $user = User::factory()->create();
        Worker::factory()->count($activeCount)->create();
        Worker::factory()->count($inactiveCount)->inactive()->create();

        $response = $this->actingAs($user)->get(route('workers.index', ['status' => 'active']));

        $response->assertOk();
        $this->assertSame($activeCount, $response->viewData('activeWorkers'));
        $this->assertSame($inactiveCount, $response->viewData('inactiveWorkers'));
        $this->assertSame($totalCount, $response->viewData('totalWorkers'));
    }

    /**
     * @return array<string, array{int, int, int}>
     */
    public static function workerSummaryCounts(): array
    {
        return [
            'empty farm' => [0, 0, 0],
            'inactive workers only' => [0, 2, 2],
            'active workers only' => [2, 0, 2],
            'mixed workers across pages' => [9, 2, 11],
        ];
    }

    public function test_valid_worker_payload_creates_the_worker(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('workers.store'), [
            'name' => '  Grace   Achieng ',
            'role' => 'Harvester',
            'email' => 'GRACE.ACHIENG@GMAIL.COM',
            'phone' => '+254 712 345 678',
            'is_active' => '1',
        ]);

        $worker = Worker::query()->where('email', 'grace.achieng@gmail.com')->firstOrFail();

        $response->assertRedirect(route('workers.show', $worker))
            ->assertSessionHas('success');

        $this->assertSame('Grace Achieng', $worker->name);
        $this->assertSame('+254 712 345 678', $worker->phone);
        $this->assertTrue($worker->is_active);
    }

    public function test_worker_payload_requires_required_fields_and_a_unique_email(): void
    {
        $user = User::factory()->create();
        $existingWorker = Worker::factory()->create(['email' => 'existing.worker@gmail.com']);

        $response = $this->actingAs($user)
            ->from(route('workers.create'))
            ->post(route('workers.store'), [
                'name' => '',
                'role' => '',
                'email' => $existingWorker->email,
                'phone' => '',
            ]);

        $response->assertRedirect(route('workers.create'))
            ->assertSessionHasErrors(['name', 'role', 'phone', 'email']);

        $this->assertSame(1, Worker::query()->count());
    }

    public function test_worker_show_page_displays_the_worker_and_assigned_tasks(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create([
            'name' => 'Grace Achieng',
            'role' => 'Harvester',
        ]);
        $task = Task::factory()->for($worker)->create(['title' => 'Harvest tomatoes']);

        $this->actingAs($user)
            ->get(route('workers.show', $worker))
            ->assertOk()
            ->assertSee($worker->name)
            ->assertSee($worker->role)
            ->assertSee($task->title);
    }

    public function test_worker_completion_includes_all_assigned_tasks_beyond_the_current_page(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 5)->setTime(12, 0));
        $user = User::factory()->create();
        $worker = Worker::factory()->create();
        $completedTask = Task::factory()->for($worker)->completed()->create([
            'assigned_date' => '2026-11-01',
            'due_date' => '2026-11-02',
        ]);
        Task::factory()->count(6)->for($worker)->create([
            'assigned_date' => '2026-11-01',
            'due_date' => '2026-11-05',
            'status' => TaskStatus::Pending,
        ]);
        Task::factory()->completed()->create();

        $response = $this->actingAs($user)->get(route('workers.show', $worker));

        $response->assertOk()->assertSee('14%')->assertSee('1 of 7 assigned tasks completed.');
        $this->assertSame(14, $response->viewData('completionRate'));
        $this->assertSame(7, $response->viewData('tasks')->total());
        $this->assertCount(6, $response->viewData('tasks')->items());
        $this->assertFalse($response->viewData('tasks')->contains('id', $completedTask->id));
    }

    public function test_worker_completion_is_zero_when_the_worker_has_no_tasks(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create();
        Task::factory()->completed()->create();

        $response = $this->actingAs($user)->get(route('workers.show', $worker));

        $response->assertOk()->assertSee('0%')->assertSee('No tasks assigned');
        $this->assertSame(0, $response->viewData('completionRate'));
        $this->assertSame(0, $response->viewData('tasks')->total());
    }

    public function test_inactive_worker_page_does_not_offer_task_assignment(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->inactive()->create([
            'name' => 'Retired Ruto',
        ]);

        $this->actingAs($user)
            ->get(route('workers.show', $worker))
            ->assertOk()
            ->assertSee('Reactivate to assign')
            ->assertSee('Reactivate worker')
            ->assertDontSee(route('tasks.create', ['worker_id' => $worker->id]));
    }

    public function test_worker_edit_page_renders_the_current_record(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create([
            'name' => 'Grace Achieng',
            'role' => 'Harvester',
        ]);

        $this->actingAs($user)
            ->get(route('workers.edit', $worker))
            ->assertOk()
            ->assertSee('Edit Grace Achieng')
            ->assertSee('Harvester')
            ->assertSee('Save changes');
    }

    public function test_worker_can_be_updated(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create();

        $response = $this->actingAs($user)->put(route('workers.update', $worker), [
            'name' => 'Updated Name',
            'role' => 'Field Supervisor',
            'email' => null,
            'phone' => '+254 700 000 000',
            'is_active' => '0',
        ]);

        $response->assertRedirect(route('workers.show', $worker))
            ->assertSessionHas('success');

        $worker->refresh();

        $this->assertSame('Updated Name', $worker->name);
        $this->assertSame('Field Supervisor', $worker->role);
        $this->assertNull($worker->email);
        $this->assertFalse($worker->is_active);
    }

    public function test_worker_with_assigned_tasks_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create();
        Task::factory()->for($worker)->create();

        $response = $this->actingAs($user)->delete(route('workers.destroy', $worker));

        $response->assertRedirect(route('workers.show', $worker))
            ->assertSessionHas('error');

        $this->assertModelExists($worker);
    }

    public function test_worker_without_tasks_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create();

        $response = $this->actingAs($user)->delete(route('workers.destroy', $worker));

        $response->assertRedirect(route('workers.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($worker);
    }

    /**
     * @return array<string, array{string, mixed, string}>
     */
    public static function invalidWorkerInputs(): array
    {
        return [
            'array name' => ['name', ['Grace'], 'The name field must be a string.'],
            'array role' => ['role', ['Harvester'], 'The role field must be a string.'],
            'array email' => ['email', ['worker@example.com'], 'The email field must be a string.'],
            'array phone' => ['phone', ['+254 712 345 678'], 'The phone field must be a string.'],
            'array active status' => ['is_active', ['1'], 'The is active field must be true or false.'],
            'invalid active status' => ['is_active', 'invalid', 'The is active field must be true or false.'],
            'missing active status' => ['is_active', null, 'The is active field is required.'],
            'phone without digits' => ['phone', 'call me', 'Enter a phone number using digits, spaces, +, parentheses, or hyphens, with an optional extension.'],
            'punctuation-only phone' => ['phone', '() - .', 'Enter a phone number using digits, spaces, +, parentheses, or hyphens, with an optional extension.'],
            'phone with only an x extension' => ['phone', '() x123', 'Enter a phone number using digits, spaces, +, parentheses, or hyphens, with an optional extension.'],
            'phone with only an ext extension' => ['phone', '--- ext 123', 'Enter a phone number using digits, spaces, +, parentheses, or hyphens, with an optional extension.'],
            'phone with only an ext dot extension' => ['phone', '() ext. 123', 'Enter a phone number using digits, spaces, +, parentheses, or hyphens, with an optional extension.'],
            'phone with only a hash extension' => ['phone', '... #123', 'Enter a phone number using digits, spaces, +, parentheses, or hyphens, with an optional extension.'],
        ];
    }

    #[DataProvider('invalidWorkerInputs')]
    public function test_invalid_worker_input_is_rejected_on_creation(string $field, mixed $value, string $message): void
    {
        $user = User::factory()->create();
        $payload = Worker::factory()->raw(['phone' => '+254 712 345 678']);
        $payload[$field] = $value;

        $response = $this->actingAs($user)
            ->from(route('workers.create'))
            ->post(route('workers.store'), $payload);

        $response->assertRedirect(route('workers.create'))
            ->assertSessionHasErrors([$field => $message]);

        $this->assertDatabaseCount('workers', 0);
    }

    #[DataProvider('invalidWorkerInputs')]
    public function test_invalid_worker_input_does_not_update_the_worker(string $field, mixed $value, string $message): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create(['phone' => '+254 712 345 678']);
        $originalAttributes = $worker->getAttributes();
        $payload = $worker->only(['name', 'role', 'email', 'phone', 'is_active']);
        $payload[$field] = $value;

        $response = $this->actingAs($user)
            ->from(route('workers.edit', $worker))
            ->put(route('workers.update', $worker), $payload);

        $response->assertRedirect(route('workers.edit', $worker))
            ->assertSessionHasErrors([$field => $message]);

        $this->assertDatabaseHas('workers', $originalAttributes);
    }

    public function test_malformed_worker_filters_fall_back_to_the_unfiltered_register(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create();

        $this->actingAs($user)
            ->get(route('workers.index', ['search' => ['name'], 'status' => ['active']]))
            ->assertOk()
            ->assertViewHas('search', '')
            ->assertViewHas('status', 'all')
            ->assertSee($worker->name);
    }

    #[DataProvider('validWorkerPhones')]
    public function test_worker_phone_supports_international_format_and_an_extension(string $phone): void
    {
        $user = User::factory()->create();
        $payload = Worker::factory()->raw(['phone' => $phone]);

        $response = $this->actingAs($user)->post(route('workers.store'), $payload);

        $response->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('workers', ['phone' => $phone]);
    }

    #[DataProvider('validWorkerPhones')]
    public function test_worker_update_supports_international_phone_format_and_an_extension(string $phone): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create(['phone' => '+254 700 000 000']);
        $payload = [...$worker->only(['name', 'role', 'email', 'is_active']), 'phone' => $phone];

        $response = $this->actingAs($user)->put(route('workers.update', $worker), $payload);

        $response->assertRedirect(route('workers.show', $worker))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('workers', ['id' => $worker->id, 'phone' => $phone]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function validWorkerPhones(): array
    {
        return [
            'local number' => ['020 1234-5678'],
            'international number' => ['+254 712 345 678'],
            'x extension' => ['+1 (202) 555-0100 x42'],
            'ext extension' => ['+1 (202) 555-0100 ext 42'],
            'ext dot extension' => ['+44 (20) 1234-5678 ext. 123'],
            'hash extension' => ['+44 (20) 1234-5678 #123'],
        ];
    }

    public function test_worker_update_can_keep_its_own_email_but_not_another_workers_email(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create(['email' => 'grace@example.com', 'phone' => '+254 712 345 678']);
        $otherWorker = Worker::factory()->create(['email' => 'daniel@example.com']);
        $payload = $worker->only(['name', 'role', 'email', 'phone', 'is_active']);

        $this->actingAs($user)
            ->put(route('workers.update', $worker), [...$payload, 'email' => 'GRACE@EXAMPLE.COM'])
            ->assertRedirect(route('workers.show', $worker))
            ->assertSessionHasNoErrors();

        $this->actingAs($user)
            ->put(route('workers.update', $worker), [...$payload, 'email' => strtoupper($otherWorker->email)])
            ->assertSessionHasErrors(['email' => 'The email has already been taken.']);

        $this->assertSame('grace@example.com', $worker->fresh()->email);
    }

    public function test_worker_creation_reports_an_email_taken_after_validation_without_creating_a_duplicate(): void
    {
        $user = User::factory()->create();
        $payload = Worker::factory()->raw([
            'name' => 'Grace Achieng',
            'email' => 'GRACE@EXAMPLE.COM',
            'phone' => '+254 712 345 678',
        ]);
        $this->app->afterResolving(StoreWorkerRequest::class, function (StoreWorkerRequest $request): void {
            Worker::factory()->create([
                'name' => 'Competing worker',
                'email' => $request->validated('email'),
            ]);
        });

        $this->actingAs($user)->from(route('workers.create'))->post(route('workers.store'), $payload)
            ->assertRedirect(route('workers.create'))
            ->assertSessionHasErrors(['email' => 'The email has already been taken.'])
            ->assertSessionMissing('success');

        $this->assertDatabaseCount('workers', 1);
        $this->assertDatabaseHas('workers', ['name' => 'Competing worker', 'email' => 'grace@example.com']);
    }

    public function test_worker_update_reports_an_email_taken_after_validation_without_changing_the_worker(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create(['email' => 'original@example.com', 'phone' => '+254 712 345 678']);
        $otherWorker = Worker::factory()->create(['email' => 'other@example.com']);
        $originalAttributes = $worker->fresh()->getAttributes();
        $payload = [
            ...$worker->only(['name', 'role', 'email', 'phone', 'is_active']),
            'name' => 'Unexpected replacement',
            'email' => 'claimed@example.com',
        ];
        $this->app->afterResolving(UpdateWorkerRequest::class, function (UpdateWorkerRequest $request) use ($otherWorker): void {
            $otherWorker->update(['email' => $request->validated('email')]);
        });

        $this->actingAs($user)->from(route('workers.edit', $worker))->put(route('workers.update', $worker), $payload)
            ->assertRedirect(route('workers.edit', $worker))
            ->assertSessionHasErrors(['email' => 'The email has already been taken.'])
            ->assertSessionMissing('success');

        $this->assertSame($originalAttributes, $worker->fresh()->getAttributes());
        $this->assertDatabaseCount('workers', 2);
        $this->assertDatabaseHas('workers', ['id' => $otherWorker->id, 'email' => 'claimed@example.com']);
    }

    public function test_worker_creation_does_not_hide_an_unrelated_unique_constraint_violation(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create();
        $payload = Worker::factory()->raw(['phone' => '+254 712 345 678']);
        Exceptions::fake([UniqueConstraintViolationException::class]);
        $dispatcher = Worker::getEventDispatcher();
        Worker::setEventDispatcher(clone $dispatcher);
        Worker::creating(function (Worker $newWorker) use ($worker): void {
            $newWorker->id = $worker->id;
        });

        try {
            $response = $this->actingAs($user)->post(route('workers.store'), $payload);
        } finally {
            Worker::setEventDispatcher($dispatcher);
        }

        $response->assertInternalServerError()->assertSessionHasNoErrors();

        Exceptions::assertReported(UniqueConstraintViolationException::class);
        $this->assertDatabaseCount('workers', 1);
        $this->assertModelExists($worker);
    }

    public function test_worker_deletion_preserves_a_task_assigned_after_the_initial_check(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create();
        $dispatcher = Worker::getEventDispatcher();
        Worker::setEventDispatcher(clone $dispatcher);
        Worker::deleting(function (Worker $worker): void {
            Task::factory()->for($worker)->completed()->create(['title' => 'Preserve the task record']);
        });

        try {
            $response = $this->actingAs($user)->delete(route('workers.destroy', $worker));
        } finally {
            Worker::setEventDispatcher($dispatcher);
        }

        $response->assertRedirect(route('workers.show', $worker))
            ->assertSessionHas('error', 'This worker still has assigned tasks. Reassign or remove those tasks before deleting the worker.');

        $this->assertModelExists($worker);
        $this->assertDatabaseHas('tasks', ['worker_id' => $worker->id, 'title' => 'Preserve the task record']);
    }

    public function test_worker_deletion_does_not_hide_an_unrelated_database_error(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create();
        $exception = new QueryException('sqlite', 'delete from workers where id = ?', [$worker->id], new PDOException('Unexpected database failure'));
        Exceptions::fake([QueryException::class]);
        $dispatcher = Worker::getEventDispatcher();
        Worker::setEventDispatcher(clone $dispatcher);
        Worker::deleting(function (Worker $worker) use ($exception): void {
            throw $exception;
        });

        try {
            $response = $this->actingAs($user)->delete(route('workers.destroy', $worker));
        } finally {
            Worker::setEventDispatcher($dispatcher);
        }

        $response->assertInternalServerError();

        Exceptions::assertReported(fn (QueryException $reported): bool => $reported === $exception);
        $this->assertModelExists($worker);
    }

    public function test_extreme_worker_page_number_falls_back_to_the_first_page(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create();

        $response = $this->actingAs($user)->get(route('workers.index', ['page' => PHP_INT_MAX]));

        $response->assertOk();
        $this->assertSame(1, $response->viewData('workers')->currentPage());
        $this->assertSame([$worker->id], $response->viewData('workers')->pluck('id')->all());
    }

    public function test_stale_worker_page_redirects_to_the_last_page_with_filters_retained(): void
    {
        $user = User::factory()->create();
        Worker::factory()->count(9)->create(['name' => 'Grace Achieng']);
        $filters = ['search' => 'Grace', 'status' => 'active'];

        $this->actingAs($user)->get(route('workers.index', [...$filters, 'page' => 3]))
            ->assertRedirect(route('workers.index', [...$filters, 'page' => 2]));

        $response = $this->get(route('workers.index', [...$filters, 'page' => 2]));

        $response->assertOk();
        $this->assertSame(9, $response->viewData('workers')->total());
        $this->assertCount(1, $response->viewData('workers')->items());
    }

    public function test_extreme_worker_task_page_number_falls_back_to_the_first_page(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create();
        $task = Task::factory()->for($worker)->create();

        $response = $this->actingAs($user)->get(route('workers.show', [$worker, 'page' => PHP_INT_MAX]));

        $response->assertOk();
        $this->assertSame(1, $response->viewData('tasks')->currentPage());
        $this->assertSame([$task->id], $response->viewData('tasks')->pluck('id')->all());
    }

    public function test_stale_worker_task_page_redirects_to_the_last_page_with_query_strings_retained(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create();
        Task::factory()->count(7)->for($worker)->create();

        $this->actingAs($user)->get(route('workers.show', [$worker, 'context' => 'monitoring', 'page' => 3]))
            ->assertRedirect(route('workers.show', [$worker, 'context' => 'monitoring', 'page' => 2]));

        $response = $this->get(route('workers.show', [$worker, 'context' => 'monitoring', 'page' => 2]));

        $response->assertOk();
        $this->assertSame(7, $response->viewData('tasks')->total());
        $this->assertCount(1, $response->viewData('tasks')->items());
    }

    public function test_updating_a_worker_deleted_after_validation_returns_not_found(): void
    {
        $user = User::factory()->create();
        $worker = Worker::factory()->create(['phone' => '+254 712 345 678']);
        $payload = $worker->only(['name', 'role', 'email', 'phone', 'is_active']);
        $this->app->afterResolving(UpdateWorkerRequest::class, function (UpdateWorkerRequest $request) use ($worker): void {
            $worker->delete();
        });

        $this->actingAs($user)->put(route('workers.update', $worker), $payload)
            ->assertNotFound()
            ->assertSessionMissing('success');

        $this->assertModelMissing($worker);
        $this->assertDatabaseCount('workers', 0);
    }
}
