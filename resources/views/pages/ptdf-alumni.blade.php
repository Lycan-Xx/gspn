@php
    use App\Models\PtdfAlumniResponse as Form;

    $q = Form::QUESTIONS;
    $optional = fn (string $field) => ! in_array($field, Form::REQUIRED, true);
@endphp
<x-layouts.public
    :title="Form::TITLE"
    :description="Form::DESCRIPTION"
>
    <x-slot:head>
        @if (\App\Rules\Turnstile::enabled())
            <link rel="preconnect" href="https://challenges.cloudflare.com">
        @endif
    </x-slot:head>

    <section class="section pt-12 md:pt-20">
        <div class="container-page grid gap-14 lg:grid-cols-[1fr_1.6fr] lg:gap-20">
            <div class="lg:sticky lg:top-10 lg:self-start">
                <h1 class="text-[2.5rem] leading-[1.1] md:text-[3.25rem]">{{ Form::TITLE }}</h1>
                <p class="mt-6 text-lg text-muted">{{ Form::DESCRIPTION }}</p>
                <p class="mt-10 flex gap-3 text-[15px] text-muted">
                    <x-lucide-lock-keyhole class="mt-0.5 size-5 shrink-0 text-primary" stroke-width="1.5" />
                    Your phone number and email are never made public.
                </p>
            </div>

            <div>
                @if (session('status') === 'sent')
                    <div role="status" class="rounded-box border border-green-200 bg-green-50 p-6 text-green-800">
                        <div class="flex items-start gap-3">
                            <x-lucide-circle-check class="mt-0.5 size-5 shrink-0" stroke-width="1.75" />
                            <div>
                                <p class="font-semibold">Thank you</p>
                                <p class="mt-1 text-[15px]">Your response has been recorded.</p>
                            </div>
                        </div>
                    </div>
                @else
                    <form method="POST" action="{{ route('ptdf-alumni.store') }}" class="space-y-6" novalidate>
                        @csrf

                        {{-- Honeypot: hidden from people, tempting to bots --}}
                        <div class="hidden" aria-hidden="true">
                            <label for="website">Website</label>
                            <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
                        </div>

                        <x-field :label="$q['full_name']" for="full_name" error="full_name">
                            <input id="full_name" name="full_name" type="text" value="{{ old('full_name') }}" autocomplete="name" required maxlength="150"
                                @class(['input w-full', 'input-error' => $errors->has('full_name')])>
                        </x-field>

                        <x-field :label="$q['local_government']" for="local_government" error="local_government" optional>
                            <select id="local_government" name="local_government" class="select w-full">
                                <option value="">Choose</option>
                                @foreach ($lgas as $lga)
                                    <option value="{{ $lga }}" @selected(old('local_government') === $lga)>{{ $lga }}</option>
                                @endforeach
                            </select>
                        </x-field>

                        @foreach (['scholarship_year', 'university', 'course_of_study', 'area_of_specialization'] as $field)
                            <x-field :label="$q[$field]" :for="$field" :error="$field" optional>
                                <input id="{{ $field }}" name="{{ $field }}" type="text" value="{{ old($field) }}" maxlength="200"
                                    @class(['input w-full', 'input-error' => $errors->has($field)])>
                            </x-field>
                        @endforeach

                        @foreach (['professional_bio', 'tag_support_areas'] as $field)
                            <x-field :label="$q[$field]" :for="$field" :error="$field" optional>
                                <textarea id="{{ $field }}" name="{{ $field }}" rows="4"
                                    @class(['textarea w-full', 'textarea-error' => $errors->has($field)])>{{ old($field) }}</textarea>
                            </x-field>
                        @endforeach

                        <div class="grid gap-6 sm:grid-cols-2">
                            <x-field :label="$q['phone']" for="phone" error="phone">
                                <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" required maxlength="40"
                                    @class(['input w-full', 'input-error' => $errors->has('phone')])>
                            </x-field>
                            <x-field :label="$q['email']" for="email" error="email">
                                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required maxlength="190"
                                    @class(['input w-full', 'input-error' => $errors->has('email')])>
                            </x-field>
                        </div>

                        @foreach (['city_country', 'organisation', 'position'] as $field)
                            <x-field :label="$q[$field]" :for="$field" :error="$field" optional>
                                <input id="{{ $field }}" name="{{ $field }}" type="text" value="{{ old($field) }}" maxlength="200"
                                    @class(['input w-full', 'input-error' => $errors->has($field)])>
                            </x-field>
                        @endforeach

                        <div>
                            <label class="flex items-start gap-3 text-[15px]">
                                <input type="checkbox" name="consent" value="1" @checked(old('consent')) class="checkbox checkbox-primary mt-0.5">
                                <span>I agree that the Global Scholars &amp; Professionals Network may store these details and contact me about the Adamawa PTDF Scholars Alumni. <a href="{{ route('privacy') }}" class="link-quiet">Privacy policy</a></span>
                            </label>
                            @error('consent') <p class="mt-1 text-sm text-error" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <x-turnstile />

                        <button type="submit" class="btn btn-primary h-12 px-7 text-base font-medium">
                            Submit
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </section>
</x-layouts.public>
