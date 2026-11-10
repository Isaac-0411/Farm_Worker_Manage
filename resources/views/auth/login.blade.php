@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
    @php
        $formInput = array_map(fn (mixed $value): mixed => is_scalar($value) ? $value : null, session()->getOldInput());
    @endphp

    <div class="mb-8">
        <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-forest-600">Welcome back</p>
        <h2 class="mt-3 font-display text-4xl leading-tight text-forest-950">Sign in to the<br>farm office.</h2>
        <p class="mt-3 text-sm leading-6 text-muted">Your crew, assignments, and progress are waiting where you left them.</p>
    </div>

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="field-label">Email address</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ data_get($formInput, 'email') }}"
                maxlength="255"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                required
                autofocus
                autocomplete="username"
                placeholder="you@gmail.com"
                @class([
                    'field-input',
                    'border-clay-300 focus:border-clay-500 focus:ring-clay-500/10' => $errors->has('email'),
                ])
            >
            <x-input-error field="email" :messages="$errors->get('email')" />
        </div>

        <div>
            <div class="flex items-center justify-between">
                <label for="password" class="field-label">Password</label>
                <span class="text-[11px] font-medium text-muted">Case-sensitive</span>
            </div>
            <div class="relative">
                <input
                    id="password"
                    name="password"
                    type="password"
                    @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                    required
                    autocomplete="current-password"
                    placeholder="Enter your password"
                    @class([
                        'field-input pr-16',
                        'border-clay-300 focus:border-clay-500 focus:ring-clay-500/10' => $errors->has('password'),
                    ])
                >
                <button type="button" data-password-toggle="password" class="absolute right-3 top-1/2 -translate-y-1/2 rounded-md px-1.5 py-1 text-xs font-semibold text-forest-600 transition hover:text-forest-900" aria-label="Show password">Show</button>
            </div>
            <x-input-error field="password" :messages="$errors->get('password')" />
        </div>

        <label class="flex w-fit cursor-pointer items-center gap-2.5 text-sm text-muted">
            <input name="remember" type="checkbox" value="1" @checked(data_get($formInput, 'remember') === '1') class="size-4 rounded border-cream-300 text-forest-700 accent-forest-700 focus:ring-forest-500">
            Keep me signed in
        </label>

        <button type="submit" class="btn-primary w-full py-3">
            Sign in
            <x-icon name="arrow-right" class="size-4" />
        </button>
    </form>

    <p class="mt-7 text-center text-sm text-muted">
        New to Fieldwork?
        <a href="{{ route('register') }}" class="font-semibold text-forest-800 underline decoration-wheat-400 decoration-2 underline-offset-4 transition hover:text-forest-600">Create an account</a>
    </p>
@endsection
