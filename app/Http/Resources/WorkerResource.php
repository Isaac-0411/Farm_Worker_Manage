<?php

namespace App\Http\Resources;

use App\Models\Worker;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Worker */
class WorkerResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'role' => $this->role,
            'is_active' => $this->is_active,
            'tasks_count' => $this->whenCounted('tasks'),
            'open_tasks_count' => $this->whenHas('open_tasks_count'),
            'completed_tasks_count' => $this->whenHas('completed_tasks_count'),
        ];
    }
}
