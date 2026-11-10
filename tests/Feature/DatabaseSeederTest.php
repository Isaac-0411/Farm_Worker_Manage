<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_seeding_does_not_create_demo_credentials_or_farm_records(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->artisan('db:seed', ['--force' => true])->assertExitCode(0);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('workers', 0);
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_demo_seeding_is_repeatable_in_development(): void
    {
        $this->app->detectEnvironment(fn (): string => 'local');

        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('workers', 8);
        $this->assertDatabaseCount('tasks', 16);
    }
}
