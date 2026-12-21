@props(['disabled' => false])

@php
    $field = $attributes->whereStartsWith('wire:model')->first();
    $invalid = $field && $errors->has($field);
@endphp

<input @disabled($disabled) @if ($invalid) aria-invalid="true" aria-describedby="{{ $attributes->get('id') }}-error" @endif {{ $attributes->merge(['class' => 'clinic-input']) }}>
