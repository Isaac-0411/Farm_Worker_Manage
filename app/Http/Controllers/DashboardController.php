<?php

namespace App\Http\Controllers;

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
            ...Task::statusSummary(),
            'overdueTasks' => Task::query()->overdue()->count(),
            'focusTasks' => $focusTasks,
            'activeWorkers' => $activeWorkers,
            'activeWorkerCount' => Worker::query()->active()->count(),
            'totalWorkerCount' => Worker::query()->count(),
        ]);
    }
}
