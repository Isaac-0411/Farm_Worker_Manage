@php
    $task = $task ?? null;
    $formInput = array_map(fn (mixed $value): mixed => is_scalar($value) ? $value : null, session()->getOldInput());
    $selectedWorkerId = data_get($formInput, 'worker_id', $task?->worker_id ?? $selectedWorkerId ?? null);
    $selectedWorkerId = is_int($selectedWorkerId) || is_string($selectedWorkerId)
        ? filter_var($selectedWorkerId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
        : false;
    $selectedWorkerId = $selectedWorkerId !== false && $workers->contains('id', $selectedWorkerId)
        ? $selectedWorkerId
        : null;
    $selectedStatus = data_get($formInput, 'status', $task?->status?->value ?? \App\Enums\TaskStatus::Pending->value);
    $assignedDate = data_get($formInput, 'assigned_date', $task?->assigned_date?->toDateString() ?? today()->toDateString());
    $dueDate = data_get($formInput, 'due_date', $task?->due_date?->toDateString() ?? today()->addDays(7)->toDateString());
@endphp

<div>
    <label for="title" class="field-label">Task title <span class="text-clay-500">*</span></label>
    <input
        id="title"
        name="title"
        type="text"
        value="{{ data_get($formInput, 'title', $task?->title) }}"
        maxlength="255"
        @error('title') aria-invalid="true" aria-describedby="title-error" @enderror
        required
        autofocus
        placeholder="e.g. Harvest tomatoes in greenhouse 2"
        @class([
            'field-input',
            'border-clay-300 focus:border-clay-500 focus:ring-clay-500/10' => $errors->has('title'),
        ])
    >
    <x-input-error field="title" :messages="$errors->get('title')" />
</div>

<div>
    <label for="worker_id" class="field-label">Assign to <span class="text-clay-500">*</span></label>
    <select
        id="worker_id"
        name="worker_id"
        @error('worker_id') aria-invalid="true" aria-describedby="worker_id-error" @enderror
        required
        @class([
            'field-select',
            'border-clay-300 focus:border-clay-500 focus:ring-clay-500/10' => $errors->has('worker_id'),
        ])
    >
        <option value="" disabled @selected($selectedWorkerId === null)>Choose a worker…</option>
        @foreach ($workers as $worker)
            <option value="{{ $worker->id }}" @selected($selectedWorkerId === $worker->id)>
                {{ $worker->name }} · {{ $worker->role }}{{ $worker->is_active ? '' : ' (Inactive)' }}
            </option>
        @endforeach
    </select>
    <p class="mt-2 text-xs text-muted">
        @if ($task)
            Existing tasks can stay with, or be reassigned to, an inactive worker.
        @else
            Only workers with an active record are available for new assignments.
        @endif
    </p>
    <x-input-error field="worker_id" :messages="$errors->get('worker_id')" />
</div>

<div>
    <label for="description" class="field-label">Instructions</label>
    <textarea
        id="description"
        name="description"
        maxlength="2000"
        @error('description') aria-invalid="true" aria-describedby="description-error" @enderror
        rows="5"
        placeholder="Add clear instructions, location details, or what a good finish looks like…"
        @class([
            'field-textarea',
            'border-clay-300 focus:border-clay-500 focus:ring-clay-500/10' => $errors->has('description'),
        ])
    >{{ data_get($formInput, 'description', $task?->description) }}</textarea>
    <div class="mt-2 flex items-center justify-between gap-3">
        <p class="text-xs text-muted">Optional, but helpful for the worker.</p>
        <p class="text-[10px] font-medium uppercase tracking-wide text-muted">Max 2,000 characters</p>
    </div>
    <x-input-error field="description" :messages="$errors->get('description')" />
</div>

<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label for="assigned_date" class="field-label">Assigned date <span class="text-clay-500">*</span></label>
        <input
            id="assigned_date"
            name="assigned_date"
            type="date"
            value="{{ $assignedDate }}"
            @error('assigned_date') aria-invalid="true" aria-describedby="assigned_date-error" @enderror
            required
            @class([
                'field-input',
                'border-clay-300 focus:border-clay-500 focus:ring-clay-500/10' => $errors->has('assigned_date'),
            ])
        >
        <x-input-error field="assigned_date" :messages="$errors->get('assigned_date')" />
    </div>

    <div>
        <label for="due_date" class="field-label">Due date <span class="text-clay-500">*</span></label>
        <input
            id="due_date"
            name="due_date"
            type="date"
            value="{{ $dueDate }}"
            min="{{ $assignedDate }}"
            @error('due_date') aria-invalid="true" aria-describedby="due_date-error" @enderror
            required
            @class([
                'field-input',
                'border-clay-300 focus:border-clay-500 focus:ring-clay-500/10' => $errors->has('due_date'),
            ])
        >
        <p class="mt-2 text-xs text-muted">Must be on or after the assigned date.</p>
        <x-input-error field="due_date" :messages="$errors->get('due_date')" />
    </div>
</div>

<div>
    <label for="status" class="field-label">Status <span class="text-clay-500">*</span></label>
    <select
        id="status"
        name="status"
        @error('status') aria-invalid="true" aria-describedby="status-error" @enderror
        required
        @class([
            'field-select',
            'border-clay-300 focus:border-clay-500 focus:ring-clay-500/10' => $errors->has('status'),
        ])
    >
        @foreach ($statuses as $status)
            <option value="{{ $status->value }}" @selected($selectedStatus === $status->value)>{{ $status->label() }}</option>
        @endforeach
    </select>
    <x-input-error field="status" :messages="$errors->get('status')" />
</div>
