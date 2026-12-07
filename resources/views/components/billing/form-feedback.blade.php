{{-- Error target of the care-form handler; `error` and the slot only prefill static states such as the cashier mock or a flash status. --}}
@props(['error' => null])
<div {{ $attributes }}>
    <p data-care-error role="alert" aria-live="assertive" class="text-sm text-red-700">{{ $error }}</p>
    @if(! $slot->isEmpty())<p role="status" class="rounded-xl bg-clinic-50 p-3 text-sm text-clinic-800">{{ $slot }}</p>@endif
</div>
