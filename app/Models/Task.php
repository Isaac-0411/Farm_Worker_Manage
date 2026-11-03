<?php

namespace App\Models;

use App\Enums\TaskStatus;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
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
     * Search tasks by title, description, or assigned worker.
     */
    #[Scope]
    protected function search(Builder $query, ?string $search): Builder
    {
        $search = trim((string) $search);

        if ($search === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($search): void {
            $query->whereLike('title', "%{$search}%")
                ->orWhereLike('description', "%{$search}%")
                ->orWhereHas('worker', function (Builder $query) use ($search): void {
                    $query->whereLike('name', "%{$search}%")
                        ->orWhereLike('role', "%{$search}%");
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
            'overdue' => $query->whereDate('due_date', '<', today())
                ->where('status', '!=', TaskStatus::Completed->value),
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
