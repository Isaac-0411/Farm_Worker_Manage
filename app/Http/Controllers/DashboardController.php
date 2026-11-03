<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\Worker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the farm overview.
     */
    public function __invoke(): View
    {
        $statusCounts = Task::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalTasks = (int) $statusCounts->sum();
        $pendingTasks = (int) $statusCounts->get(TaskStatus::Pending->value, 0);
        $inProgressTasks = (int) $statusCounts->get(TaskStatus::InProgress->value, 0);
        $completedTasks = (int) $statusCounts->get(TaskStatus::Completed->value, 0);
        $completionPercentage = $totalTasks > 0
            ? (int) round(($completedTasks / $totalTasks) * 100)
            : 0;

        $focusTasks = Task::query()
            ->with('worker')
            ->open()
            ->whereDate('due_date', '<=', today()->addDays(7))
            ->orderBy('due_date')
            ->limit(5)
            ->get();

        $activeWorkers = Worker::query()
            ->active()
            ->withCount([
                'tasks as open_tasks_count' => fn (Builder $query) => $query->open(),
            ])
            ->orderBy('name')
            ->limit(5)
            ->get();

        return view('dashboard', [
            'totalTasks' => $totalTasks,
            'pendingTasks' => $pendingTasks,
            'inProgressTasks' => $inProgressTasks,
            'completedTasks' => $completedTasks,
            'overdueTasks' => Task::query()->overdue()->count(),
            'completionPercentage' => $completionPercentage,
            'focusTasks' => $focusTasks,
            'activeWorkers' => $activeWorkers,
            'activeWorkerCount' => Worker::query()->active()->count(),
            'totalWorkerCount' => Worker::query()->count(),
        ]);
    }
}
