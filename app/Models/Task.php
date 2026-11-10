<?php

namespace App\Models;

use App\Enums\TaskStatus;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['worker_id', 'title', 'description', 'assigned_date', 'due_date', 'status'])]
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    /**
     * Get the worker assigned to the task.
     *
     * @return BelongsTo<Worker, $this>
     */
    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }

    /**
     * Summarize the farm's assignments consistently across monitoring pages.
     *
     * @return array{totalTasks: int, pendingTasks: int, inProgressTasks: int, completedTasks: int, completionPercentage: int}
     */
    public static function statusSummary(): array
    {
        $statusCounts = static::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalTasks = (int) $statusCounts->sum();
        $completedTasks = (int) $statusCounts->get(TaskStatus::Completed->value, 0);

        return [
            'totalTasks' => $totalTasks,
            'pendingTasks' => (int) $statusCounts->get(TaskStatus::Pending->value, 0),
            'inProgressTasks' => (int) $statusCounts->get(TaskStatus::InProgress->value, 0),
            'completedTasks' => $completedTasks,
            'completionPercentage' => $totalTasks > 0
                ? (int) round(($completedTasks / $totalTasks) * 100)
                : 0,
        ];
    }

    /**
     * Determine whether unfinished work is past its due date.
     *
     * @return Attribute<bool, never>
     */
    protected function isOverdue(): Attribute
    {
        return Attribute::make(
            get: fn (): bool => $this->status !== TaskStatus::Completed && $this->due_date->lt(today()),
        );
    }

    /**
     * Search tasks by title, description, or assigned worker.
     */
    #[Scope]
    protected function search(Builder $query, ?string $search): Builder
    {
        $search = trim((string) $search);

        if ($search === '') {
            return $query;
        }

        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

        return $query->where(function (Builder $query) use ($pattern): void {
            $query->whereRaw("LOWER(title) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                ->orWhereRaw("LOWER(description) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                ->orWhereHas('worker', function (Builder $query) use ($pattern): void {
                    $query->whereRaw("LOWER(name) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                        ->orWhereRaw("LOWER(role) LIKE LOWER(?) ESCAPE '!'", [$pattern]);
                });
        });
    }

    /**
     * Filter tasks by a valid status value.
     */
    #[Scope]
    protected function withStatus(Builder $query, ?string $status): Builder
    {
        if ($status === null || TaskStatus::tryFrom($status) === null) {
            return $query;
        }

        return $query->where('status', $status);
    }

    /**
     * Filter tasks by their due date window.
     */
    #[Scope]
    protected function dueFilter(Builder $query, ?string $due): Builder
    {
        return match ($due) {
            'overdue' => $query->overdue(),
            'today' => $query->whereDate('due_date', today()),
            'this_week' => $query->whereBetween('due_date', [
                today()->startOfWeek(),
                today()->endOfWeek(),
            ]),
            'this_month' => $query->whereBetween('due_date', [
                today()->startOfMonth(),
                today()->endOfMonth(),
            ]),
            default => $query,
        };
    }

    /**
     * Limit the query to tasks that are not completed.
     */
    #[Scope]
    protected function open(Builder $query): Builder
    {
        return $query->where('status', '!=', TaskStatus::Completed->value);
    }

    /**
     * Limit the query to tasks that are past their due date.
     */
    #[Scope]
    protected function overdue(Builder $query): Builder
    {
        return $query->open()->whereDate('due_date', '<', today());
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'assigned_date' => 'date',
            'due_date' => 'date',
            'status' => TaskStatus::class,
        ];
    }
}
