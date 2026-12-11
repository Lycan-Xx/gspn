@php
    $keys = array_keys($steps);
    $index = array_search($step, $keys, true);
    $meta = $steps[$step] ?? null;
    $isLast = $index === count($keys) - 1;
@endphp

<div class="max-w-3xl space-y-6">
    {{-- Progress and step list --}}
    @php($doneCount = count(array_filter($progress)))
    <div>
        <div class="flex items-baseline justify-between gap-4 text-sm">
            <span class="font-medium">{{ $doneCount }} of {{ count($keys) }} steps done</span>
            <span class="text-muted">Profile {{ $completeness }}% complete</span>
        </div>
        <div class="mt-2 grid gap-1.5" style="grid-template-columns: repeat({{ count($keys) }}, minmax(0, 1fr))" aria-hidden="true">
            @foreach ($progress as $key => $done)
                <span @class(['h-1.5 rounded-full', 'bg-primary' => $done, 'bg-ochre-300' => ! $done && $key === $step, 'bg-base-300' => ! $done && $key !== $step])></span>
            @endforeach
        </div>

        <ol class="-mx-1 mt-4 flex gap-2 overflow-x-auto px-1 pb-1 md:flex-wrap md:overflow-visible">
            @foreach ($steps as $key => $item)
                @php($current = $key === $step)
                <li class="shrink-0" wire:key="step-{{ $key }}">
                    <button
                        type="button"
                        wire:click="goTo('{{ $key }}')"
                        @class([
                            'flex items-center gap-2 rounded-full border py-1.5 pl-1.5 pr-3.5 text-sm transition-colors',
                            'border-green-200 bg-green-50 font-medium text-primary' => $current,
                            'border-base-300 text-muted hover:bg-base-200 hover:text-base-content' => ! $current,
                        ])
                        @if ($current) aria-current="step" @endif
                    >
                        <span @class([
                            'flex size-6 shrink-0 items-center justify-center rounded-full text-xs',
                            'bg-primary text-primary-content' => $progress[$key],
                            'border border-base-300 bg-base-100' => ! $progress[$key],
                        ])>
                            @if ($progress[$key])
                                <x-lucide-check class="size-3.5" stroke-width="2.5" />
                                <span class="sr-only">Done:</span>
                            @else
                                {{ $loop->iteration }}
                            @endif
                        </span>
                        <span class="whitespace-nowrap">{{ $item['title'] }}</span>
                    </button>
                </li>
            @endforeach
        </ol>
    </div>

    {{-- The current step --}}
    <section class="card-soft p-6 md:p-10" aria-live="polite">
        @if ($step === 'done')
            <div class="mx-auto max-w-lg py-6 text-center">
                <span class="mx-auto flex size-16 items-center justify-center rounded-full bg-green-50 text-primary">
                    <x-lucide-party-popper class="size-7" stroke-width="1.5" />
                </span>
                <h2 class="mt-6 text-3xl">Your profile is ready.</h2>
                <p class="mt-4 text-muted">
                    Thank you. The network can now find you when your kind of expertise is needed. Two last touches make a profile stand out:
                    a photo, and your degrees and certifications.
                </p>
                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('account.profile') }}" class="btn btn-pill-sm bg-base-200 hover:bg-base-300">Add a photo</a>
                    <a href="{{ route('account.expertise') }}" class="btn btn-pill-sm bg-base-200 hover:bg-base-300">Add qualifications</a>
                    <a href="{{ route('account.overview') }}" class="btn btn-primary btn-pill-sm">Go to my account</a>
                </div>
            </div>
        @else
            <form wire:submit="saveAndContinue" novalidate>
                <p class="eyebrow">Step {{ $index + 1 }} of {{ count($keys) }}</p>
                <h2 class="mt-3 text-[1.75rem] leading-tight md:text-[2.25rem]">{{ $meta['title'] }}</h2>
                <p class="mt-2 text-muted">{{ $meta['summary'] }}</p>

                <div class="mt-8 space-y-5">
                    @switch($step)
                        @case('contact')
                            <x-field label="Phone number" for="phone" error="phone" hint="Include your WhatsApp number if you use one. Never shown publicly.">
                                <div class="join w-full">
                                    <select aria-label="Country code" wire:model="phone_country" class="select join-item w-40 shrink-0 sm:w-56">
                                        @foreach ($dialCodes as $code => $label)
                                            <option value="{{ $code }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <input id="phone" type="tel" wire:model="phone" autocomplete="tel-national" inputmode="tel" placeholder="803 123 4567"
                                        @class(['input join-item w-full', 'input-error' => $errors->has('phone')])>
                                </div>
                            </x-field>

                            <x-field label="How should we reach you?" for="preferred_contact" error="preferred_contact" class="max-w-xs">
                                <select id="preferred_contact" wire:model="preferred_contact" class="select w-full">
                                    @foreach ($contactMethods as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </x-field>

                            <div class="space-y-4 pt-3">
                                <label class="flex cursor-pointer items-start gap-3 text-[15px]">
                                    <input type="checkbox" wire:model="contactable_by_gspn" class="checkbox checkbox-primary checkbox-sm mt-0.5">
                                    <span>The network may contact me about opportunities that match my expertise.</span>
                                </label>
                                <label class="flex cursor-pointer items-start gap-3 text-[15px]">
                                    <input type="checkbox" wire:model="newsletter_opt_in" class="checkbox checkbox-primary checkbox-sm mt-0.5">
                                    <span>Send me occasional updates from the network by email. You can unsubscribe at any time.</span>
                                </label>
                            </div>
                            @break

                        @case('location')
                            <x-field label="Town or community of origin" for="hometown" error="hometown" hint="In Adamawa, e.g. Mubi, Ganye or Numan.">
                                <input id="hometown" type="text" wire:model="hometown" @class(['input w-full', 'input-error' => $errors->has('hometown')])>
                            </x-field>
                            <x-field label="City you live in now{{ $country ? ' ('.$country.')' : '' }}" for="city" error="city" :hint="$country === 'Nigeria' ? 'Include the state, e.g. Abuja, FCT.' : null">
                                <input id="city" type="text" wire:model="city" autocomplete="address-level2" @class(['input w-full', 'input-error' => $errors->has('city')])>
                            </x-field>
                            <label class="flex cursor-pointer items-start gap-3 pt-2 text-[15px]">
                                <input type="checkbox" wire:model="is_returnee" class="checkbox checkbox-primary checkbox-sm mt-0.5">
                                <span>I studied abroad and have returned home</span>
                            </label>
                            @break

                        @case('work')
                            <x-field label="Main professional sector" for="primary_sector_id" error="primary_sector_id">
                                <select id="primary_sector_id" wire:model.live="primary_sector_id" @class(['select w-full', 'select-error' => $errors->has('primary_sector_id')])>
                                    <option value="">Choose a sector</option>
                                    @foreach ($sectors as $id => $sectorName)
                                        <option value="{{ $id }}">{{ $sectorName }}</option>
                                    @endforeach
                                </select>
                            </x-field>
                            <div class="grid gap-5 sm:grid-cols-2">
                                <x-field label="Second sector" for="second_sector_id" error="second_sector_id" optional>
                                    <select id="second_sector_id" wire:model.live="second_sector_id" class="select w-full">
                                        <option value="">None</option>
                                        @foreach ($sectors as $id => $sectorName)
                                            <option value="{{ $id }}">{{ $sectorName }}</option>
                                        @endforeach
                                    </select>
                                </x-field>
                                <x-field label="Third sector" for="third_sector_id" error="third_sector_id" optional>
                                    <select id="third_sector_id" wire:model.live="third_sector_id" class="select w-full">
                                        <option value="">None</option>
                                        @foreach ($sectors as $id => $sectorName)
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
                            <div class="grid gap-5 sm:grid-cols-2">
                                <x-field label="Job title" for="job_title" error="job_title" optional>
                                    <input id="job_title" type="text" wire:model="job_title" autocomplete="organization-title" class="input w-full">
                                </x-field>
                                <x-field label="Employer" for="employer" error="employer" optional>
                                    <input id="employer" type="text" wire:model="employer" autocomplete="organization" class="input w-full">
                                </x-field>
                            </div>
                            @break

                        @case('expertise')
                            <x-field label="Skills" for="newSkill" error="skills" hint="Add at least three, one at a time, e.g. Public health, Solar engineering, Grant writing.">
                                <div class="join w-full">
                                    <input id="newSkill" type="text" wire:model="newSkill" wire:keydown.enter.prevent="addSkill" maxlength="60" class="input join-item w-full" placeholder="Type a skill and press Enter">
                                    <button type="button" wire:click="addSkill" class="btn join-item">Add</button>
                                </div>
                            </x-field>
                            @if ($skills)
                                <ul class="flex flex-wrap gap-2">
                                    @foreach ($skills as $i => $skill)
                                        <li class="chip py-1.5 pr-2" wire:key="skill-{{ $i }}-{{ $skill }}">
                                            {{ $skill }}
                                            <button type="button" wire:click="removeSkill({{ $i }})" class="flex size-6 items-center justify-center rounded-full hover:bg-base-200" aria-label="Remove {{ $skill }}">
                                                <x-lucide-x class="size-3.5" stroke-width="2" />
                                            </button>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                            <x-field label="LinkedIn profile" for="linkedin_url" error="linkedin_url" optional>
                                <input id="linkedin_url" type="url" wire:model="linkedin_url" placeholder="https://www.linkedin.com/in/your-name"
                                    @class(['input w-full', 'input-error' => $errors->has('linkedin_url')])>
                            </x-field>
                            @break

                        @case('contribute')
                            <fieldset>
                                <legend class="mb-3 text-sm font-medium">Ways you’d contribute <span class="font-normal text-hint">(choose any)</span></legend>
                                <div class="grid gap-x-8 gap-y-3 sm:grid-cols-2">
                                    @foreach ($contributionTypes as $id => $typeName)
                                        <label class="flex cursor-pointer items-start gap-3 text-[15px]" wire:key="type-{{ $id }}">
                                            <input type="checkbox" value="{{ $id }}" wire:model="contribution_type_ids" class="checkbox checkbox-primary checkbox-sm mt-0.5">
                                            <span>{{ $typeName }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                            <fieldset class="pt-4">
                                <legend class="mb-3 text-sm font-medium">When you’re available</legend>
                                <div class="divide-y divide-base-300 rounded-box border border-base-300">
                                    @foreach ($availabilityFlags as $flag => $label)
                                        <label class="flex cursor-pointer items-center justify-between gap-6 px-5 py-3.5 text-[15px]" wire:key="flag-{{ $flag }}">
                                            <span>{{ $label }}</span>
                                            <input type="checkbox" wire:model="availability.{{ $flag }}" class="toggle toggle-primary toggle-sm">
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                            @break

                        @case('about')
                            <x-field label="Short bio" for="bio" error="bio" optional :hint="'A few sentences about you, up to '.config('gspn.limits.bio_max').' characters.'">
                                <textarea id="bio" wire:model="bio" rows="4" maxlength="{{ config('gspn.limits.bio_max') }}" class="textarea w-full"></textarea>
                            </x-field>
                            <x-field label="Career summary" for="career_summary" error="career_summary" optional hint="Your career so far: roles, specialisms and the work you’re proudest of.">
                                <textarea id="career_summary" wire:model="career_summary" rows="6" maxlength="{{ config('gspn.limits.career_summary_max') }}" class="textarea w-full"></textarea>
                            </x-field>
                            @break
                    @endswitch
                </div>

                <div class="mt-10 flex flex-wrap items-center gap-3 border-t border-base-300 pt-6">
                    <button type="submit" class="btn btn-primary btn-pill" wire:loading.attr="disabled" wire:target="saveAndContinue">
                        <span wire:loading.remove wire:target="saveAndContinue">{{ $isLast ? 'Save and finish' : 'Save and continue' }}</span>
                        <span wire:loading wire:target="saveAndContinue" class="loading loading-spinner loading-sm"></span>
                    </button>
                    <button type="button" wire:click="finishLater" class="btn btn-pill bg-base-200 hover:bg-base-300" wire:loading.attr="disabled">
                        Save and finish later
                    </button>
                    <div class="flex items-center gap-5 sm:ml-auto">
                        @if ($index > 0)
                            <button type="button" wire:click="back" class="text-[15px] text-muted hover:text-base-content">Back</button>
                        @endif
                        @unless ($meta['essential'])
                            <button type="button" wire:click="skip" class="link-quiet text-[15px]">Skip for now</button>
                        @endunless
                    </div>
                </div>
                @if ($errors->any())
                    <p class="mt-4 text-sm text-error" role="alert">Please check the highlighted fields above.</p>
                @endif
                <p class="mt-6 text-[13px] text-muted">Each step saves as you go. You can stop at any point, sign out, and carry on later.</p>
            </form>
        @endif
    </section>
</div>
