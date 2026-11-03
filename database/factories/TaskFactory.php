<?php

namespace Database\Factories;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\Worker;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $assignedDate = fake()->dateTimeBetween('-3 weeks', 'now');
        $dueDate = (clone $assignedDate)->modify('+'.fake()->numberBetween(1, 21).' days');

        return [
            'worker_id' => Worker::factory(),
            'title' => fake()->randomElement([
                'Prepare seedbeds',
                'Irrigate field B',
                'Harvest tomatoes',
                'Inspect drip lines',
                'Sort and pack produce',
                'Collect soil samples',
                'Repair the north fence',
                'Feed the dairy herd',
                'Weed the onion beds',
                'Deliver to the market',
            ]),
            'description' => fake()->optional()->sentence(12),
            'assigned_date' => $assignedDate->format('Y-m-d'),
            'due_date' => $dueDate->format('Y-m-d'),
            'status' => fake()->randomElement([
                TaskStatus::Pending,
                TaskStatus::Pending,
                TaskStatus::InProgress,
                TaskStatus::InProgress,
                TaskStatus::Completed,
            ]),
        ];
    }

    /**
     * Indicate that the task is completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => TaskStatus::Completed,
        ]);
    }

    /**
     * Indicate that the task is overdue.
     */
    public function overdue(): static
    {
        return $this->state(fn (array $attributes): array => [
            'assigned_date' => now()->subWeeks(2)->toDateString(),
            'due_date' => now()->subDays(3)->toDateString(),
            'status' => TaskStatus::Pending,
        ]);
    }
}
