@extends('layouts.app')

@section('title', 'Account')

@section('content')
    @php
        $formInput = array_map(fn (mixed $value): mixed => is_scalar($value) ? $value : null, session()->getOldInput());
    @endphp

    <div class="mx-auto max-w-4xl">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-forest-600">Account</p>
            <h1 class="mt-2 text-3xl text-forest-950 sm:text-4xl">Manage your account</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-muted">Update the password you use to sign in, or close your account when you no longer need it.</p>
        </div>

        <section class="mt-7 surface-card p-5 sm:p-6">
            <div class="border-b border-cream-200 pb-4">
                <div class="flex items-center gap-2 text-forest-700">
                    <x-icon name="user" class="size-4" />
                    <h2 class="text-xl text-forest-950">Account details</h2>
                </div>
                <p class="mt-1 text-sm text-muted">This name appears in the sidebar and across the farm workspace.</p>
            </div>

            <form method="POST" action="{{ route('account.update') }}" class="mt-5 space-y-5">
                @csrf
                @method('PATCH')

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="name" class="field-label">Full name <span class="text-clay-500">*</span></label>
                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ data_get($formInput, 'name', $user->name) }}"
                            maxlength="255"
                            @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                            required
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
                        <label class="field-label">Email address</label>
                        <p class="flex w-full items-center rounded-xl border border-cream-200 bg-cream-50 px-4 py-3 text-sm text-muted">{{ $user->email }}</p>
                        <p class="mt-2 text-xs text-muted">Your sign-in email cannot be changed here.</p>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="btn-primary">
                        <x-icon name="check" class="size-4" />
                        Save details
                    </button>
                </div>
            </form>
        </section>

        <section class="mt-6 surface-card p-5 sm:p-6">
            <div class="border-b border-cream-200 pb-4">
                <div class="flex items-center gap-2 text-forest-700">
                    <x-icon name="lock" class="size-4" />
                    <h2 class="text-xl text-forest-950">Change password</h2>
                </div>
                <p class="mt-1 text-sm text-muted">Confirm your current password before choosing a new one.</p>
            </div>

            <form method="POST" action="{{ route('account.password.update') }}" class="mt-5 space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="field-label">Current password <span class="text-clay-500">*</span></label>
                    <div class="relative">
                        <input
                            id="current_password"
                            name="current_password"
                            type="password"
                            @error('current_password') aria-invalid="true" aria-describedby="current_password-error" @enderror
                            required
                            autocomplete="current-password"
                            placeholder="Enter your current password"
                            @class([
                                'field-input pr-16',
                                'border-clay-300 focus:border-clay-500 focus:ring-clay-500/10' => $errors->has('current_password'),
                            ])
                        >
                        <button type="button" data-password-toggle="current_password" class="absolute right-3 top-1/2 -translate-y-1/2 rounded-md px-1.5 py-1 text-xs font-semibold text-forest-600 transition hover:text-forest-900" aria-label="Show password">Show</button>
                    </div>
                    <x-input-error field="current_password" :messages="$errors->get('current_password')" />
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="password" class="field-label">New password <span class="text-clay-500">*</span></label>
                        <div class="relative">
                            <input
                                id="password"
                                name="password"
                                type="password"
                                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                                required
                                autocomplete="new-password"
                                placeholder="Choose a new password"
                                @class([
                                    'field-input pr-16',
                                    'border-clay-300 focus:border-clay-500 focus:ring-clay-500/10' => $errors->has('password'),
                                ])
                            >
                            <button type="button" data-password-toggle="password" class="absolute right-3 top-1/2 -translate-y-1/2 rounded-md px-1.5 py-1 text-xs font-semibold text-forest-600 transition hover:text-forest-900" aria-label="Show password">Show</button>
                        </div>
                        <x-input-error field="password" :messages="$errors->get('password')" />
                    </div>

                    <div>
                        <label for="password_confirmation" class="field-label">Confirm new password <span class="text-clay-500">*</span></label>
                        <div class="relative">
                            <input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                required
                                autocomplete="new-password"
                                placeholder="Repeat the new password"
                                class="field-input pr-16"
                            >
                            <button type="button" data-password-toggle="password_confirmation" class="absolute right-3 top-1/2 -translate-y-1/2 rounded-md px-1.5 py-1 text-xs font-semibold text-forest-600 transition hover:text-forest-900" aria-label="Show password">Show</button>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="btn-primary">
                        <x-icon name="check" class="size-4" />
                        Update password
                    </button>
                </div>
            </form>
        </section>

        <section class="mt-6 surface-card border-clay-200 p-5 sm:p-6">
            <div class="flex items-center gap-2 text-clay-600">
                <x-icon name="alert-triangle" class="size-4" />
                <h2 class="text-xl text-forest-950">Delete account</h2>
            </div>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-muted">This permanently removes your sign-in details. Worker and task records stay on the farm. This action cannot be undone.</p>

            <form method="POST" action="{{ route('account.destroy') }}" class="mt-5 space-y-4" data-confirm="Delete your account permanently?">
                @csrf
                @method('DELETE')

                <div class="max-w-sm">
                    <label for="delete_password" class="field-label">Confirm your password <span class="text-clay-500">*</span></label>
                    <div class="relative">
                        <input
                            id="delete_password"
                            name="delete_password"
                            type="password"
                            @error('delete_password') aria-invalid="true" aria-describedby="delete_password-error" @enderror
                            required
                            autocomplete="current-password"
                            placeholder="Enter your password"
                            @class([
                                'field-input pr-16',
                                'border-clay-300 focus:border-clay-500 focus:ring-clay-500/10' => $errors->has('delete_password'),
                            ])
                        >
                        <button type="button" data-password-toggle="delete_password" class="absolute right-3 top-1/2 -translate-y-1/2 rounded-md px-1.5 py-1 text-xs font-semibold text-forest-600 transition hover:text-forest-900" aria-label="Show password">Show</button>
                    </div>
                    <x-input-error field="delete_password" :messages="$errors->get('delete_password')" />
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="btn-danger">
                        <x-icon name="trash" class="size-4" />
                        Delete account
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
