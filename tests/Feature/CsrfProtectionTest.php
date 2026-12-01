<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CsrfProtectionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Enable request-forgery checks instead of Laravel's testing bypass.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance('env', 'local');
    }

    #[DataProvider('protectedWriteRequests')]
    public function test_cross_site_writes_without_a_valid_csrf_token_return_419_and_preserve_records(
        string $method,
        string $routeName,
        ?string $record,
        ?string $submittedToken,
    ): void {
        $user = User::factory()->create();
        $worker = Worker::factory()->create();
        $task = Task::factory()->for($worker)->create(['status' => TaskStatus::Pending]);
        $originalUser = $user->getAttributes();
        $originalWorker = $worker->getAttributes();
        $originalTask = $task->getAttributes();
        $parameters = match ($record) {
            'worker' => $worker,
            'task' => $task,
            default => [],
        };
        $tokenInput = $submittedToken === null ? [] : ['_token' => $submittedToken];

        $this->actingAs($user)
            ->withSession(['_token' => 'session-csrf-token'])
            ->withHeader('Sec-Fetch-Site', 'cross-site')
            ->call($method, route($routeName, $parameters), [
                ...$tokenInput,
                'name' => 'Forged worker',
                'role' => 'Harvester',
                'email' => 'forged@example.test',
                'phone' => '+66 81 234 5678',
                'is_active' => true,
                'worker_id' => $worker->id,
                'title' => 'Forged task',
                'assigned_date' => '2026-11-24',
                'due_date' => '2026-11-25',
                'status' => TaskStatus::Completed->value,
                'current_password' => 'password',
                'password' => 'changed-password',
                'password_confirmation' => 'changed-password',
                'delete_password' => 'password',
            ])
            ->assertStatus(419);

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('workers', 1);
        $this->assertDatabaseCount('tasks', 1);
        $this->assertDatabaseHas('users', $originalUser);
        $this->assertDatabaseHas('workers', $originalWorker);
        $this->assertDatabaseHas('tasks', $originalTask);
    }

    /**
     * @return array<string, array{string, string, ?string, ?string}>
     */
    public static function protectedWriteRequests(): array
    {
        $routes = [
            'worker creation' => ['POST', 'workers.store', null],
            'worker update' => ['PUT', 'workers.update', 'worker'],
            'worker deletion' => ['DELETE', 'workers.destroy', 'worker'],
            'task creation' => ['POST', 'tasks.store', null],
            'task update' => ['PUT', 'tasks.update', 'task'],
            'task deletion' => ['DELETE', 'tasks.destroy', 'task'],
            'task status update' => ['PATCH', 'tasks.status.update', 'task'],
            'account name update' => ['PATCH', 'account.update', null],
            'account password update' => ['PUT', 'account.password.update', null],
            'account deletion' => ['DELETE', 'account.destroy', null],
            'logout' => ['POST', 'logout', null],
        ];
        $requests = [];

        foreach ($routes as $description => [$method, $routeName, $record]) {
            foreach (['missing' => null, 'invalid' => 'invalid-csrf-token'] as $tokenDescription => $token) {
                $requests["{$description} with {$tokenDescription} token"] = [$method, $routeName, $record, $token];
            }
        }

        return $requests;
    }

    #[DataProvider('guestWriteRequests')]
    public function test_cross_site_authentication_without_a_valid_csrf_token_returns_419(
        string $path,
        string $email,
        ?string $submittedToken,
    ): void {
        $user = User::factory()->create(['email' => 'existing@example.test']);
        $originalUser = $user->getAttributes();
        $tokenInput = $submittedToken === null ? [] : ['_token' => $submittedToken];

        $this->withSession(['_token' => 'session-csrf-token'])
            ->withHeader('Sec-Fetch-Site', 'cross-site')
            ->post($path, [
                ...$tokenInput,
                'name' => 'Forged account',
                'email' => $email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertStatus(419);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', $originalUser);
    }

    /**
     * @return array<string, array{string, string, ?string}>
     */
    public static function guestWriteRequests(): array
    {
        return [
            'login without a token' => ['/login', 'existing@example.test', null],
            'login with an invalid token' => ['/login', 'existing@example.test', 'invalid-csrf-token'],
            'registration without a token' => ['/register', 'new@example.test', null],
            'registration with an invalid token' => ['/register', 'new@example.test', 'invalid-csrf-token'],
        ];
    }

    public function test_a_valid_session_csrf_token_allows_worker_creation(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->withSession(['_token' => 'session-csrf-token'])
            ->post(route('workers.store'), [
                '_token' => 'session-csrf-token',
                'name' => 'Grace Achieng',
                'role' => 'Harvester',
                'email' => 'grace@example.test',
                'phone' => '+66 81 234 5678',
                'is_active' => true,
            ]);

        $worker = Worker::query()->sole();
        $response->assertRedirect(route('workers.show', $worker))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('workers', [
            'id' => $worker->id,
            'name' => 'Grace Achieng',
            'role' => 'Harvester',
            'email' => 'grace@example.test',
            'phone' => '+66 81 234 5678',
            'is_active' => true,
        ]);
    }

    public function test_a_valid_csrf_token_allows_task_status_updates(): void
    {
        $task = Task::factory()->create(['status' => TaskStatus::Pending]);

        $this->actingAs(User::factory()->create())
            ->withSession(['_token' => 'session-csrf-token'])
            ->from(route('tasks.show', $task))
            ->patch(route('tasks.status.update', $task), [
                '_token' => 'session-csrf-token',
                'status' => TaskStatus::Completed->value,
            ])
            ->assertRedirect(route('tasks.show', $task))
            ->assertSessionHasNoErrors();

        $this->assertSame(TaskStatus::Completed, $task->fresh()->status);
    }

    public function test_login_regenerates_the_csrf_token(): void
    {
        $user = User::factory()->create();

        $this->withSession(['_token' => 'session-csrf-token'])
            ->post('/login', [
                '_token' => 'session-csrf-token',
                'email' => $user->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('_token', fn (mixed $token): bool => is_string($token) && $token !== '' && $token !== 'session-csrf-token');

        $this->assertAuthenticatedAs($user);
    }

    public function test_logout_regenerates_the_csrf_token(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['_token' => 'session-csrf-token'])
            ->post(route('logout'), ['_token' => 'session-csrf-token'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('_token', fn (mixed $token): bool => is_string($token) && $token !== '' && $token !== 'session-csrf-token');

        $this->assertGuest();
        $this->assertModelExists($user);
    }
}
