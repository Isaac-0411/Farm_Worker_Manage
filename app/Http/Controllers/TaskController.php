<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Task;
use App\Models\Worker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TaskController extends Controller
{
    /**
     * Display a listing of the tasks.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $search = $request->query('search');
        $search = is_string($search) ? trim($search) : '';
        $status = $request->query('status');
        $status = is_string($status) && TaskStatus::tryFrom($status) !== null ? $status : 'all';
        $due = $request->query('due');
        $due = in_array($due, ['overdue', 'today', 'this_week', 'this_month'], true) ? $due : 'all';
        $workerId = filter_var($request->query('worker_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
        $page = filter_var($request->query('page'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => intdiv(PHP_INT_MAX, 8)],
        ]) ?: 1;

        $workers = Worker::query()
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'is_active']);
        $workerId = $workers->contains('id', $workerId) ? $workerId : 0;

        $tasks = Task::query()
            ->with('worker')
            ->search($search)
            ->withStatus($status)
            ->when($workerId > 0, fn ($query) => $query->where('worker_id', $workerId))
            ->dueFilter($due)
            ->orderByRaw('CASE WHEN status = ? THEN 1 ELSE 0 END', [TaskStatus::Completed->value])
            ->orderBy('due_date')
            ->orderBy('id')
            ->paginate(8, page: $page)
            ->withQueryString();

        if ($tasks->currentPage() > $tasks->lastPage()) {
            return redirect($tasks->url($tasks->lastPage()));
        }

        return view('tasks.index', [
            ...Task::statusSummary(),
            'tasks' => $tasks,
            'workers' => $workers,
            'statuses' => TaskStatus::cases(),
            'search' => $search,
            'status' => $status,
            'due' => $due,
            'workerId' => $workerId,
        ]);
    }

    /**
     * Show the form for creating a new task.
     */
    public function create(Request $request): View
    {
        $workers = Worker::query()->active()->orderBy('name')->get();
        $selectedWorkerId = filter_var($request->query('worker_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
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
        $attributes = $request->validated();
        $task = DB::transaction(function () use ($attributes): Task {
            $worker = Worker::query()->lockForUpdate()->find($attributes['worker_id']);

            if ($worker === null || ! $worker->is_active) {
                throw ValidationException::withMessages([
                    'worker_id' => 'Choose an active worker for a new task.',
                ]);
            }

            return Task::query()->create($attributes);
        }, attempts: 3);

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
            'daysUntilDue' => (int) today()->diffInDays($task->due_date, false),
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
        $attributes = $request->validated();
        $task = DB::transaction(function () use ($attributes, $task): Task {
            $currentTask = Task::query()->lockForUpdate()->findOrFail($task->getKey());
            $worker = Worker::query()->lockForUpdate()->find($attributes['worker_id']);

            if ($worker === null) {
                throw ValidationException::withMessages([
                    'worker_id' => 'This worker is no longer available. Choose another worker for this task.',
                ]);
            }

            $currentTask->update($attributes);

            return $currentTask;
        }, attempts: 3);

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
