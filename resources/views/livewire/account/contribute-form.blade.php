<form wire:submit="save" class="max-w-2xl space-y-12" novalidate>
    <fieldset>
        <legend class="font-display mb-2 text-2xl">Ways you’d contribute</legend>
        <p class="mb-6 text-[15px] text-muted">Choose as many as apply.</p>
        <div class="grid gap-x-8 gap-y-3 sm:grid-cols-2">
            @foreach ($types as $id => $typeName)
                <label class="flex cursor-pointer items-start gap-3 text-[15px]" wire:key="type-{{ $id }}">
                    <input type="checkbox" value="{{ $id }}" wire:model="contribution_type_ids" class="checkbox checkbox-primary checkbox-sm mt-0.5">
                    <span>{{ $typeName }}</span>
                </label>
            @endforeach
        </div>
        <x-field class="mt-8" label="Anything you’d like to add?" for="contribution_note" error="contribution_note" optional
            hint="Specific interests, projects you’d love to support, or how much time you can give.">
            <textarea id="contribution_note" wire:model="contribution_note" rows="4" class="textarea w-full"></textarea>
        </x-field>
    </fieldset>

    <fieldset class="border-t border-base-300 pt-10">
        <legend class="font-display mb-6 text-2xl">Availability</legend>
        <div class="divide-y divide-base-300 rounded-box border border-base-300">
            @foreach ($flags as $flag => $label)
                <label class="flex cursor-pointer items-center justify-between gap-6 px-5 py-4 text-[15px]" wire:key="flag-{{ $flag }}">
                    <span>{{ $label }}</span>
                    <input type="checkbox" wire:model="availability.{{ $flag }}" class="toggle toggle-primary toggle-sm">
                </label>
            @endforeach
        </div>

        <x-field class="mt-8 max-w-xs" label="Length of engagement" for="term" error="term">
            <select id="term" wire:model="term" class="select w-full">
                @foreach ($terms as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </x-field>
    </fieldset>

    <x-save-bar :saved="$saved" />
</form>
