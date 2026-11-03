<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Task;
use App\Models\Worker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    /**
     * Display a listing of the tasks.
     */
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $status = $request->string('status')->toString();
        $status = TaskStatus::tryFrom($status) !== null ? $status : 'all';
        $due = $request->string('due')->toString();
        $due = in_array($due, ['overdue', 'today', 'this_week', 'this_month'], true) ? $due : 'all';
        $workerId = $request->integer('worker_id');

        $tasks = Task::query()
            ->with('worker')
            ->search($search)
            ->withStatus($status)
            ->when($workerId > 0, fn ($query) => $query->where('worker_id', $workerId))
            ->dueFilter($due)
            ->orderByRaw('CASE WHEN status = ? THEN 1 ELSE 0 END', [TaskStatus::Completed->value])
            ->orderBy('due_date')
            ->paginate(8)
            ->withQueryString();

        $statusCounts = Task::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('tasks.index', [
            'tasks' => $tasks,
            'workers' => Worker::query()
                ->orderByDesc('is_active')
                ->orderBy('name')
                ->get(['id', 'name', 'role', 'is_active']),
            'statuses' => TaskStatus::cases(),
            'search' => $search,
            'status' => $status,
            'due' => $due,
            'workerId' => $workerId,
            'pendingTasks' => (int) $statusCounts->get(TaskStatus::Pending->value, 0),
            'inProgressTasks' => (int) $statusCounts->get(TaskStatus::InProgress->value, 0),
            'completedTasks' => (int) $statusCounts->get(TaskStatus::Completed->value, 0),
            'totalTasks' => (int) $statusCounts->sum(),
        ]);
    }

    /**
     * Show the form for creating a new task.
     */
    public function create(Request $request): View
    {
        $workers = Worker::query()->active()->orderBy('name')->get();
        $selectedWorkerId = $request->integer('worker_id');
        $selectedWorkerId = $workers->contains('id', $selectedWorkerId) ? $selectedWorkerId : null;

        return view('tasks.create', [
            'workers' => $workers,
            'statuses' => TaskStatus::cases(),
            'selectedWorkerId' => $selectedWorkerId,
        ]);
    }

    /**
     * Store a newly created task.
     */
    public function store(StoreTaskRequest $request): RedirectResponse
    {
        $task = Task::query()->create($request->validated());

        return redirect()->route('tasks.show', $task)
            ->with('success', "“{$task->title}” has been assigned.");
    }

    /**
     * Display the specified task.
     */
    public function show(Task $task): View
    {
        $task->load('worker');

        return view('tasks.show', [
            'task' => $task,
            'statuses' => TaskStatus::cases(),
        ]);
    }

    /**
     * Show the form for editing the specified task.
     */
    public function edit(Task $task): View
    {
        $task->load('worker');

        return view('tasks.edit', [
            'task' => $task,
            'workers' => Worker::query()
                ->orderByDesc('is_active')
                ->orderBy('name')
                ->get(),
            'statuses' => TaskStatus::cases(),
        ]);
    }

    /**
     * Update the specified task.
     */
    public function update(UpdateTaskRequest $request, Task $task): RedirectResponse
    {
        $task->update($request->validated());

        return redirect()->route('tasks.show', $task)
            ->with('success', "“{$task->title}” has been updated.");
    }

    /**
     * Remove the specified task.
     */
    public function destroy(Task $task): RedirectResponse
    {
        $title = $task->title;
        $task->delete();

        return redirect()->route('tasks.index')
            ->with('success', "“{$title}” has been removed.");
    }
}
