@props(['saved' => false, 'target' => 'save', 'label' => 'Save changes'])
<div class="flex flex-wrap items-center gap-4 border-t border-base-300 pt-8">
    <button type="submit" class="btn btn-primary h-11 px-7" wire:loading.attr="disabled" wire:target="{{ $target }}">
        <span wire:loading.remove wire:target="{{ $target }}">{{ $label }}</span>
        <span wire:loading wire:target="{{ $target }}" class="loading loading-spinner loading-sm"></span>
    </button>
    @if ($saved)
        <span class="flex items-center gap-1.5 text-[15px] text-success" role="status">
            <x-lucide-check class="size-4" stroke-width="2" /> Saved
        </span>
    @endif
    @if ($errors->any())
        <span class="text-sm text-error" role="alert">Please check the highlighted fields.</span>
    @endif
</div>
