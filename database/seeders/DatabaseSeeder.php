<?php

namespace Database\Seeders;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        User::query()->firstOrCreate(
            ['email' => 'fieldwork.manager@gmail.com'],
            [
                'name' => 'Amina Wanjiku',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        if (Worker::query()->exists()) {
            return;
        }

        $workers = collect([
            [
                'name' => 'Daniel Mwangi',
                'role' => 'Field Supervisor',
                'email' => 'daniel.mwangi@gmail.com',
                'phone' => '+254 712 345 678',
                'is_active' => true,
            ],
            [
                'name' => 'Grace Achieng',
                'role' => 'Harvester',
                'email' => 'grace.achieng@gmail.com',
                'phone' => '+254 723 456 789',
                'is_active' => true,
            ],
            [
                'name' => 'Peter Otieno',
                'role' => 'Irrigation Technician',
                'email' => 'peter.otieno@gmail.com',
                'phone' => '+254 734 567 890',
                'is_active' => true,
            ],
            [
                'name' => 'Mercy Wambui',
                'role' => 'Livestock Attendant',
                'email' => 'mercy.wambui@gmail.com',
                'phone' => '+254 745 678 901',
                'is_active' => true,
            ],
            [
                'name' => 'Samuel Kiptoo',
                'role' => 'General Laborer',
                'email' => 'samuel.kiptoo@gmail.com',
                'phone' => '+254 756 789 012',
                'is_active' => true,
            ],
            [
                'name' => 'Esther Njeri',
                'role' => 'Agronomist',
                'email' => 'esther.njeri@gmail.com',
                'phone' => '+254 767 890 123',
                'is_active' => true,
            ],
            [
                'name' => 'Brian Omondi',
                'role' => 'Driver',
                'email' => 'brian.omondi@gmail.com',
                'phone' => '+254 778 901 234',
                'is_active' => true,
            ],
            [
                'name' => 'Faith Muthoni',
                'role' => 'Harvester',
                'email' => 'faith.muthoni@gmail.com',
                'phone' => '+254 789 012 345',
                'is_active' => false,
            ],
        ])->map(fn (array $worker): Worker => Worker::query()->create($worker));

        $tasks = [
            [
                'worker' => 0,
                'title' => 'Repair the north fence',
                'description' => 'Replace the broken posts along the north boundary before the herd is moved to the new paddock.',
                'assigned' => -3,
                'due' => 2,
                'status' => TaskStatus::Pending,
            ],
            [
                'worker' => 2,
                'title' => 'Irrigate field B',
                'description' => 'Run the drip system through the tomato rows and check for blocked emitters.',
                'assigned' => -1,
                'due' => 0,
                'status' => TaskStatus::InProgress,
            ],
            [
                'worker' => 1,
                'title' => 'Harvest tomatoes – greenhouse 2',
                'description' => 'Pick the ripe truss tomatoes and grade them for the Wednesday market.',
                'assigned' => 0,
                'due' => 1,
                'status' => TaskStatus::Pending,
            ],
            [
                'worker' => 5,
                'title' => 'Soil sampling for block C',
                'description' => 'Collect twelve core samples and send them to the lab for nutrient analysis.',
                'assigned' => -7,
                'due' => -1,
                'status' => TaskStatus::Completed,
            ],
            [
                'worker' => 3,
                'title' => 'Feed the dairy herd',
                'description' => 'Morning and evening feed rounds, with a fresh mineral mix in the troughs.',
                'assigned' => 0,
                'due' => 0,
                'status' => TaskStatus::Pending,
            ],
            [
                'worker' => 6,
                'title' => 'Deliver kale to market',
                'description' => 'Load the crates and deliver to the cooperative market before 9:00 AM.',
                'assigned' => -2,
                'due' => -1,
                'status' => TaskStatus::InProgress,
            ],
            [
                'worker' => 4,
                'title' => 'Weed the onion beds',
                'description' => 'Clear the onion beds in the lower field and leave the weeds in the compost bay.',
                'assigned' => -5,
                'due' => -2,
                'status' => TaskStatus::Pending,
            ],
            [
                'worker' => 2,
                'title' => 'Check drip lines in field A',
                'description' => 'Flush the main line and repair the two leaking joints near the windbreak.',
                'assigned' => -6,
                'due' => -3,
                'status' => TaskStatus::Completed,
            ],
            [
                'worker' => 1,
                'title' => 'Pack avocados for export',
                'description' => 'Sort, clean, and pack the Hass avocados into export trays.',
                'assigned' => 0,
                'due' => 3,
                'status' => TaskStatus::InProgress,
            ],
            [
                'worker' => 4,
                'title' => 'Repair the tractor tyre',
                'description' => 'Take the rear tyre to the workshop and have the puncture repaired.',
                'assigned' => 0,
                'due' => 4,
                'status' => TaskStatus::Pending,
            ],
            [
                'worker' => 5,
                'title' => 'Inspect the young maize',
                'description' => 'Check for fall armyworm damage and record the affected rows.',
                'assigned' => -4,
                'due' => -2,
                'status' => TaskStatus::Completed,
            ],
            [
                'worker' => 3,
                'title' => 'Clean the chicken coop',
                'description' => 'Refresh the bedding and check the water lines.',
                'assigned' => 0,
                'due' => 2,
                'status' => TaskStatus::Pending,
            ],
            [
                'worker' => 0,
                'title' => 'Prepare seedling trays',
                'description' => 'Fill trays with the new compost mix for the next spinach cycle.',
                'assigned' => -3,
                'due' => -1,
                'status' => TaskStatus::Completed,
            ],
            [
                'worker' => 2,
                'title' => 'Move irrigation pipes to field D',
                'description' => 'Relocate the portable pipes and test the pressure before Friday.',
                'assigned' => 0,
                'due' => 5,
                'status' => TaskStatus::Pending,
            ],
            [
                'worker' => 1,
                'title' => 'Record harvest weights',
                'description' => 'Weigh each crate and update the harvest sheet in the office.',
                'assigned' => 0,
                'due' => 0,
                'status' => TaskStatus::Completed,
            ],
            [
                'worker' => 6,
                'title' => 'Service the delivery truck',
                'description' => 'Book the routine service and arrange a loan vehicle for market day.',
                'assigned' => 0,
                'due' => 7,
                'status' => TaskStatus::Pending,
            ],
        ];

        foreach ($tasks as $task) {
            Task::query()->create([
                'worker_id' => $workers[$task['worker']]->id,
                'title' => $task['title'],
                'description' => $task['description'],
                'assigned_date' => now()->addDays($task['assigned'])->toDateString(),
                'due_date' => now()->addDays($task['due'])->toDateString(),
                'status' => $task['status'],
            ]);
        }
    }
}
