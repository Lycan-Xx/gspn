<form wire:submit="save" class="max-w-2xl space-y-12" novalidate>
    {{-- Photo --}}
    <section class="flex flex-wrap items-center gap-6">
        <div class="size-24 shrink-0 overflow-hidden rounded-full bg-base-200">
            @if ($photo && method_exists($photo, 'isPreviewable') && $photo->isPreviewable())
                <img src="{{ $photo->temporaryUrl() }}" alt="New photo preview" class="size-full object-cover">
            @elseif ($currentPhoto)
                <img src="{{ route('account.photo') }}?v={{ md5($currentPhoto) }}" alt="Your photo" class="size-full object-cover">
            @else
                <div class="flex size-full items-center justify-center text-hint"><x-lucide-user-round class="size-10" stroke-width="1.25" /></div>
            @endif
        </div>
        <div>
            <p class="font-medium">Profile photo <span class="font-normal text-hint">(optional)</span></p>
            <p class="mt-1 text-[13px] text-muted">JPG, PNG or WebP, up to 4 MB. Only the network’s administrators see it.</p>
            <div class="mt-3 flex flex-wrap items-center gap-4">
                <label class="btn btn-sm h-9 border-base-300 bg-base-100 font-normal">
                    <x-lucide-upload class="size-4" stroke-width="1.75" /> Choose photo
                    <input type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp" class="hidden">
                </label>
                @if ($currentPhoto && ! $photo)
                    <button type="button" wire:click="removePhoto" wire:confirm="Remove your photo?" class="link-quiet text-sm">Remove</button>
                @endif
                <span wire:loading wire:target="photo" class="loading loading-spinner loading-xs text-primary"></span>
            </div>
            @error('photo') <p class="mt-2 text-sm text-error" role="alert">{{ $message }}</p> @enderror
        </div>
    </section>

    {{-- About you --}}
    <fieldset class="space-y-5">
        <legend class="font-display mb-6 text-2xl">About you</legend>
        <x-field label="Full name" for="name" error="name">
            <input id="name" type="text" wire:model="name" autocomplete="name" @class(['input w-full', 'input-error' => $errors->has('name')])>
        </x-field>
        <x-field label="Phone number" for="phone" error="phone">
            <div class="join w-full">
                <select aria-label="Country code" wire:model="phone_country" class="select join-item w-40 shrink-0 sm:w-56">
                    @foreach ($dialCodes as $code => $label)
                        <option value="{{ $code }}">{{ $label }}</option>
                    @endforeach
                </select>
                <input id="phone" type="tel" wire:model="phone" inputmode="tel" autocomplete="tel-national" @class(['input join-item w-full', 'input-error' => $errors->has('phone')])>
            </div>
        </x-field>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field label="Preferred contact" for="preferred_contact" error="preferred_contact">
                <select id="preferred_contact" wire:model="preferred_contact" class="select w-full">
                    @foreach ($contactMethods as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field label="Gender" for="gender" error="gender" optional>
                <select id="gender" wire:model="gender" class="select w-full">
                    <option value="">Not specified</option>
                    @foreach ($genders as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </x-field>
        </div>
    </fieldset>

    {{-- Origin and residence --}}
    <fieldset class="space-y-5 border-t border-base-300 pt-10">
        <legend class="font-display mb-6 text-2xl">Origin and residence</legend>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field label="Adamawa LGA of origin" for="lga_id" error="lga_id">
                <select id="lga_id" wire:model="lga_id" class="select w-full">
                    @foreach ($this->lgas as $id => $lgaName)
                        <option value="{{ $id }}">{{ $lgaName }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field label="Town or community of origin" for="hometown" error="hometown">
                <input id="hometown" type="text" wire:model="hometown" @class(['input w-full', 'input-error' => $errors->has('hometown')])>
            </x-field>
            <x-field label="Country you live in" for="country_code" error="country_code">
                <select id="country_code" wire:model="country_code" class="select w-full">
                    @foreach ($countries as $code => $countryName)
                        <option value="{{ $code }}">{{ $countryName }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field label="City" for="city" error="city">
                <input id="city" type="text" wire:model="city" @class(['input w-full', 'input-error' => $errors->has('city')])>
            </x-field>
        </div>
        <label class="flex cursor-pointer items-start gap-3 text-[15px]">
            <input type="checkbox" wire:model="is_returnee" class="checkbox checkbox-primary checkbox-sm mt-0.5">
            <span>I studied abroad and have returned home</span>
        </label>
    </fieldset>

    {{-- Work --}}
    <fieldset class="space-y-5 border-t border-base-300 pt-10">
        <legend class="font-display mb-6 text-2xl">Your work</legend>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field label="Job title" for="job_title" error="job_title" optional>
                <input id="job_title" type="text" wire:model="job_title" autocomplete="organization-title" class="input w-full">
            </x-field>
            <x-field label="Employer or organisation" for="employer" error="employer" optional>
                <input id="employer" type="text" wire:model="employer" autocomplete="organization" class="input w-full">
            </x-field>
        </div>
        <x-field label="Main professional sector" for="primary_sector_id" error="primary_sector_id">
            <select id="primary_sector_id" wire:model.live="primary_sector_id" class="select w-full">
                @foreach ($this->sectors as $id => $sectorName)
                    <option value="{{ $id }}">{{ $sectorName }}</option>
                @endforeach
            </select>
        </x-field>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field label="Second sector" for="second_sector_id" error="second_sector_id" optional>
                <select id="second_sector_id" wire:model.live="second_sector_id" class="select w-full">
                    <option value="">None</option>
                    @foreach ($this->sectors as $id => $sectorName)
                        <option value="{{ $id }}">{{ $sectorName }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field label="Third sector" for="third_sector_id" error="third_sector_id" optional>
                <select id="third_sector_id" wire:model.live="third_sector_id" class="select w-full">
                    <option value="">None</option>
                    @foreach ($this->sectors as $id => $sectorName)
                        <option value="{{ $id }}">{{ $sectorName }}</option>
                    @endforeach
                </select>
            </x-field>
        </div>
        @if ($this->picksOtherSector())
            <x-other-sector-field />
        @endif
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field label="Highest qualification" for="highest_qualification" error="highest_qualification">
                <select id="highest_qualification" wire:model="highest_qualification" class="select w-full">
                    @foreach ($qualifications as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field label="Years of experience" for="experience_band" error="experience_band">
                <select id="experience_band" wire:model="experience_band" class="select w-full">
                    @foreach ($experienceBands as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </x-field>
        </div>
        <x-field label="Short bio" for="bio" error="bio" optional hint="Two or three sentences about who you are and what you do. Up to 600 characters.">
            <textarea id="bio" wire:model="bio" rows="3" maxlength="600" class="textarea w-full"></textarea>
        </x-field>
        <x-field label="Career summary" for="career_summary" error="career_summary" optional hint="The roles, projects and experience that best show your expertise.">
            <textarea id="career_summary" wire:model="career_summary" rows="6" maxlength="1500" class="textarea w-full"></textarea>
        </x-field>
    </fieldset>

    <x-save-bar :saved="$saved" />
</form>
