<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateTaskStatusRequest;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class TaskStatusController extends Controller
{
    /**
     * Update the status of the given task.
     */
    public function __invoke(UpdateTaskStatusRequest $request, Task $task): RedirectResponse
    {
        $attributes = $request->validated();
        $task = DB::transaction(function () use ($attributes, $task): Task {
            $currentTask = Task::query()->lockForUpdate()->findOrFail($task->getKey());
            $currentTask->update($attributes);

            return $currentTask;
        }, attempts: 3);

        return back()->with('success', "{$task->title} is now marked as {$task->status->label()}.");
    }
}
