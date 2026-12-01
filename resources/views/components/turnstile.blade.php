{{-- Cloudflare Turnstile widget. Renders nothing until TURNSTILE_* keys are set. --}}
@if (\App\Rules\Turnstile::enabled())
    @once
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endonce
    <div class="cf-turnstile" data-sitekey="{{ config('gspn.turnstile.site_key') }}" data-theme="light" {{ $attributes }}></div>
    @error('cf-turnstile-response')
        <p class="mt-2 text-sm text-error">{{ $message }}</p>
    @enderror
@endif
