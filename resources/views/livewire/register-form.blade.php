<form wire:submit="register" class="space-y-12" novalidate>
    {{-- Honeypot --}}
    <div class="hidden" aria-hidden="true">
        <label for="website">Website</label>
        <input id="website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
    </div>

    {{-- About you --}}
    <fieldset class="space-y-5">
        <legend class="font-display mb-6 text-2xl">About you</legend>

        <x-field label="Full name" for="name" error="name">
            <input id="name" type="text" wire:model="name" autocomplete="name" required
                @class(['input w-full', 'input-error' => $errors->has('name')])>
        </x-field>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-field label="Email" for="email" error="email">
                <input id="email" type="email" wire:model="email" autocomplete="email" required placeholder="name@example.com"
                    @class(['input w-full', 'input-error' => $errors->has('email')])>
            </x-field>

            <x-field label="Preferred contact" for="preferred_contact" error="preferred_contact">
                <select id="preferred_contact" wire:model="preferred_contact" class="select w-full">
                    @foreach ($contactMethods as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </x-field>
        </div>

        <x-field label="Phone number" for="phone" error="phone" hint="Include your WhatsApp number if you use one. Never shown publicly.">
            <div class="join w-full">
                <select aria-label="Country code" wire:model="phone_country" class="select join-item w-40 shrink-0 sm:w-56">
                    @foreach ($dialCodes as $code => $label)
                        <option value="{{ $code }}">{{ $label }}</option>
                    @endforeach
                </select>
                <input id="phone" type="tel" wire:model="phone" autocomplete="tel-national" inputmode="tel" required placeholder="803 123 4567"
                    @class(['input join-item w-full', 'input-error' => $errors->has('phone')])>
            </div>
        </x-field>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-field label="Password" for="password" error="password" hint="At least 10 characters.">
                <input id="password" type="password" wire:model="password" autocomplete="new-password" required
                    @class(['input w-full', 'input-error' => $errors->has('password')])>
            </x-field>
            <x-field label="Confirm password" for="password_confirmation">
                <input id="password_confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" required class="input w-full">
            </x-field>
        </div>
    </fieldset>

    {{-- Where you're from --}}
    <fieldset class="space-y-5 border-t border-base-300 pt-10">
        <legend class="font-display mb-6 text-2xl">Where you’re from, and where you are</legend>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-field label="Adamawa LGA of origin" for="lga_id" error="lga_id">
                <select id="lga_id" wire:model="lga_id" @class(['select w-full', 'select-error' => $errors->has('lga_id')])>
                    <option value="">Choose your LGA</option>
                    @foreach ($this->lgas as $id => $lgaName)
                        <option value="{{ $id }}">{{ $lgaName }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field label="Town or community of origin" for="hometown" error="hometown">
                <input id="hometown" type="text" wire:model="hometown" required
                    @class(['input w-full', 'input-error' => $errors->has('hometown')])>
            </x-field>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-field label="Country you live in" for="country_code" error="country_code">
                <select id="country_code" wire:model.live="country_code" @class(['select w-full', 'select-error' => $errors->has('country_code')])>
                    <option value="">Choose a country</option>
                    @foreach ($countries as $code => $countryName)
                        <option value="{{ $code }}">{{ $countryName }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field label="City" for="city" error="city" :hint="$country_code === 'NG' ? 'Include the state, e.g. Abuja, FCT.' : null">
                <input id="city" type="text" wire:model="city" autocomplete="address-level2" required
                    @class(['input w-full', 'input-error' => $errors->has('city')])>
            </x-field>
        </div>

        <label class="flex cursor-pointer items-start gap-3 text-[15px]">
            <input type="checkbox" wire:model="is_returnee" class="checkbox checkbox-primary checkbox-sm mt-0.5">
            <span>I studied abroad and have returned home</span>
        </label>
    </fieldset>

    {{-- Your work --}}
    <fieldset class="space-y-5 border-t border-base-300 pt-10">
        <legend class="font-display mb-6 text-2xl">Your work</legend>

        <x-field label="Main professional sector" for="primary_sector_id" error="primary_sector_id">
            <select id="primary_sector_id" wire:model="primary_sector_id" @class(['select w-full', 'select-error' => $errors->has('primary_sector_id')])>
                <option value="">Choose a sector</option>
                @foreach ($this->sectors as $id => $sectorName)
                    <option value="{{ $id }}">{{ $sectorName }}</option>
                @endforeach
            </select>
        </x-field>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-field label="Second sector" for="second_sector_id" error="second_sector_id" optional>
                <select id="second_sector_id" wire:model="second_sector_id" class="select w-full">
                    <option value="">None</option>
                    @foreach ($this->sectors as $id => $sectorName)
                        <option value="{{ $id }}">{{ $sectorName }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field label="Third sector" for="third_sector_id" error="third_sector_id" optional>
                <select id="third_sector_id" wire:model="third_sector_id" class="select w-full">
                    <option value="">None</option>
                    @foreach ($this->sectors as $id => $sectorName)
                        <option value="{{ $id }}">{{ $sectorName }}</option>
                    @endforeach
                </select>
            </x-field>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-field label="Highest qualification" for="highest_qualification" error="highest_qualification">
                <select id="highest_qualification" wire:model="highest_qualification" @class(['select w-full', 'select-error' => $errors->has('highest_qualification')])>
                    <option value="">Choose one</option>
                    @foreach ($qualifications as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field label="Years of experience" for="experience_band" error="experience_band">
                <select id="experience_band" wire:model="experience_band" @class(['select w-full', 'select-error' => $errors->has('experience_band')])>
                    <option value="">Choose one</option>
                    @foreach ($experienceBands as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </x-field>
        </div>
    </fieldset>

    {{-- Consent --}}
    <fieldset class="space-y-4 border-t border-base-300 pt-10">
        <legend class="font-display mb-6 text-2xl">Your consent</legend>

        <label class="flex cursor-pointer items-start gap-3 text-[15px]">
            <input type="checkbox" wire:model="consent_data_processing" class="checkbox checkbox-primary checkbox-sm mt-0.5">
            <span>
                I agree that GSPN may store and process the information I provide to build the network, as described in the
                <a href="{{ route('privacy') }}" target="_blank" class="link-quiet">privacy policy</a>. <span class="text-hint">(required)</span>
            </span>
        </label>
        @error('consent_data_processing') <p class="text-sm text-error" role="alert">{{ $message }}</p> @enderror

        <label class="flex cursor-pointer items-start gap-3 text-[15px]">
            <input type="checkbox" wire:model="consent_contact" class="checkbox checkbox-primary checkbox-sm mt-0.5">
            <span>GSPN may contact me about opportunities that match my expertise.</span>
        </label>

        <label class="flex cursor-pointer items-start gap-3 text-[15px]">
            <input type="checkbox" wire:model="consent_newsletter" class="checkbox checkbox-primary checkbox-sm mt-0.5">
            <span>Send me occasional GSPN updates by email. You can unsubscribe at any time.</span>
        </label>
    </fieldset>

    @if (\App\Rules\Turnstile::enabled())
        <div wire:ignore x-data x-init="window.gspnTurnstile = (token) => $wire.set('turnstile_token', token, false)">
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
            <div class="cf-turnstile" data-sitekey="{{ config('gspn.turnstile.site_key') }}" data-theme="light" data-callback="gspnTurnstile"></div>
        </div>
        @error('turnstile_token') <p class="text-sm text-error" role="alert">{{ $message }}</p> @enderror
    @endif

    <div class="border-t border-base-300 pt-10">
        <button type="submit" class="btn btn-primary h-12 w-full px-8 text-base font-medium sm:w-auto" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="register">Create my profile</span>
            <span wire:loading wire:target="register" class="loading loading-spinner loading-sm"></span>
        </button>
        @if ($errors->any())
            <p class="mt-4 text-sm text-error" role="alert">Please check the highlighted fields above.</p>
        @endif
    </div>
</form>
