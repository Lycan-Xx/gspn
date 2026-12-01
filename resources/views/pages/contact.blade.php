<x-layouts.public
    title="Contact"
    description="Get in touch with the Global Scholars & Professionals Network about the network, a need for expertise, or your data."
>
    <x-slot:head>
        @if (\App\Rules\Turnstile::enabled())
            <link rel="preconnect" href="https://challenges.cloudflare.com">
        @endif
    </x-slot:head>

    <section class="section pt-12 md:pt-20">
        <div class="container-page grid gap-14 md:grid-cols-[1fr_1.2fr] md:gap-20">
            <div>
                <p class="eyebrow">Contact</p>
                <h1 class="mt-5 text-[2.5rem] leading-[1.1] md:text-[3.25rem]">Talk to GSPN</h1>
                <p class="mt-6 text-lg text-muted">
                    Questions about the network, a project that needs expertise, or a request about your data. Send us a message and we’ll reply by email.
                </p>
                <p class="mt-8 text-[15px] text-muted">
                    Already a member? You can update your details or your privacy choices from
                    <a href="{{ url('/account') }}" class="link-quiet">your account</a>.
                </p>
            </div>

            <div>
                @if (session('status') === 'sent')
                    <div role="status" class="rounded-box border border-green-200 bg-green-50 p-6 text-green-800">
                        <div class="flex items-start gap-3">
                            <x-lucide-circle-check class="mt-0.5 size-5 shrink-0" stroke-width="1.75" />
                            <div>
                                <p class="font-semibold">Message sent</p>
                                <p class="mt-1 text-[15px]">Thank you. We’ll get back to you by email.</p>
                            </div>
                        </div>
                    </div>
                @else
                    <form method="POST" action="{{ route('contact.store') }}" class="space-y-6" novalidate>
                        @csrf

                        {{-- Honeypot: hidden from people, tempting to bots --}}
                        <div class="hidden" aria-hidden="true">
                            <label for="website">Website</label>
                            <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="grid gap-6 sm:grid-cols-2">
                            <fieldset class="fieldset">
                                <label for="name" class="fieldset-legend text-sm font-medium">Your name</label>
                                <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required
                                    @class(['input w-full', 'input-error' => $errors->has('name')])>
                                @error('name') <p class="text-sm text-error">{{ $message }}</p> @enderror
                            </fieldset>

                            <fieldset class="fieldset">
                                <label for="email" class="fieldset-legend text-sm font-medium">Email</label>
                                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required
                                    placeholder="name@example.com"
                                    @class(['input w-full', 'input-error' => $errors->has('email')])>
                                @error('email') <p class="text-sm text-error">{{ $message }}</p> @enderror
                            </fieldset>
                        </div>

                        <fieldset class="fieldset">
                            <label for="subject" class="fieldset-legend text-sm font-medium">Subject</label>
                            <input id="subject" name="subject" type="text" value="{{ old('subject') }}" required
                                @class(['input w-full', 'input-error' => $errors->has('subject')])>
                            @error('subject') <p class="text-sm text-error">{{ $message }}</p> @enderror
                        </fieldset>

                        <fieldset class="fieldset">
                            <label for="message" class="fieldset-legend text-sm font-medium">Message</label>
                            <textarea id="message" name="message" rows="6" required
                                @class(['textarea w-full', 'textarea-error' => $errors->has('message')])>{{ old('message') }}</textarea>
                            @error('message') <p class="text-sm text-error">{{ $message }}</p> @enderror
                        </fieldset>

                        <x-turnstile />

                        @error('throttle') <p class="text-sm text-error">{{ $message }}</p> @enderror

                        <button type="submit" class="btn btn-primary h-12 px-7 text-base font-medium">
                            Send message
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </section>
</x-layouts.public>
