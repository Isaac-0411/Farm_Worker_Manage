@props(['messages', 'field' => null])

@if ($messages)
    <ul @if ($field) id="{{ $field }}-error" @endif {{ $attributes->merge(['class' => 'mt-2 space-y-1 text-xs font-medium text-clay-600']) }}>
        @foreach ((array) $messages as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
