<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Http\Requests\StoreWorkerRequest;
use App\Http\Requests\UpdateWorkerRequest;
use App\Models\Task;
use App\Models\Worker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WorkerController extends Controller
{
    /**
     * Roles offered in the worker forms.
     *
     * @var array<int, string>
     */
    private const ROLES = [
        'Farm Manager',
        'Field Supervisor',
        'Harvester',
        'Irrigation Technician',
        'Livestock Attendant',
        'Driver',
        'General Laborer',
        'Agronomist',
    ];

    /**
     * Display a listing of the workers.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $search = $request->query('search');
        $search = is_string($search) ? trim($search) : '';
        $status = $request->query('status');
        $status = in_array($status, ['active', 'inactive'], true) ? $status : 'all';
        $page = filter_var($request->query('page'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => intdiv(PHP_INT_MAX, 8)],
        ]) ?: 1;

        $workers = Worker::query()
            ->search($search)
            ->when($status === 'active', fn (Builder $query) => $query->active())
            ->when($status === 'inactive', fn (Builder $query) => $query->inactive())
            ->withCount([
                'tasks',
                'tasks as open_tasks_count' => fn (Builder $query) => $query->open(),
                'tasks as completed_tasks_count' => fn (Builder $query) => $query
                    ->where('status', TaskStatus::Completed->value),
            ])
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(8, page: $page)
            ->withQueryString();

        if ($workers->currentPage() > $workers->lastPage()) {
            return redirect($workers->url($workers->lastPage()));
        }

        $workerCounts = Worker::query()
            ->selectRaw('is_active, COUNT(*) as total')
            ->groupBy('is_active')
            ->pluck('total', 'is_active');

        return view('workers.index', [
            'workers' => $workers,
            'search' => $search,
            'status' => $status,
            'totalWorkers' => (int) $workerCounts->sum(),
            'activeWorkers' => (int) $workerCounts->get(1, 0),
            'inactiveWorkers' => (int) $workerCounts->get(0, 0),
            'openTaskCount' => Task::query()->open()->count(),
        ]);
    }

    /**
     * Show the form for creating a new worker.
     */
    public function create(): View
    {
        return view('workers.create', [
            'roles' => self::ROLES,
        ]);
    }

    /**
     * Store a newly created worker.
     */
    public function store(StoreWorkerRequest $request): RedirectResponse
    {
        $attributes = $request->validated();

        try {
            $worker = DB::transaction(fn (): Worker => Worker::query()->create($attributes), attempts: 3);
        } catch (UniqueConstraintViolationException $exception) {
            $this->handleUniqueConstraintViolation($exception);
        }

        return redirect()->route('workers.show', $worker)
            ->with('success', "{$worker->name} has been added to the field team.");
    }

    /**
     * Display the specified worker.
     */
    public function show(Request $request, Worker $worker): View|RedirectResponse
    {
        $page = filter_var($request->query('page'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => intdiv(PHP_INT_MAX, 6)],
        ]) ?: 1;

        $worker->loadCount([
            'tasks',
            'tasks as open_tasks_count' => fn (Builder $query) => $query->open(),
            'tasks as pending_tasks_count' => fn (Builder $query) => $query
                ->where('status', TaskStatus::Pending->value),
            'tasks as in_progress_tasks_count' => fn (Builder $query) => $query
                ->where('status', TaskStatus::InProgress->value),
            'tasks as completed_tasks_count' => fn (Builder $query) => $query
                ->where('status', TaskStatus::Completed->value),
        ]);

        $tasks = $worker->tasks()
            ->latest('due_date')
            ->orderBy('id')
            ->paginate(6, page: $page)
            ->withQueryString();

        if ($tasks->currentPage() > $tasks->lastPage()) {
            return redirect($tasks->url($tasks->lastPage()));
        }

        return view('workers.show', [
            'worker' => $worker,
            'tasks' => $tasks,
            'completionRate' => $worker->tasks_count > 0
                ? (int) round(($worker->completed_tasks_count / $worker->tasks_count) * 100)
                : 0,
        ]);
    }

    /**
     * Show the form for editing the specified worker.
     */
    public function edit(Worker $worker): View
    {
        $worker->loadCount('tasks');

        return view('workers.edit', [
            'worker' => $worker,
            'roles' => self::ROLES,
        ]);
    }

    /**
     * Update the specified worker.
     */
    public function update(UpdateWorkerRequest $request, Worker $worker): RedirectResponse
    {
        $attributes = $request->validated();

        try {
            $worker = DB::transaction(function () use ($attributes, $worker): Worker {
                $currentWorker = Worker::query()->lockForUpdate()->findOrFail($worker->getKey());
                $currentWorker->update($attributes);

                return $currentWorker;
            }, attempts: 3);
        } catch (UniqueConstraintViolationException $exception) {
            $this->handleUniqueConstraintViolation($exception);
        }

        return redirect()->route('workers.show', $worker)
            ->with('success', "{$worker->name}'s details have been updated.");
    }

    /**
     * Remove the specified worker.
     */
    public function destroy(Worker $worker): RedirectResponse
    {
        if ($worker->tasks()->exists()) {
            return redirect()->route('workers.show', $worker)
                ->with('error', 'This worker still has assigned tasks. Reassign or remove those tasks before deleting the worker.');
        }

        $name = $worker->name;

        try {
            $worker->delete();
        } catch (QueryException $exception) {
            $isForeignKeyViolation = match ($worker->getConnection()->getDriverName()) {
                'sqlite' => str_contains($exception->errorInfo[2] ?? '', 'FOREIGN KEY constraint failed'),
                'mysql', 'mariadb' => ($exception->errorInfo[1] ?? null) === 1451,
                'pgsql' => ($exception->errorInfo[0] ?? null) === '23503',
                'sqlsrv' => ($exception->errorInfo[1] ?? null) === 547,
                default => false,
            };

            if (! $isForeignKeyViolation || ! $worker->tasks()->exists()) {
                throw $exception;
            }

            return redirect()->route('workers.show', $worker)
                ->with('error', 'This worker still has assigned tasks. Reassign or remove those tasks before deleting the worker.');
        }

        return redirect()->route('workers.index')
            ->with('success', "{$name} has been removed from the field team.");
    }

    /**
     * Return an email validation error for the worker's unique email constraint.
     */
    private function handleUniqueConstraintViolation(UniqueConstraintViolationException $exception): never
    {
        if ($exception->columns !== ['email'] && $exception->index !== 'workers_email_unique') {
            throw $exception;
        }

        throw ValidationException::withMessages([
            'email' => __('validation.unique', ['attribute' => 'email']),
        ]);
    }
}
