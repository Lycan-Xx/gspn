{{-- Shown under the sector dropdowns when "Other Professional Areas" is picked (AsksForOtherSectorField). --}}
<x-field label="Your field" for="other_sector_field" error="other_sector_field" hint="You chose “Other Professional Areas”. Tell us what you do, e.g. Project Management.">
    <input id="other_sector_field" type="text" wire:model="other_sector_field" maxlength="150" @class(['input w-full', 'input-error' => $errors->has('other_sector_field')])>
</x-field>
