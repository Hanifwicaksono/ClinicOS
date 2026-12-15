<button wire:loading.attr="aria-busy" {{ $attributes->merge(['type' => 'submit', 'class' => 'clinic-button-primary']) }}>
    {{ $slot }}
</button>
