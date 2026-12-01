<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListTasksRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TaskController extends Controller
{
    public function index(ListTasksRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $tasks = Task::query()
            ->select(['id', 'worker_id', 'title', 'description', 'assigned_date', 'due_date', 'status'])
            ->with('worker:id,name,role,is_active')
            ->search($filters['search'] ?? null)
            ->withStatus($filters['status'] ?? null)
            ->dueFilter($filters['due'] ?? null)
            ->when(isset($filters['worker_id']), fn (Builder $query) => $query
                ->where('worker_id', $filters['worker_id']))
            ->orderByRaw('CASE WHEN status = ? THEN 1 ELSE 0 END', [TaskStatus::Completed->value])
            ->orderBy('due_date')
            ->orderBy('id')
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();
        $summary = Task::statusSummary();

        return TaskResource::collection($tasks)->additional([
            'summary' => [
                'total_tasks' => $summary['totalTasks'],
                'pending_tasks' => $summary['pendingTasks'],
                'in_progress_tasks' => $summary['inProgressTasks'],
                'completed_tasks' => $summary['completedTasks'],
                'completion_percentage' => $summary['completionPercentage'],
            ],
        ]);
    }
}
