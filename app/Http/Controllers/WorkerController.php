<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Http\Requests\StoreWorkerRequest;
use App\Http\Requests\UpdateWorkerRequest;
use App\Models\Task;
use App\Models\Worker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $status = $request->string('status')->toString();
        $status = in_array($status, ['active', 'inactive'], true) ? $status : 'all';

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
            ->paginate(8)
            ->withQueryString();

        $totalWorkers = Worker::query()->count();
        $activeWorkers = Worker::query()->active()->count();

        return view('workers.index', [
            'workers' => $workers,
            'search' => $search,
            'status' => $status,
            'totalWorkers' => $totalWorkers,
            'activeWorkers' => $activeWorkers,
            'inactiveWorkers' => $totalWorkers - $activeWorkers,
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
        $worker = Worker::query()->create($request->validated());

        return redirect()->route('workers.show', $worker)
            ->with('success', "{$worker->name} has been added to the field team.");
    }

    /**
     * Display the specified worker.
     */
    public function show(Worker $worker): View
    {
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
            ->paginate(6)
            ->withQueryString();

        return view('workers.show', [
            'worker' => $worker,
            'tasks' => $tasks,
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
        $worker->update($request->validated());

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
        $worker->delete();

        return redirect()->route('workers.index')
            ->with('success', "{$name} has been removed from the field team.");
    }
}
