<form wire:submit="register" class="space-y-12" novalidate>
    {{-- Honeypot --}}
    <div class="hidden" aria-hidden="true">
        <label for="website">Website</label>
        <input id="website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
    </div>

    @if ($this->programme)
        <div class="flex gap-3 rounded-box bg-ochre-50 p-4 text-[15px]">
            <x-lucide-graduation-cap class="mt-0.5 size-5 shrink-0 text-ochre-600" stroke-width="1.5" />
            <p>We’ll add <strong>{{ $this->programme->name }}</strong> to your profile. Once you’re in, you can fill in your years, university and course on your Expertise page.</p>
        </div>
    @endif

    {{-- Your account --}}
    <fieldset class="space-y-5">
        <legend class="font-display mb-6 text-2xl">Your account</legend>

        <x-field label="Full name" for="name" error="name">
            <input id="name" type="text" wire:model="name" autocomplete="name" required
                @class(['input w-full', 'input-error' => $errors->has('name')])>
        </x-field>

        <x-field label="Email" for="email" error="email" hint="You’ll sign in with this. Never shown publicly.">
            <input id="email" type="email" wire:model="email" autocomplete="email" required placeholder="name@example.com"
                @class(['input w-full', 'input-error' => $errors->has('email')])>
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

    {{-- Background --}}
    <fieldset class="space-y-5 border-t border-base-300 pt-10">
        <legend class="font-display mb-6 text-2xl">Your background</legend>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-field label="Adamawa LGA of origin" for="lga_id" error="lga_id">
                <select id="lga_id" wire:model="lga_id" @class(['select w-full', 'select-error' => $errors->has('lga_id')])>
                    <option value="">Choose your LGA</option>
                    @foreach ($this->lgas as $id => $lgaName)
                        <option value="{{ $id }}">{{ $lgaName }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field label="Country you live in" for="country_code" error="country_code">
                <select id="country_code" wire:model="country_code" @class(['select w-full', 'select-error' => $errors->has('country_code')])>
                    <option value="">Choose a country</option>
                    @foreach ($countries as $code => $countryName)
                        <option value="{{ $code }}">{{ $countryName }}</option>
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
                I agree that the Global Scholars &amp; Professionals Network may store and process the information I provide to build the network, as described in the
                <a href="{{ route('privacy') }}" target="_blank" class="link-quiet">privacy policy</a>. <span class="text-hint">(required)</span>
            </span>
        </label>
        @error('consent_data_processing') <p class="text-sm text-error" role="alert">{{ $message }}</p> @enderror
        <p class="text-[15px] text-muted">You’ll choose whether we may contact you, and whether you’d like updates, when you complete your profile.</p>
    </fieldset>

    @if (\App\Rules\Turnstile::enabled())
        <div wire:ignore x-data x-init="window.gspnTurnstile = (token) => $wire.set('turnstile_token', token, false)">
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
            <div class="cf-turnstile" data-sitekey="{{ config('gspn.turnstile.site_key') }}" data-theme="light" data-callback="gspnTurnstile"></div>
        </div>
        @error('turnstile_token') <p class="text-sm text-error" role="alert">{{ $message }}</p> @enderror
    @endif

    <div class="border-t border-base-300 pt-10">
        <button type="submit" class="btn btn-primary btn-pill w-full sm:w-auto" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="register">Create my account</span>
            <span wire:loading wire:target="register" class="loading loading-spinner loading-sm"></span>
        </button>
        @if ($errors->any())
            <p class="mt-4 text-sm text-error" role="alert">Please check the highlighted fields above.</p>
        @endif
    </div>
</form>
