{{-- The care-form handler swaps the label for `loadingLabel` and disables every submit button of the form while it sends. --}}
@props(['variant' => 'primary', 'loadingLabel' => 'Menyimpan…'])
<button type="submit" data-loading-label="{{ $loadingLabel }}" {{ $attributes->class([$variant === 'secondary' ? 'clinic-button-secondary' : 'clinic-button-primary']) }}>{{ $slot }}</button>
