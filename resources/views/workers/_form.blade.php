@php
    $worker = $worker ?? null;
    $isActive = (bool) old('is_active', $worker?->is_active ?? true);
@endphp

<div>
    <label for="name" class="field-label">Full name <span class="text-clay-500">*</span></label>
    <input
        id="name"
        name="name"
        type="text"
        value="{{ old('name', $worker?->name) }}"
        required
        autofocus
        autocomplete="name"
        placeholder="e.g. Grace Achieng"
        @class([
            'field-input',
            'border-clay-300 focus:border-clay-500 focus:ring-clay-500/10' => $errors->has('name'),
        ])
    >
    <x-input-error :messages="$errors->get('name')" />
</div>

<div>
    <label for="role" class="field-label">Role <span class="text-clay-500">*</span></label>
    <input
        id="role"
        name="role"
        type="text"
        list="worker-roles"
        value="{{ old('role', $worker?->role) }}"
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
    <x-input-error :messages="$errors->get('role')" />
</div>

<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label for="phone" class="field-label">Phone number <span class="text-clay-500">*</span></label>
        <input
            id="phone"
            name="phone"
            type="tel"
            value="{{ old('phone', $worker?->phone) }}"
            required
            autocomplete="tel"
            placeholder="+254 712 345 678"
            @class([
                'field-input',
                'border-clay-300 focus:border-clay-500 focus:ring-clay-500/10' => $errors->has('phone'),
            ])
        >
        <x-input-error :messages="$errors->get('phone')" />
    </div>

    <div>
        <label for="email" class="field-label">Email address</label>
        <input
            id="email"
            name="email"
            type="email"
            value="{{ old('email', $worker?->email) }}"
            autocomplete="email"
            placeholder="worker@gmail.com"
            @class([
                'field-input',
                'border-clay-300 focus:border-clay-500 focus:ring-clay-500/10' => $errors->has('email'),
            ])
        >
        <p class="mt-2 text-xs text-muted">Optional, but useful for written updates.</p>
        <x-input-error :messages="$errors->get('email')" />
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
            @checked($isActive)
            class="mt-0.5 size-4 rounded border-cream-300 text-forest-700 accent-forest-700 focus:ring-forest-500"
        >
        <span>
            <span class="block text-sm font-semibold text-forest-950">Active worker</span>
            <span class="mt-1 block text-xs leading-5 text-muted">Active workers can be assigned new tasks. Inactive workers remain on record for history.</span>
        </span>
    </label>
    <x-input-error :messages="$errors->get('is_active')" />
</div>
