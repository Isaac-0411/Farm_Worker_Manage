<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListWorkersRequest;
use App\Http\Resources\WorkerResource;
use App\Models\Worker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WorkerController extends Controller
{
    public function index(ListWorkersRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $search = trim($filters['search'] ?? '');
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

        $workers = Worker::query()
            ->select(['id', 'name', 'role', 'is_active'])
            ->when($search !== '', function (Builder $query) use ($pattern): void {
                $query->where(function (Builder $query) use ($pattern): void {
                    $query->whereRaw("LOWER(name) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                        ->orWhereRaw("LOWER(role) LIKE LOWER(?) ESCAPE '!'", [$pattern]);
                });
            })
            ->when(($filters['status'] ?? null) === 'active', fn (Builder $query) => $query->active())
            ->when(($filters['status'] ?? null) === 'inactive', fn (Builder $query) => $query->inactive())
            ->withCount([
                'tasks',
                'tasks as open_tasks_count' => fn (Builder $query) => $query->open(),
                'tasks as completed_tasks_count' => fn (Builder $query) => $query
                    ->where('status', TaskStatus::Completed->value),
            ])
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return WorkerResource::collection($workers);
    }
}
