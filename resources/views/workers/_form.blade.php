@php
    $worker = $worker ?? null;
    $formInput = array_map(fn (mixed $value): mixed => is_scalar($value) ? $value : null, session()->getOldInput());
    $isActive = (bool) data_get($formInput, 'is_active', $worker?->is_active ?? true);
@endphp

<div>
    <label for="name" class="field-label">Full name <span class="text-clay-500">*</span></label>
    <input
        id="name"
        name="name"
        type="text"
        value="{{ data_get($formInput, 'name', $worker?->name) }}"
        maxlength="255"
        @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
        required
        autofocus
        autocomplete="name"
        placeholder="e.g. Grace Achieng"
        @class([
            'field-input',
            'border-clay-300 focus:border-clay-500 focus:ring-clay-500/10' => $errors->has('name'),
        ])
    >
    <x-input-error field="name" :messages="$errors->get('name')" />
</div>

<div>
    <label for="role" class="field-label">Role <span class="text-clay-500">*</span></label>
    <input
        id="role"
        name="role"
        type="text"
        list="worker-roles"
        value="{{ data_get($formInput, 'role', $worker?->role) }}"
        maxlength="100"
        @error('role') aria-invalid="true" aria-describedby="role-error" @enderror
        required
        autocomplete="organization-title"
        placeholder="Choose or type a role"
        @class([
            'field-input',
            'border-clay-300 focus:border-clay-500 focus:ring-clay-500/10' => $errors->has('role'),
        ])
    >
    <datalist id="worker-roles">
        @foreach ($roles as $role)
            <option value="{{ $role }}"></option>
        @endforeach
    </datalist>
    <p class="mt-2 text-xs text-muted">Pick a common role or enter a custom one for your farm.</p>
    <x-input-error field="role" :messages="$errors->get('role')" />
</div>

<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label for="phone" class="field-label">Phone number <span class="text-clay-500">*</span></label>
        <input
            id="phone"
            name="phone"
            type="tel"
            value="{{ data_get($formInput, 'phone', $worker?->phone) }}"
            maxlength="30"
            @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror
            required
            autocomplete="tel"
            placeholder="+254 712 345 678"
            @class([
                'field-input',
                'border-clay-300 focus:border-clay-500 focus:ring-clay-500/10' => $errors->has('phone'),
            ])
        >
        <x-input-error field="phone" :messages="$errors->get('phone')" />
    </div>

    <div>
        <label for="email" class="field-label">Email address</label>
        <input
            id="email"
            name="email"
            type="email"
            value="{{ data_get($formInput, 'email', $worker?->email) }}"
            maxlength="255"
            @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
            autocomplete="email"
            placeholder="worker@gmail.com"
            @class([
                'field-input',
                'border-clay-300 focus:border-clay-500 focus:ring-clay-500/10' => $errors->has('email'),
            ])
        >
        <p class="mt-2 text-xs text-muted">Optional, but useful for written updates.</p>
        <x-input-error field="email" :messages="$errors->get('email')" />
    </div>
</div>

<div class="rounded-2xl border border-cream-200 bg-cream-50 p-4">
    <label class="flex cursor-pointer items-start gap-3">
        <input type="hidden" name="is_active" value="0">
        <input
            id="is_active"
            name="is_active"
            type="checkbox"
            value="1"
            @error('is_active') aria-invalid="true" aria-describedby="is_active-error" @enderror
            @checked($isActive)
            class="mt-0.5 size-4 rounded border-cream-300 text-forest-700 accent-forest-700 focus:ring-forest-500"
        >
        <span>
            <span class="block text-sm font-semibold text-forest-950">Active worker</span>
            <span class="mt-1 block text-xs leading-5 text-muted">Active workers can be assigned new tasks. Inactive workers remain on record for history.</span>
        </span>
    </label>
    <x-input-error field="is_active" :messages="$errors->get('is_active')" />
</div>
