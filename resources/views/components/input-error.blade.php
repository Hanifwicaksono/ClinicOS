@props(['messages'])

@if ($messages)
    <div role="alert" data-input-error {{ $attributes->merge(['class' => 'space-y-1 text-sm font-medium text-red-600']) }}>
        @foreach ((array) $messages as $message)
            <p>{{ $message }}</p>
        @endforeach
    </div>
@endif
