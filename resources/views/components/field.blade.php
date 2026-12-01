@props([
    'label',
    'for' => null,
    'error' => null,
    'hint' => null,
    'optional' => false,
])
{{-- Form field wrapper: label, control (slot), hint and validation message. --}}
<div {{ $attributes->merge(['class' => 'fieldset py-0']) }}>
    <label @if ($for) for="{{ $for }}" @endif class="fieldset-legend pt-0 pb-1.5 text-sm font-medium text-base-content">
        {{ $label }}
        @if ($optional)
            <span class="font-normal text-hint">(optional)</span>
        @endif
    </label>
    {{ $slot }}
    @if ($hint)
        <p class="mt-1 text-[13px] leading-snug text-muted">{{ $hint }}</p>
    @endif
    @if ($error)
        @error($error)
            <p class="mt-1 text-sm text-error" role="alert">{{ $message }}</p>
        @enderror
    @endif
</div>
