<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
