<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FormExperienceTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('guestForms')]
    public function test_guest_forms_display_errors_after_malformed_input(string $path, array $input, string $field): void
    {
        $this->from($path)->post($path, $input)
            ->assertRedirect($path)
            ->assertSessionHasErrors($field);

        $this->withCookie(config('session.cookie'), session()->getId())->get($path)->assertOk()
            ->assertSee('must be a string')
            ->assertSee('aria-invalid="true"', false);

        $this->assertDatabaseCount('users', 0);
    }

    public static function guestForms(): array
    {
        return [
            'login email' => ['/login', ['email' => ['bad'], 'password' => 'password'], 'email'],
            'registration name' => ['/register', [
                'name' => ['bad'], 'email' => 'test@example.com',
                'password' => 'password', 'password_confirmation' => 'password',
            ], 'name'],
            'registration email' => ['/register', [
                'name' => 'Farm Manager', 'email' => ['bad'],
                'password' => 'password', 'password_confirmation' => 'password',
            ], 'email'],
        ];
    }

    public function test_worker_form_retains_valid_values_after_malformed_input(): void
    {
        $this->actingAs(User::factory()->create())
            ->from('/workers/create')->post('/workers', [
                'name' => ['bad'], 'role' => 'Harvester', 'email' => ['bad'],
                'phone' => ['bad'], 'is_active' => ['bad'],
            ])
            ->assertRedirect('/workers/create')
            ->assertSessionHasErrors(['name', 'email', 'phone', 'is_active']);

        $this->withCookie(config('session.cookie'), session()->getId())->get('/workers/create')->assertOk()
            ->assertSee('Harvester')
            ->assertSee('The name field must be a string.')
            ->assertSee('aria-describedby="name-error"', false)
            ->assertSee('id="name-error"', false);

        $this->assertDatabaseCount('workers', 0);
    }

    public function test_task_form_displays_errors_after_malformed_input(): void
    {
        $worker = Worker::factory()->create();

        $this->actingAs(User::factory()->create())
            ->from('/tasks/create')->post('/tasks', [
                'worker_id' => [$worker->id], 'title' => ['bad'],
                'description' => ['bad'], 'assigned_date' => ['bad'],
                'due_date' => ['bad'], 'status' => ['bad'],
            ])
            ->assertRedirect('/tasks/create')
            ->assertSessionHasErrors(['worker_id', 'title', 'description', 'assigned_date', 'due_date', 'status']);

        $this->withCookie(config('session.cookie'), session()->getId())->get('/tasks/create')->assertOk()
            ->assertSee('The title field must be a string.')
            ->assertSee('aria-describedby="title-error"', false);

        $this->assertDatabaseCount('tasks', 0);
    }

    #[DataProvider('submittedTaskTitles')]
    public function test_task_form_keeps_the_entered_details_and_errors_when_no_active_workers_remain(string $title, string $expectedTitleFeedback): void
    {
        $worker = Worker::factory()->inactive()->create();

        $this->actingAs(User::factory()->create())
            ->from('/tasks/create')->post('/tasks', [
                'worker_id' => $worker->id,
                'title' => $title,
                'description' => 'Keep the green tomatoes on the plants.',
                'assigned_date' => '2026-11-06',
                'due_date' => '2026-11-08',
                'status' => 'pending',
            ])
            ->assertRedirect('/tasks/create')
            ->assertSessionHasErrors(['worker_id' => 'Choose an active worker for a new task.']);

        $this->withCookie(config('session.cookie'), session()->getId())->get('/tasks/create')->assertOk()
            ->assertSee('No active workers available')
            ->assertSee('Choose an active worker for a new task.')
            ->assertSee($expectedTitleFeedback)
            ->assertSee('Keep the green tomatoes on the plants.')
            ->assertSee('value="2026-11-06"', false)
            ->assertSee('value="2026-11-08"', false);

        $this->assertDatabaseCount('tasks', 0);
    }

    public static function submittedTaskTitles(): array
    {
        return [
            'entered title' => ['Harvest the north field', 'Harvest the north field'],
            'blank title' => ['', 'The title field is required.'],
        ];
    }

    public function test_task_form_requires_a_new_worker_choice_after_an_inactive_worker_is_rejected(): void
    {
        $availableWorker = Worker::factory()->create();
        $inactiveWorker = Worker::factory()->inactive()->create();

        $this->actingAs(User::factory()->create())
            ->from(route('tasks.create'))->post(route('tasks.store'), [
                'worker_id' => $inactiveWorker->id,
                'title' => 'Harvest the north field',
                'description' => 'Leave the green tomatoes on the plants.',
                'assigned_date' => '2026-11-06',
                'due_date' => '2026-11-08',
                'status' => 'in_progress',
            ])->assertRedirect(route('tasks.create'))
            ->assertSessionHasErrors(['worker_id' => 'Choose an active worker for a new task.']);

        $this->withCookie(config('session.cookie'), session()->getId())->get(route('tasks.create'))->assertOk()
            ->assertSee('value="" disabled selected', false)
            ->assertDontSee('value="'.$availableWorker->id.'" selected', false)
            ->assertSee('Choose an active worker for a new task.')
            ->assertSee('Harvest the north field')
            ->assertSee('Leave the green tomatoes on the plants.')
            ->assertSee('value="2026-11-06"', false)
            ->assertSee('value="2026-11-08"', false)
            ->assertSee('value="in_progress" selected', false);

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_task_form_requires_a_new_worker_choice_after_a_deleted_worker_is_rejected(): void
    {
        $availableWorker = Worker::factory()->create();
        $deletedWorker = Worker::factory()->create();
        $deletedWorker->delete();

        $this->actingAs(User::factory()->create())
            ->from(route('tasks.create'))->post(route('tasks.store'), [
                'worker_id' => $deletedWorker->id,
                'title' => 'Repair the north fence',
                'assigned_date' => '2026-11-06',
                'due_date' => '2026-11-08',
                'status' => 'pending',
            ])->assertRedirect(route('tasks.create'))
            ->assertSessionHasErrors(['worker_id' => 'Choose an active worker for a new task.']);

        $this->withCookie(config('session.cookie'), session()->getId())->get(route('tasks.create'))->assertOk()
            ->assertSee('value="" disabled selected', false)
            ->assertDontSee('value="'.$availableWorker->id.'" selected', false)
            ->assertSee('Choose an active worker for a new task.')
            ->assertSee('Repair the north fence');

        $this->assertDatabaseCount('tasks', 0);
    }

    #[DataProvider('invalidTaskWorkerSelections')]
    public function test_task_form_requires_a_new_worker_choice_after_an_invalid_selection(string $workerId, string $expectedMessage): void
    {
        $availableWorker = Worker::factory()->create();

        $this->actingAs(User::factory()->create())
            ->from(route('tasks.create'))->post(route('tasks.store'), [
                'worker_id' => $workerId,
                'title' => 'Inspect the irrigation lines',
                'assigned_date' => '2026-11-06',
                'due_date' => '2026-11-08',
                'status' => 'pending',
            ])->assertRedirect(route('tasks.create'))
            ->assertSessionHasErrors(['worker_id' => $expectedMessage]);

        $this->withCookie(config('session.cookie'), session()->getId())->get(route('tasks.create'))->assertOk()
            ->assertSee('value="" disabled selected', false)
            ->assertDontSee('value="'.$availableWorker->id.'" selected', false)
            ->assertSee($expectedMessage)
            ->assertSee('Inspect the irrigation lines');

        $this->assertDatabaseCount('tasks', 0);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidTaskWorkerSelections(): array
    {
        return [
            'unknown worker' => ['999999', 'Choose an active worker for a new task.'],
            'partly numeric worker' => ['1invalid', 'The worker id field must be an integer.'],
            'decimal worker' => ['1.0', 'The worker id field must be an integer.'],
        ];
    }

    #[DataProvider('nonIntegerOldWorkerSelections')]
    public function test_task_form_does_not_convert_non_integer_old_input_into_a_worker_selection(mixed $workerId): void
    {
        $availableWorker = Worker::factory()->create();

        $this->actingAs(User::factory()->create())
            ->withSession(['_old_input' => ['worker_id' => $workerId]])
            ->get(route('tasks.create'))->assertOk()
            ->assertSee('value="" disabled selected', false)
            ->assertDontSee('value="'.$availableWorker->id.'" selected', false);
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function nonIntegerOldWorkerSelections(): array
    {
        return [
            'boolean worker' => [true],
            'float worker' => [1.0],
        ];
    }

    public function test_edit_task_form_requires_a_new_choice_after_a_reassignment_worker_is_deleted(): void
    {
        $originalWorker = Worker::factory()->create();
        $task = Task::factory()->for($originalWorker)->create(['title' => 'Original assignment']);
        $deletedWorker = Worker::factory()->create();
        $deletedWorker->delete();

        $this->actingAs(User::factory()->create())
            ->from(route('tasks.edit', $task))->put(route('tasks.update', $task), [
                'worker_id' => $deletedWorker->id,
                'title' => 'Inspect the south field',
                'assigned_date' => '2026-11-06',
                'due_date' => '2026-11-08',
                'status' => 'pending',
            ])->assertRedirect(route('tasks.edit', $task))
            ->assertSessionHasErrors('worker_id');

        $this->withCookie(config('session.cookie'), session()->getId())->get(route('tasks.edit', $task))->assertOk()
            ->assertSee('value="" disabled selected', false)
            ->assertDontSee('value="'.$originalWorker->id.'" selected', false)
            ->assertSee('The selected worker id is invalid.')
            ->assertSee('Inspect the south field');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'worker_id' => $originalWorker->id,
            'title' => 'Original assignment',
        ]);
    }

    public function test_edit_task_form_keeps_a_valid_inactive_worker_selected_after_a_validation_error(): void
    {
        $inactiveWorker = Worker::factory()->inactive()->create();
        $task = Task::factory()->for($inactiveWorker)->create();

        $this->actingAs(User::factory()->create())
            ->from(route('tasks.edit', $task))->put(route('tasks.update', $task), [
                'worker_id' => $inactiveWorker->id,
                'title' => '',
                'assigned_date' => '2026-11-06',
                'due_date' => '2026-11-08',
                'status' => 'pending',
            ])->assertRedirect(route('tasks.edit', $task))
            ->assertSessionHasErrors(['title' => 'The title field is required.']);

        $this->withCookie(config('session.cookie'), session()->getId())->get(route('tasks.edit', $task))->assertOk()
            ->assertSee('value="'.$inactiveWorker->id.'" selected', false)
            ->assertDontSee('value="" disabled selected', false)
            ->assertSee('The title field is required.');
    }

    public function test_edit_forms_handle_malformed_old_input(): void
    {
        $worker = Worker::factory()->create();
        $task = Task::factory()->for($worker)->create();

        $this->actingAs(User::factory()->create())
            ->withSession(['_old_input' => [
                'name' => ['bad'], 'role' => ['bad'], 'phone' => ['bad'], 'email' => ['bad'],
                'title' => ['bad'], 'description' => ['bad'], 'worker_id' => ['bad'],
                'assigned_date' => ['bad'], 'due_date' => ['bad'], 'status' => ['bad'],
            ]]);

        $this->get(route('workers.edit', $worker))->assertOk();
        $this->get(route('tasks.edit', $task))->assertOk();
    }
}
